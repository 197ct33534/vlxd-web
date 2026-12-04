<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\BankTransferEvent;
use App\Models\Customer;
use App\Models\Project;
use App\Models\StoreInfo;
use App\Support\VietQr;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Khách trả nợ công trình bằng mã VietQR; trang chờ poll để biết tiền đã về.
 */
class PaymentController extends Controller
{
    private const MIN_AMOUNT = 1000;

    public function show(Request $request, Project $project): View
    {
        $this->authorizeProject($request, $project);

        $store = StoreInfo::current();
        $debt = (int) ceil((float) $project->total_debt);
        $amount = $debt;

        if ($debt > 0 && $request->filled('amount')) {
            $amount = (int) $request->validate([
                'amount' => ['integer', 'min:'.min(self::MIN_AMOUNT, $debt), 'max:'.$debt],
            ])['amount'];
        }

        $payload = ($debt > 0 && $store->qrReady())
            ? VietQr::payload($store->bank_bin, preg_replace('/\s+/', '', $store->bank_account), $amount, $project->paymentCode())
            : null;

        return view('portal.payments.show', [
            'project' => $project,
            'store' => $store,
            'bank' => $store->qrReady() ? config('vietqr_banks')[$store->bank_bin] : null,
            'debt' => $debt,
            'amount' => $amount,
            'minAmount' => min(self::MIN_AMOUNT, max($debt, 1)),
            'payload' => $payload,
            'since' => now()->timestamp,
        ]);
    }

    public function status(Request $request, Project $project): JsonResponse
    {
        $this->authorizeProject($request, $project);

        $since = Carbon::createFromTimestamp((int) $request->validate(['since' => 'required|integer'])['since']);

        $received = BankTransferEvent::query()
            ->where('project_id', $project->id)
            ->whereNotNull('payment_id')
            ->where('match_source', 'auto')
            ->where('matched_at', '>=', $since)
            ->sum('amount');

        return response()->json([
            'received' => $received > 0,
            'amount' => $received > 0 ? (int) $received : null,
            'total_debt' => (int) ceil((float) $project->fresh()->total_debt),
        ]);
    }

    private function authorizeProject(Request $request, Project $project): void
    {
        /** @var Customer $customer */
        $customer = $request->attributes->get('portalCustomer');

        abort_unless($project->customer_id === $customer->id, 404);
    }
}
