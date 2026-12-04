<?php

namespace App\Services;

use App\Models\BankTransferEvent;
use App\Models\Payment;
use App\Models\Project;
use App\Models\StoreInfo;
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
    ) {
    }

    public function match(int $eventId, ?int $projectId = null, string $source = 'auto'): ?Payment
    {
        return DB::transaction(function () use ($eventId, $projectId, $source) {
            $event = BankTransferEvent::query()->lockForUpdate()->findOrFail($eventId);

            if ($event->payment_id !== null) {
                return Payment::query()->find($event->payment_id);
            }

            if ($source === 'auto') {
                if ($event->ignored_at !== null || ! $this->isShopAccount($event->account_number)) {
                    return null;
                }
                $projectId = $this->parser->projectId($event->payment_code, $event->description);
            }

            $project = $projectId ? Project::query()->find($projectId) : null;
            if (! $project) {
                return null;
            }

            $debtBefore = (int) round((float) $project->total_debt);

            $payment = $this->existingManualPayment($project, $event->reference_code)
                ?? $this->createPayment($project, $event);

            $event->forceFill([
                'project_id' => $project->id,
                'payment_id' => $payment->id,
                'matched_at' => now(),
                'match_source' => $source,
                'debt_before_match' => $debtBefore,
                'ignored_at' => null,
            ])->save();

            return $payment;
        });
    }

    /** Chỉ tự khớp tiền vào đúng tài khoản shop (khi cả hai số tài khoản đều biết). */
    private function isShopAccount(?string $accountNumber): bool
    {
        $shopAccount = StoreInfo::query()->value('bank_account');
        if (blank($accountNumber) || blank($shopAccount)) {
            return true;
        }

        $normalize = fn (string $value) => preg_replace('/\s+/', '', $value);

        return $normalize($accountNumber) === $normalize($shopAccount);
    }

    /** Nhân viên đã nhập tay phiếu cùng mã tham chiếu ngân hàng → gắn vào đó, tránh trừ nợ hai lần. */
    private function existingManualPayment(Project $project, ?string $referenceCode): ?Payment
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
