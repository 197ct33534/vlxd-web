<?php

use App\Models\StoreInfo;

function storeSettingsPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Cửa hàng test',
        'bank_account' => '0123456789',
        'bank_name' => '',
        'bank_owner' => 'NGUYEN VAN A',
    ], $overrides);
}

it('saves the chosen bank BIN and fills the bank name from the list', function () {
    actingAsAdmin();

    $this->put(route('store-settings.update'), storeSettingsPayload(['bank_bin' => '970436']))
        ->assertRedirect(route('store-settings.edit'));

    $store = StoreInfo::query()->first();
    expect($store->bank_bin)->toBe('970436')
        ->and($store->bank_name)->toBe('Vietcombank');
});

it('keeps a bank name the shop typed itself', function () {
    actingAsAdmin();

    $this->put(route('store-settings.update'), storeSettingsPayload(['bank_bin' => '970418', 'bank_name' => 'BIDV CN Thủ Đức']));

    expect(StoreInfo::query()->first()->bank_name)->toBe('BIDV CN Thủ Đức');
});

it('rejects a BIN that is not in the bank list', function () {
    actingAsAdmin();

    $this->put(route('store-settings.update'), storeSettingsPayload(['bank_bin' => '123456']))
        ->assertSessionHasErrors('bank_bin');
});

it('shows a bank select on the store settings page', function () {
    actingAsAdmin();

    $this->get(route('store-settings.edit'))
        ->assertOk()
        ->assertSee('name="bank_bin"', false)
        ->assertSee('value="970436"', false);
});

it('keeps the saved bank selected when the settings page reloads', function () {
    actingAsAdmin();
    StoreInfo::query()->create(['name' => 'Shop', 'bank_bin' => '970436']);

    $this->get(route('store-settings.edit'))
        ->assertOk()
        ->assertSee('<option value="970436" selected', false);
});

it('is ready for VietQR only with a known BIN and an account number', function () {
    expect((new StoreInfo(['bank_bin' => '970436', 'bank_account' => '0123']))->qrReady())->toBeTrue()
        ->and((new StoreInfo(['bank_bin' => null, 'bank_account' => '0123']))->qrReady())->toBeFalse()
        ->and((new StoreInfo(['bank_bin' => '970436', 'bank_account' => '']))->qrReady())->toBeFalse()
        ->and((new StoreInfo(['bank_bin' => '999999', 'bank_account' => '0123']))->qrReady())->toBeFalse();
});
