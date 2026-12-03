<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\StockReceipt;
use App\Models\Supplier;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InventoryUiDemoSeeder extends Seeder
{
    public function run(StockService $stock): void
    {
        DB::transaction(function () use ($stock) {
            $supplier = Supplier::firstOrCreate(
                ['code' => 'UI-DEMO-SUPPLIER'],
                ['name' => '[Demo UI] Nhà cung cấp VLXD']
            );
            $note = '[Demo UI] Nhập tồn kho ban đầu';

            if (StockReceipt::where('supplier_id', $supplier->id)->where('note', $note)->exists()) {
                return;
            }

            $samples = [
                ['XM', 'Xi măng PCB40', 'Xi măng', 'bao', 120, 82000],
                ['CAT', 'Cát vàng', 'Cát đá', 'm³', 24.5, 370000],
                ['DA', 'Đá 1x2', 'Cát đá', 'm³', 18, 340000],
                ['GACH', 'Gạch ống 4 lỗ', 'Gạch', 'viên', 2500, 1850],
            ];

            $items = [];
            foreach ($samples as [$code, $name, $category, $unit, $quantity, $cost]) {
                $product = Product::firstOrCreate(['code' => "UI-DEMO-STOCK-$code"], [
                    'name' => "[Demo UI] $name",
                    'category' => $category,
                    'base_unit' => $unit,
                ]);
                $items[] = ['product_id' => $product->id, 'quantity' => $quantity, 'unit_price' => $cost];
            }

            $stock->importStock(['supplier_id' => $supplier->id, 'note' => $note], $items);
        });
    }
}
