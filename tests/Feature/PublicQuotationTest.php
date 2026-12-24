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
    $body = str($html)->after('id="bao-gia"')->after('<tbody')->before('</tbody>')->toString();
    expect(substr_count($body, '<tr'))->toBe(18);
})->with([['depot', false], ['studio', false], ['works', false], ['classic', false], ['classic', true]]);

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
