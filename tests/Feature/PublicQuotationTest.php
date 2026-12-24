<?php

use App\Http\Controllers\QuotationController;
use App\Models\MaterialPrice;
use App\Models\StoreInfo;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    $this->migration = require database_path('migrations/2026_12_24_000005_refresh_public_material_prices.php');
    foreach ([
        ['Cát vàng', 'm3', 450000],
        ['Đá 1x2', 'm³', 900000],
        ['Gạch ống', 'viên', 2100],
        ['Gạch ống 4 lỗ', 'viên', 3200],
        ['Sắt phi 10', 'kg', 16500],
        ['Xi măng PCB40', 'bao', 89000],
    ] as [$name, $unit, $price]) {
        MaterialPrice::create(compact('name', 'unit', 'price'));
    }
});

it('shows the complete approved quotation on the storefront', function (string $theme, bool $mobile) {
    StoreInfo::getOrCreateDefault()->update(['landing_theme' => $theme]);
    if ($mobile) {
        useMobileUserAgent();
    }
    $this->migration->up();
    $this->migration->up();
    $this->assertDatabaseCount('material_prices', 24);
    $prices = QuotationController::getLatestPrices();
    expect($prices)->toHaveCount(18)
        ->and($prices->where('name', 'Cát xây')->pluck('price', 'unit')->all())
        ->toEqual(['Xe 1 khối' => 530000, 'Xe 4 khối' => 2120000])
        ->and($prices->where('name', 'Đá 1x2'))->toHaveCount(3);

    $html = $this->get('/')->assertOk()->assertSee('530.000 đ')
        ->assertSee('2.120.000 đ')->assertSee('Sắt 8')->assertDontSee('Đờ Mi')->getContent();
    $table = str($html)->after('id="bao-gia"')->before('</table>')->toString();
    preg_match_all('/<tbody id="gia-([^"]+)">(.*?)<\/tbody>/s', $table, $groups);
    expect($groups[1])->toBe(['cat', 'da', 'dat', 'xi-mang', 'gach', 'sat']);
    foreach (['Cát', 'Đá', 'Đất', 'Xi măng', 'Gạch', 'Sắt'] as $index => $category) {
        $slug = $groups[1][$index];
        expect($table)->toContain('href="#gia-'.$slug.'"')
            ->and($groups[2][$index])->toContain('scope="rowgroup" colspan="3">'.$category.'</th>');
        preg_match_all('/<td>(.*?)<\/td>/', $groups[2][$index], $cells);
        $expected = $prices->filter(fn ($item) => str_starts_with($item->name, $category))
            ->flatMap(fn ($item) => [$item->name, $item->unit, number_format($item->price, 0, ',', '.').' đ']);
        expect($cells[1])->toBe($expected->all());
    }
})->with([['depot', false], ['studio', false], ['works', false], ['classic', false], ['classic', true]]);

it('groups by the first words and keeps uncategorized prices visible at the end', function () {
    MaterialPrice::where('name', 'Sắt phi 10')->update(['is_active' => false]);
    MaterialPrice::create(['name' => 'XI  MĂNG trắng', 'unit' => 'bao', 'price' => 95000, 'display_order' => 50]);
    MaterialPrice::create(['name' => 'Bột đá', 'unit' => 'kg', 'price' => 2000]);

    $groups = QuotationController::getPriceGroups();
    expect($groups->keys()->all())->toBe(['Cát', 'Đá', 'Xi măng', 'Gạch', 'Vật liệu khác'])
        ->and($groups['Xi măng']->pluck('name')->all())->toBe(['Xi măng PCB40', 'XI  MĂNG trắng'])
        ->and($groups['Vật liệu khác']->pluck('name')->all())->toBe(['Bột đá']);
});

it('leaves a price list edited before deployment intact', function () {
    MaterialPrice::where('name', 'Gạch ống')->update(['price' => 2300]);
    $this->migration->up();
    $this->assertDatabaseCount('material_prices', 6);
    $this->assertDatabaseHas('material_prices', ['name' => 'Gạch ống', 'price' => 2300, 'is_active' => true]);
});

it('exports each public price as a numeric amount in dong', function () {
    $this->migration->up();
    $response = $this->get(route('quotation.download'))->assertOk();
    $file = $response->baseResponse->getFile()->getPathname();
    try {
        $sheet = IOFactory::load($file)->getActiveSheet();
        expect($sheet->getHighestDataRow())->toBe(24);
        foreach (QuotationController::getLatestPrices() as $index => $item) {
            $row = 7 + $index;
            expect($sheet->getCell('B'.$row)->getValue())->toBe($item->name)
                ->and($sheet->getCell('C'.$row)->getValue())->toBe($item->unit)
                ->and($sheet->getCell('D'.$row)->getDataType())->toBe('n')
                ->and($sheet->getCell('D'.$row)->getValue())->toEqual($item->price);
        }
    } finally {
        unlink($file);
    }
});
