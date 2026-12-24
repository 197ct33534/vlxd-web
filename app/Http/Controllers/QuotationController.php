<?php

namespace App\Http\Controllers;

use App\Exports\QuotationExport;
use App\Models\MaterialPrice;
use App\Models\StoreInfo;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class QuotationController extends Controller
{
    /**
     * Get the latest prices for all materials.
     */
    public static function getLatestPrices()
    {
        return MaterialPrice::where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();
    }

    public static function getPriceGroups(): Collection
    {
        $categories = ['Cát', 'Đá', 'Đất', 'Xi măng', 'Gạch', 'Sắt'];
        $groups = self::getLatestPrices()->groupBy(static function (MaterialPrice $item) use ($categories) {
            $name = Str::squish($item->name);
            foreach ($categories as $category) {
                if (preg_match('/^'.preg_quote($category, '/').'\b/iu', $name)) {
                    return $category;
                }
            }

            return 'Vật liệu khác';
        });

        return collect([...$categories, 'Vật liệu khác'])
            ->filter(fn ($category) => $groups->has($category))
            ->mapWithKeys(fn ($category) => [$category => $groups[$category]]);
    }

    /**
     * Download the latest quotation as an Excel file.
     */
    public function download()
    {
        $prices = self::getLatestPrices();
        $store = StoreInfo::first();

        if ($prices->isEmpty()) {
            return back()->with('error', __('msg.quotation_empty'));
        }

        return Excel::download(
            new QuotationExport($prices, $store),
            'bao-gia-vat-lieu-' . date('d-m-Y') . '.xlsx'
        );
    }
}
