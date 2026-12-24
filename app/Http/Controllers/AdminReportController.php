<?php

namespace App\Http\Controllers;

use App\Exports\DebtByProjectExport;
use App\Exports\RevenueByMonthExport;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Project;
use App\Models\StoreInfo;
use App\Services\MonthlyReportService;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminReportController extends Controller
{
    public function __construct(private MonthlyReportService $monthlyReport)
    {
    }

    public function index(): View
    {
        $projects = Project::with('customer')
            ->orderBy('customer_id')
            ->orderBy('name')
            ->get();

        $chart = $this->monthlyReport->last12Months();

        return view('admin.reports.index', [
            'projects' => $projects,
            'chartLabels' => $chart['labels'],
            'invoiceTotals' => $chart['invoice_totals'],
            'paymentTotals' => $chart['payment_totals'],
            'totals' => [
                'invoice' => (float) Invoice::whereNotNull('invoice_date')->sum('total_amount'),
                'payments' => (float) Payment::receiptEntries()->sum('amount'),
                'debt' => (float) Customer::totalOutstandingDebt(),
            ],
        ]);
    }

    public function exportDebtExcel(): BinaryFileResponse
    {
        $rows = Project::with('customer')
            ->orderBy('customer_id')
            ->orderBy('name')
            ->get()
            ->map(fn (Project $p) => [
                $p->customer->name ?? '—',
                $p->name,
                (float) $p->total_invoice,
                (float) $p->total_paid,
                (float) $p->total_debt,
                $p->address ?? '',
            ]);

        $name = 'cong-no-cong-trinh-'.date('Y-m-d').'.xlsx';

        return Excel::download(new DebtByProjectExport($rows), $name);
    }

    public function exportRevenueExcel(): BinaryFileResponse
    {
        $chart = $this->monthlyReport->last12Months();
        $rows = [];
        foreach ($chart['labels'] as $i => $label) {
            $rows[] = [
                $label,
                $chart['invoice_totals'][$i],
                $chart['payment_totals'][$i],
            ];
        }

        $name = 'doanh-thu-theo-thang-'.date('Y-m-d').'.xlsx';

        return Excel::download(new RevenueByMonthExport($rows), $name);
    }

    public function exportSummaryPdf(): Response
    {
        $projects = Project::with('customer')
            ->orderBy('customer_id')
            ->orderBy('name')
            ->get();

        $chart = $this->monthlyReport->last12Months();
        $storeInfo = StoreInfo::first();

        $html = view('admin.reports.pdf', [
            'projects' => $projects,
            'chartLabels' => $chart['labels'],
            'invoiceTotals' => $chart['invoice_totals'],
            'paymentTotals' => $chart['payment_totals'],
            'totals' => [
                'invoice' => (float) Invoice::whereNotNull('invoice_date')->sum('total_amount'),
                'payments' => (float) Payment::receiptEntries()->sum('amount'),
                'debt' => (float) Customer::totalOutstandingDebt(),
            ],
            'storeInfo' => $storeInfo,
            'generatedAt' => Carbon::now(),
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = 'bao-cao-tong-hop-'.date('Y-m-d').'.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }
}
