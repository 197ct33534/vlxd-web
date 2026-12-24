<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;

class MonthlyReportService
{
    /** @return array{labels: array, invoice_totals: array, payment_totals: array} */
    public function last12Months(): array
    {
        $start = now()->subMonths(11)->startOfMonth();
        $from = $start->toDateString();
        $until = $start->copy()->addMonths(12)->toDateString();

        // SUBSTR trên DATE dạng ISO dùng chung cho MySQL và SQLite.
        $invoices = Invoice::query()
            ->where('invoice_date', '>=', $from)->where('invoice_date', '<', $until)
            ->selectRaw('SUBSTR(invoice_date, 1, 7) AS period, SUM(total_amount) AS total')
            ->groupBy('period')->toBase()->pluck('total', 'period');

        $payments = Payment::receiptEntries()
            ->where('payment_date', '>=', $from)->where('payment_date', '<', $until)
            ->selectRaw('SUBSTR(payment_date, 1, 7) AS period, SUM(amount) AS total')
            ->groupBy('period')->pluck('total', 'period');

        $chart = ['labels' => [], 'invoice_totals' => [], 'payment_totals' => []];
        for ($i = 0; $i < 12; $i++) {
            $month = $start->copy()->addMonths($i);
            $key = $month->format('Y-m');
            $chart['labels'][] = $month->format('m/Y');
            $chart['invoice_totals'][] = (float) ($invoices[$key] ?? 0);
            $chart['payment_totals'][] = (float) ($payments[$key] ?? 0);
        }

        return $chart;
    }
}
