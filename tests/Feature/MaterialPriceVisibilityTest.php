<?php

use App\Models\MaterialPrice;

it('saves the visibility and price from both new and already open edit forms', function (array $input, bool $visible) {
    actingAsAdmin();
    $item = MaterialPrice::create(['name' => 'Xi măng A', 'unit' => 'Bao', 'price' => 95000, 'is_active' => !$visible]);

    $this->put(route('material-prices.update', $item), $input + [
        'name' => $item->name, 'unit' => 'Bao', 'price' => '100000.00', 'display_order' => '10',
    ])->assertSessionHasNoErrors()->assertRedirect(route('material-prices.index'));

    expect((bool) $item->refresh()->is_active)->toBe($visible)
        ->and((int) $item->price)->toBe(100000);
    $page = $this->get('/')->assertOk();
    $visible ? $page->assertSee($item->name) : $page->assertDontSee($item->name);
})->with([
    [['is_active' => 'on'], true],
    [['is_active' => '1'], true],
    [['is_active' => '0'], false],
    [[], false],
]);

it('keeps the unchecked choice when another field needs correction', function () {
    actingAsAdmin();
    $item = MaterialPrice::create(['name' => 'Đá mi', 'price' => 100000, 'is_active' => true]);
    $edit = route('material-prices.edit', $item);
    $this->get($edit)->assertOk()->assertSee('name="is_active" value="0"', false)
        ->assertSee('id="is_active" value="1" checked', false);
    $this->from($edit)->put(route('material-prices.update', $item), [
        'name' => $item->name, 'price' => -1, 'is_active' => '0',
    ])->assertSessionHasErrors('price');
    $this->get($edit)->assertDontSee('id="is_active" value="1" checked', false);
    expect((bool) $item->refresh()->is_active)->toBeTrue();
});
