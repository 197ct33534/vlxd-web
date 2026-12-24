<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use Illuminate\Support\Facades\DB;

class PaymentAllocationService
{
    public function allocate(Payment $payment, ?int $specificInvoiceId = null): void
    {
        DB::transaction(function () use ($payment, $specificInvoiceId) {
            $payment->paymentAllocations()->delete();

            $remaining = round((float) $payment->amount, 2);
            if ($remaining <= 0 || !$payment->project_id) {
                app(ProjectDebtService::class)->recalculate($payment->project_id);
                return;
            }

            $invoices = Invoice::query()
                ->where('project_id', $payment->project_id)
                ->orderBy('invoice_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id', 'total_amount']);

            if ($specificInvoiceId && ($chosen = $invoices->find($specificInvoiceId))) {
                $invoices = $invoices->except($specificInvoiceId)->prepend($chosen);
            }

            foreach ($invoices->chunk(500) as $batch) {
                if ($remaining <= 0) {
                    break;
                }
                // Đọc phân bổ sau khi khóa hóa đơn và xóa phân bổ cũ của phiếu đang sửa.
                $paidByInvoice = PaymentAllocation::query()
                    ->whereIntegerInRaw('invoice_id', $batch->modelKeys())
                    ->selectRaw('invoice_id, SUM(amount) AS paid')
                    ->groupBy('invoice_id')
                    ->lockForUpdate()
                    ->pluck('paid', 'invoice_id');

                $rows = [];
                $now = now();
                foreach ($batch as $invoice) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $paid = round((float) ($paidByInvoice[$invoice->id] ?? 0), 2);
                    $open = round((float) $invoice->total_amount - $paid, 2);
                    if ($open <= 0) {
                        continue;
                    }
                    $apply = round(min($remaining, $open), 2);
                    $rows[] = [
                        'created_at' => $now,
                        'updated_at' => $now,
                        'payment_id' => $payment->id,
                        'invoice_id' => $invoice->id,
                        'amount' => $apply,
                    ];
                    $remaining = round($remaining - $apply, 2);
                }

                foreach (array_chunk($rows, 100) as $chunk) {
                    PaymentAllocation::insert($chunk);
                }
            }

            app(ProjectDebtService::class)->recalculate($payment->project_id);
        });
    }
}
