<?php

use App\Models\StoreInfo;

it('previews each theme without changing the public selection', function (string $theme) {
    actingAsAdmin();
    $store = StoreInfo::getOrCreateDefault();
    $store->update(['phone' => '0912.345.678 - 0987.654.321']);

    $this->get('/?theme='.$theme)->assertOk()
        ->assertSee('storefront '.$theme)
        ->assertSee('tel:0912345678')
        ->assertSee('https://zalo.me/0912345678')
        ->assertSee(route('landing.quote-request'));

    $this->get('/')->assertSee('storefront depot');
})->with(['works', 'studio', 'depot']);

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
