<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PriceHistoryController extends Controller
{
    /**
     * Thống kê giá mới nhất theo vật tư (tên + ĐVT): có biến động hay không,
     * nếu có thì so với lần giao dịch liền trước: tăng/giảm và số tiền.
     */
    public function index(Project $project)
    {
        $project->load('customer');

        $items = DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->where('invoices.project_id', $project->id)
            ->select(
                'invoice_items.id',
                'invoice_items.invoice_id',
                'invoice_items.product_name',
                'invoice_items.unit',
                'invoice_items.price',
                'invoices.invoice_date',
                'invoices.code as invoice_code',
            )
            ->orderBy('invoice_items.product_name')
            ->orderBy('invoice_items.unit')
            ->cursor();

        $summaries = $this->buildSummaries($items);
        $hasInvoices = $summaries->isNotEmpty() || $project->invoices()->exists();

        return view('projects.price_history', [
            'project' => $project,
            'summaries' => $summaries,
            'hasInvoices' => $hasInvoices,
            'hasLineItems' => $summaries->isNotEmpty(),
        ]);
    }

    private function buildSummaries(iterable $items): Collection
    {
        $groups = [];
        foreach ($items as $item) {
            $key = trim($item->product_name)."\x1E".trim((string) $item->unit);
            // Giữ thứ tự so sánh cũ khi nhiều dòng có cùng ngày xuất.
            $rank = ($item->invoice_date ?? '').'-'.$item->invoice_id.'-'.$item->id;
            $group = $groups[$key] ?? [
                'latest' => null, 'previous' => null, 'count' => 0, 'varies' => false,
            ];
            $group['count']++;
            $item->rank = $rank;
            if ($group['latest'] && round((float) $item->price, 4) !== round((float) $group['latest']->price, 4)) {
                $group['varies'] = true;
            }
            if (!$group['latest'] || $rank > $group['latest']->rank) {
                $group['previous'] = $group['latest'];
                $group['latest'] = $item;
            } elseif (!$group['previous'] || $rank > $group['previous']->rank) {
                $group['previous'] = $item;
            }
            $groups[$key] = $group;
        }

        return collect($groups)->map(function (array $group, string $key) {
            [$productName, $unit] = explode("\x1E", $key, 2);
            $latest = $group['latest'];
            $previous = $group['previous'];
            $latestPrice = (float) $latest->price;
            $delta = $previous !== null ? $latestPrice - (float) $previous->price : null;

            $direction = null;
            if ($previous !== null) {
                if ($delta > 0) {
                    $direction = 'up';
                } elseif ($delta < 0) {
                    $direction = 'down';
                } else {
                    $direction = 'same';
                }
            }

            return (object) [
                'product_name' => $productName,
                'unit' => $unit,
                'line_count' => $group['count'],
                'latest_price' => $latestPrice,
                'latest_date' => $latest->invoice_date,
                'latest_invoice_id' => $latest->invoice_id,
                'latest_invoice_code' => $latest->invoice_code,
                'has_variation' => $group['varies'],
                'delta_vs_previous' => $delta,
                'direction' => $direction,
                'abs_change' => $delta !== null ? abs($delta) : null,
            ];
        })->values()->sortBy(fn ($s) => mb_strtolower($s->product_name));
    }
}
