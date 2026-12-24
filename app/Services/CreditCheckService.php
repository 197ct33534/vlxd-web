<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Project;
use Illuminate\Support\Collection;

class CreditCheckService
{
    public function checkCreditStatus(Project $project): array
    {
        $project->loadMissing('customer');

        return $this->statuses(collect([$project]))[$project->id];
    }

    /** @param Collection<int, Project> $projects Các công trình đã có quan hệ customer. */
    public function statuses(Collection $projects): Collection
    {
        $days = $projects->mapWithKeys(fn (Project $project) => [
            $project->id => (int) ($project->credit_days ?? $project->customer->credit_days ?? 0),
        ])->filter(fn ($value) => $value > 0);
        $today = today();
        $overdue = [];

        if ($days->isNotEmpty()) {
            $invoices = Invoice::query()
                ->select('id', 'project_id', 'code', 'invoice_date', 'total_amount')
                ->whereIntegerInRaw('project_id', $days->keys())
                ->where('invoice_date', '<', $today->copy()->subDays($days->min())->toDateString())
                ->withSum('paymentAllocations', 'amount')
                ->orderBy('invoice_date')->orderBy('id')
                ->cursor();

            foreach ($invoices as $invoice) {
                if ($invoice->outstandingAmount() > 0
                    && $invoice->invoice_date->addDays($days[$invoice->project_id])->lt($today)) {
                    $overdue[$invoice->project_id][] = $invoice->code ?: ('#' . $invoice->id);
                }
            }
        }

        return $projects->mapWithKeys(fn (Project $project) => [
            $project->id => $this->status($project, $days[$project->id] ?? 0, $overdue[$project->id] ?? []),
        ]);
    }

    private function status(Project $project, int $days, array $overdue): array
    {
        $customer = $project->customer;

        $limit = $project->credit_limit !== null
            ? (float) $project->credit_limit
            : (float) ($customer->credit_limit ?? 0);

        $debt = round((float) $project->total_debt, 2);
        $reasons = [];

        if ($limit > 0 && $debt > $limit) {
            $reasons[] = 'Nợ ' . number_format($debt, 0, ',', '.') . ' vượt hạn mức ' . number_format($limit, 0, ',', '.');
        }

        if ($overdue) {
            $reasons[] = 'Hóa đơn quá hạn: ' . implode(', ', $overdue);
        }

        return [
            'is_exceeded' => $reasons !== [],
            'reason' => implode('. ', $reasons),
            'details' => [
                'debt' => $debt,
                'limit' => $limit,
                'credit_days' => $days,
                'overdue' => $overdue,
            ],
        ];
    }
}
