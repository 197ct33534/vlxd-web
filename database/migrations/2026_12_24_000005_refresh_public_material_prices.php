<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Chỉ thay bảng giá công khai đã đối chiếu. Không ghi đè nếu cửa hàng vừa sửa giá.
    private const PREVIOUS = [
        ['Cát vàng', 'm3', 450_000],
        ['Đá 1x2', 'm³', 900_000],
        ['Gạch ống', 'viên', 2_100],
        ['Gạch ống 4 lỗ', 'viên', 3_200],
        ['Sắt phi 10', 'kg', 16_500],
        ['Xi măng PCB40', 'bao', 89_000],
    ];

    private const QUOTATION = [
        ['Cát xây', 'Xe 1 khối', 530_000],
        ['Cát xây', 'Xe 4 khối', 2_120_000],
        ['Cát xây tô', 'Xe 4 khối', 1_900_000],
        ['Cát lấp', 'Xe 4 khối', 1_400_000],
        ['Đá 1x2', 'Xe nửa khối', 500_000],
        ['Đá 1x2', 'Xe 1 khối', 900_000],
        ['Đá 1x2', 'Xe 4 khối', 3_400_000],
        ['Đá mi', 'Xe 4 khối', 2_800_000],
        ['Đất', 'Xe 4 khối', 600_000],
        ['Xi măng Sao Mai', 'Bao', 100_000],
        ['Xi măng Sao Mai đa dụng', 'Bao', 100_000],
        ['Xi măng Hà Tiên', 'Bao', 95_000],
        ['Xi măng Hà Tiên xây tô', 'Bao', 90_000],
        ['Gạch ống', 'Viên', 1_900],
        ['Gạch ống tốt', 'Viên', 1_900],
        ['Gạch đinh', 'Viên', 1_900],
        ['Gạch cháy', 'Viên', 1_750],
        ['Sắt 8', 'kg', 20_000],
    ];

    public function up(): void
    {
        DB::transaction(function () {
            $active = DB::table('material_prices')->where('is_active', true)
                ->lockForUpdate()->get(['id', 'name', 'unit', 'price']);

            if ($active->count() !== count(self::PREVIOUS)) {
                return;
            }
            foreach (self::PREVIOUS as [$name, $unit, $price]) {
                if (!$active->contains(fn ($row) => $row->name === $name
                    && $row->unit === $unit && (float) $row->price === (float) $price)) {
                    return;
                }
            }

            $now = now();
            DB::table('material_prices')->whereIn('id', $active->pluck('id'))
                ->update(['is_active' => false, 'updated_at' => $now]);

            $prices = [];
            foreach (self::QUOTATION as $index => [$name, $unit, $price]) {
                $prices[] = [
                    'name' => $name,
                    'unit' => $unit,
                    'price' => $price,
                    'is_active' => true,
                    'display_order' => $index + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('material_prices')->insert($prices);
        });
    }

    public function down(): void
    {
        // Không tự đổi lại giá bán khi lùi phiên bản ứng dụng. Giá cũ vẫn ở trạng thái ẩn.
    }
};
