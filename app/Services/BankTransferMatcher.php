<?php

namespace App\Services;

use App\Models\BankTransferEvent;
use App\Models\Payment;
use App\Models\Project;
use App\Models\StoreInfo;
use App\Services\Push\PushNotifier;
use App\Services\Push\TransferPushMessages;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Gắn một giao dịch tiền vào với công trình và tạo phiếu thu (trừ nợ FIFO).
 * Idempotent: giao dịch đã có phiếu thì trả lại phiếu đó, không tạo thêm.
 */
class BankTransferMatcher
{
    public function __construct(
        private readonly TransferCodeParser $parser,
        private readonly PaymentAllocationService $allocations,
        private readonly PushNotifier $push,
    ) {
    }

    public function match(int $eventId, ?int $projectId = null, string $source = 'auto'): ?Payment
    {
        return $this->attempt($eventId, $projectId, $source)->payment;
    }

    /**
     * Đối soát một giao dịch và cho biết vì sao khớp / không khớp. Thông báo chỉ gửi sau khi
     * transaction commit (lỗi giữa chừng → rollback → không ai được báo).
     */
    public function attempt(int $eventId, ?int $projectId = null, string $source = 'auto'): MatchOutcome
    {
        $outcome = DB::transaction(function () use ($eventId, $projectId, $source) {
            $event = BankTransferEvent::query()->lockForUpdate()->findOrFail($eventId);

            if ($event->payment_id !== null) {
                return new MatchOutcome(MatchOutcome::ALREADY_LINKED, Payment::query()->find($event->payment_id));
            }

            if ($source === 'auto') {
                if ($event->ignored_at !== null) {
                    return new MatchOutcome(MatchOutcome::IGNORED);
                }
                if (! $this->isShopAccount($event->account_number)) {
                    return new MatchOutcome(MatchOutcome::FOREIGN_ACCOUNT);
                }
                $projectId = $this->parser->projectId($event->payment_code, $event->description);
                if ($projectId === null) {
                    return new MatchOutcome(MatchOutcome::NO_CODE);
                }
            }

            $project = $projectId ? Project::query()->lockForUpdate()->find($projectId) : null;
            if (! $project) {
                return new MatchOutcome(MatchOutcome::NOT_FOUND);
            }

            // ceil: khớp với số tiền trang QR đề nghị, tránh gắn nhãn "Trả dư" sai khi nợ có số lẻ.
            $debtBefore = (int) ceil((float) $project->total_debt);

            $manual = $this->manualPaymentWithSameReference($project, $event->reference_code);
            if ($manual && (int) round((float) $manual->amount) !== $event->amount) {
                // Cùng mã tham chiếu nhưng khác số tiền: không đoán, để admin xử lý tay.
                return new MatchOutcome(MatchOutcome::AMOUNT_MISMATCH);
            }

            $payment = $manual ?? $this->createPayment($project, $event);

            $event->forceFill([
                'project_id' => $project->id,
                'payment_id' => $payment->id,
                'matched_at' => now(),
                'match_source' => $source,
                'debt_before_match' => $debtBefore,
                'ignored_at' => null,
            ])->save();

            return new MatchOutcome(MatchOutcome::LINKED, $payment);
        });

        $this->notify($eventId, $outcome, $source);

        return $outcome;
    }

    /** Vừa gắn: báo khách (và admin nếu tự khớp). Tự khớp thất bại có thể xử lý: báo admin "chưa gán". */
    private function notify(int $eventId, MatchOutcome $outcome, string $source): void
    {
        try {
            $event = BankTransferEvent::query()->find($eventId);
            if (! $event) {
                return;
            }

            if ($outcome->linked()) {
                $project = Project::query()->with('customer')->find($event->project_id);
                if (! $project) {
                    return;
                }
                if ($project->customer) {
                    $this->push->toCustomer($project->customer, TransferPushMessages::receivedForCustomer($event, $project));
                }
                if ($source === 'auto') {
                    $this->push->toAdmins(TransferPushMessages::matchedForAdmins($event, $project));
                }

                return;
            }

            if ($source === 'auto' && in_array($outcome->status, [MatchOutcome::NO_CODE, MatchOutcome::AMOUNT_MISMATCH], true)) {
                $this->push->toAdmins(TransferPushMessages::unassignedForAdmins($event, $outcome->status));
            }
        } catch (\Throwable $e) {
            // Thông báo không được làm hỏng đối soát đã commit.
            report($e);
        }
    }

    /** Chỉ tự khớp tiền vào đúng tài khoản shop (khi cả hai số tài khoản đều biết). */
    private function isShopAccount(?string $accountNumber): bool
    {
        $shopAccount = StoreInfo::query()->first()?->bankAccountDigits();
        $incoming = preg_replace('/[^A-Za-z0-9]/', '', (string) $accountNumber);
        if ($incoming === '' || $shopAccount === null) {
            return true;
        }

        return $incoming === $shopAccount;
    }

    /** Nhân viên đã nhập tay phiếu cùng mã tham chiếu ngân hàng → gắn vào đó, tránh trừ nợ hai lần. */
    private function manualPaymentWithSameReference(Project $project, ?string $referenceCode): ?Payment
    {
        if (blank($referenceCode)) {
            return null;
        }

        return Payment::query()
            ->where('project_id', $project->id)
            ->where('reference_code', $referenceCode)
            ->whereNotIn('id', BankTransferEvent::query()->whereNotNull('payment_id')->select('payment_id'))
            ->first();
    }

    private function createPayment(Project $project, BankTransferEvent $event): Payment
    {
        $payment = Payment::query()->create([
            'project_id' => $project->id,
            'payment_date' => $event->transaction_at,
            'amount' => $event->amount,
            'note' => Str::limit('Chuyển khoản tự động – '.($event->description ?? ''), 250, '…'),
            'payment_type' => Payment::normalizeType('tung_dot'),
            'for_project' => 'project',
            'payment_method' => 'bank_transfer',
            'reference_code' => $event->reference_code,
        ]);

        $this->allocations->allocate($payment, null);

        return $payment;
    }
}
