<?php

use App\Models\StoreInfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('publishes only supplied Premium photos and brands and supports removal', function () {
    Storage::fake('local');
    actingAsAdmin();
    $settings = ['name' => 'Kho', 'landing_theme' => 'premium'];
    $this->put(route('store-settings.update'), $settings + [
        'photos' => ['warehouse' => UploadedFile::fake()->image('kho.jpg')],
        'premium_brands' => 'Hà Tiên, Sao Mai',
    ])->assertSessionHasNoErrors();
    $url = route('storefront.photo', StoreInfo::first()->premium_photos['warehouse']);
    $this->get('/')->assertOk()->assertSee($url)->assertSee('Sao Mai')->assertDontSee('Đội xe giao hàng');
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    $this->put(route('store-settings.update'), $settings + [
        'photos' => ['warehouse' => UploadedFile::fake()->create('test.svg', 10, 'image/svg+xml')],
    ])->assertSessionHasErrors('photos.warehouse');
    $this->get($url)->assertOk();
    $this->put(route('store-settings.update'), $settings + [
        'remove_photos' => ['warehouse' => '1'], 'premium_brands' => '',
    ])->assertSessionHasNoErrors();
    $this->get($url)->assertNotFound();
    $this->get('/')->assertDontSee($url)->assertDontSee('Thương hiệu phân phối');
});

it('previews each theme without changing the public selection', function (string $theme) {
    actingAsAdmin();
    $store = StoreInfo::getOrCreateDefault();
    $store->update(['phone' => '0912.345.678 - 0987.654.321', 'zalo_oa_url' => null]);

    $this->get('/?theme='.$theme)->assertOk()
        ->assertSee('storefront '.$theme)
        ->assertSee('tel:0912345678')
        ->assertSee('https://zalo.me/0912345678')
        ->assertSee(route('landing.quote-request'));

    $this->get('/')->assertSee('storefront premium');
})->with(['works', 'studio', 'depot', 'premium']);

it('uses the updated Zalo contact and keeps the call hotline', function (string $theme, bool $mobile) {
    $store = StoreInfo::getOrCreateDefault();
    $store->update([
        'landing_theme' => $theme,
        'zalo_oa_url' => $theme === 'classic' ? 'https://zalo.me/0909486474' : null,
    ]);
    if ($mobile) {
        useMobileUserAgent();
    }

    $migration = require database_path('migrations/2026_12_24_000006_update_store_zalo_contact.php');
    $migration->up();
    expect($store->refresh()->zaloHref())->toBe('https://zalo.me/0967847582');
    $this->get('/')->assertOk()
        ->assertSee('href="https://zalo.me/0967847582"', false)
        ->assertDontSee('https://zalo.me/0909486474')
        ->assertSee('tel:0909486474')
        ->assertSee('222 Đường Nguyễn Văn Giáp, Phường Bình Trưng, TP. Hồ Chí Minh')
        ->assertSee('Mở cửa hằng ngày 07:00–18:00')
        ->assertSee('href="https://maps.app.goo.gl/XBSp6UB2LA2WBao79"', false);
})->with([['works', false], ['studio', false], ['depot', false], ['classic', false], ['classic', true], ['premium', true]]);

it('shows the default contact even before the store settings have been saved', function () {
    $this->get('/')->assertOk()->assertViewIs('landing-premium')
        ->assertSee('https://zalo.me/0967847582')->assertSee('tel:0909486474');
    $this->assertDatabaseCount('store_info', 0);
});

it('preserves a Zalo contact edited before deployment', function () {
    $store = StoreInfo::getOrCreateDefault();
    $store->update(['zalo_oa_url' => 'https://zalo.me/0912345678']);
    $migration = require database_path('migrations/2026_12_24_000006_update_store_zalo_contact.php');
    $migration->up();
    expect($store->refresh()->zalo_oa_url)->toBe('https://zalo.me/0912345678');
});

it('shows guests the saved theme even on shared preview links', function (string $theme) {
    actingAsAdmin();
    $this->put(route('store-settings.update'), ['name' => 'Kho A', 'landing_theme' => $theme])
        ->assertSessionHasNoErrors();
    auth()->logout();

    $other = $theme === 'works' ? 'studio' : 'works';
    foreach (['/', '/?theme='.$other] as $url) {
        $response = $this->get($url)->assertOk();
        if ($theme === 'classic') {
            $response->assertViewIs('landing');
        } else {
            $response->assertViewHas('theme', $theme);
        }
    }
})->with(['classic', 'works', 'studio', 'depot', 'premium']);

it('lets admins switch back from Premium and keeps the estimator off other themes', function () {
    actingAsAdmin();
    $this->get(route('store-settings.edit'))->assertSee('Xem trước Sáu Phụng Premium');
    $store = StoreInfo::getOrCreateDefault();
    $this->get('/?theme=premium')->assertOk()->assertViewIs('landing-premium')
        ->assertSee('Liên hệ cửa hàng để nhận đơn giá')->assertDontSee('data-price=');
    \App\Models\MaterialPrice::create(['name' => 'Đá 1x2', 'unit' => 'Xe 1 khối', 'price' => 900000]);
    \App\Models\MaterialPrice::create(['name' => 'Đá 1x2', 'unit' => 'Xe 4 khối', 'price' => 3400000]);
    \App\Models\MaterialPrice::create(['name' => 'Đá cũ', 'unit' => 'Xe', 'price' => 1, 'is_active' => false]);
    $this->put(route('store-settings.update'), ['name' => $store->name, 'landing_theme' => 'premium'])
        ->assertSessionHasNoErrors();
    $this->get('/')->assertOk()->assertSee('data-price="900000"', false)
        ->assertSee('data-price="3400000"', false)->assertSee('Đá 1x2 · Xe 4 khối')
        ->assertSee('Từ 900.000 đ / Xe 1 khối')->assertDontSee('Đá cũ');
    $this->put(route('store-settings.update'), ['name' => $store->name, 'landing_theme' => 'works'])
        ->assertSessionHasNoErrors();
    $this->get('/')->assertSee('storefront works')->assertDontSee('id="du-toan"', false);
});

it('persists the theme from store settings and rejects unknown selections', function () {
    actingAsAdmin();
    $this->get(route('store-settings.edit'))->assertOk()->assertSee('Xem trước Kho vật liệu');
    $this->put(route('store-settings.update'), ['name' => 'Kho A', 'landing_theme' => 'classic'])
        ->assertSessionHasNoErrors();
    $this->get('/')->assertViewIs('landing')->assertSee('Kho A');
    $this->put(route('store-settings.update'), ['name' => 'Kho A', 'landing_theme' => 'invalid'])
        ->assertSessionHasErrors('landing_theme');
    expect(StoreInfo::first()->landing_theme)->toBe('classic');
});
