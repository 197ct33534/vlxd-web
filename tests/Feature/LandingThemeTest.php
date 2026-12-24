<?php

use App\Models\StoreInfo;

it('previews each theme without changing the public selection', function (string $theme) {
    actingAsAdmin();
    $store = StoreInfo::getOrCreateDefault();
    $store->update(['phone' => '0912.345.678 - 0987.654.321', 'zalo_oa_url' => null]);

    $this->get('/?theme='.$theme)->assertOk()
        ->assertSee('storefront '.$theme)
        ->assertSee('tel:0912345678')
        ->assertSee('https://zalo.me/0912345678')
        ->assertSee(route('landing.quote-request'));

    $this->get('/')->assertSee('storefront depot');
})->with(['works', 'studio', 'depot']);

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
        ->assertSee('href="https://maps.app.goo.gl/XBSp6UB2LA2WBao79"', false);
})->with([['works', false], ['studio', false], ['depot', false], ['classic', false], ['classic', true]]);

it('shows the default contact even before the store settings have been saved', function () {
    $this->get('/')->assertOk()->assertSee('https://zalo.me/0967847582')->assertSee('tel:0909486474');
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
})->with(['classic', 'works', 'studio', 'depot']);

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
