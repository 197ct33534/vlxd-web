<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\MonthlyReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private MonthlyReportService $monthlyReport)
    {
    }

    public function index(): View
    {
        $totalInvoiceAmount = (float) Invoice::whereNotNull('invoice_date')->sum('total_amount');
        $totalPayments = (float) Payment::receiptEntries()->sum('amount');
        $totalDebt = (float) Customer::totalOutstandingDebt();

        $chart = $this->monthlyReport->last12Months();

        return view('dashboard', [
            'totalInvoiceAmount' => $totalInvoiceAmount,
            'totalPayments' => $totalPayments,
            'totalDebt' => $totalDebt,
            'chartLabels' => $chart['labels'],
            'invoiceTotals' => $chart['invoice_totals'],
            'paymentTotals' => $chart['payment_totals'],
        ]);
    }
}
