<?php

use App\Models\Customer;
use App\Models\DeliveryNote;
use App\Models\Order;
use App\Models\Project;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\Push\PushSender;
use Laravel\Sanctum\Sanctum;
use Tests\Support\FakePushSender;

function device(object $owner, string $name): PushSubscription
{
    $endpoint = 'https://push.example/'.$name;

    return PushSubscription::query()->create([
        'subscriber_type' => $owner->getMorphClass(), 'subscriber_id' => $owner->getKey(),
        'endpoint' => $endpoint, 'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
        'public_key' => 'pk', 'auth_token' => 'at',
    ]);
}

function tripFor(Order $order, ?User $driver): DeliveryNote
{
    $note = DeliveryNote::query()->create([
        'code' => 'PX-0001', 'order_id' => $order->id, 'project_id' => $order->project_id,
        'driver_id' => $driver?->id, 'delivery_date' => '2026-12-07', 'status' => 'pending',
    ]);
    $note->items()->create([
        'order_item_id' => $order->items()->first()->id, 'product_name' => 'Xi măng', 'trade_unit' => 'bao',
        'quantity' => 10, 'converted_quantity' => 10, 'unit_price' => 90000, 'total_amount' => 900000,
    ]);
    $order->update(['status' => 'confirmed']);

    return $note;
}

beforeEach(function () {
    config(['push.vapid.public_key' => 'test-public', 'push.vapid.private_key' => 'test-private']);
    $this->sender = new FakePushSender;
    $this->app->instance(PushSender::class, $this->sender);

    $this->customer = Customer::query()->create(['name' => 'Anh Ba', 'phone' => '0902000001']);
    $this->project = Project::query()->create(['customer_id' => $this->customer->id, 'name' => 'Nhà phố Q7', 'address' => '12 Nguyễn Thị Thập']);
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->driver = User::factory()->create(['role' => 'driver']);
    $this->otherDriver = User::factory()->create(['role' => 'driver']);

    $this->customerDevice = device($this->customer, 'customer');
    $this->adminDevice = device($this->admin, 'admin');
    $this->driverDevice = device($this->driver, 'driver');
    $this->otherDriverDevice = device($this->otherDriver, 'other-driver');

    $this->order = Order::query()->create([
        'code' => 'DH-0001', 'customer_id' => $this->customer->id, 'project_id' => $this->project->id,
        'status' => 'pending_confirm', 'total_amount' => 900000,
    ]);
    $this->item = $this->order->items()->create(['product_name' => 'Xi măng', 'unit' => 'bao', 'quantity' => 10, 'price' => 90000, 'amount' => 900000]);
});

it('tells admins about a new portal order', function () {
    $this->withSession(['portal_customer_id' => $this->customer->id])->post(route('portal.orders.store'), [
        'project_id' => $this->project->id,
        'delivery_address' => '',
        'items' => [['product_name' => 'Cát vàng', 'unit' => 'm3', 'quantity' => 3]],
    ])->assertRedirect();

    $order = Order::query()->latest('id')->first();
    expect($this->sender->sentTo())->toBe([$this->adminDevice->id])
        ->and($this->sender->sent[$this->adminDevice->id]->url)->toBe(route('admin.orders.show', $order));
});

it('tells the customer when the shop confirms the order', function () {
    $this->actingAs($this->admin)->post(route('admin.orders.confirm', $this->order))->assertRedirect();

    $message = $this->sender->sent[$this->customerDevice->id] ?? null;
    expect($this->sender->sentTo())->toBe([$this->customerDevice->id])
        ->and($message->title)->toContain('DH-0001')->toContain('xác nhận')
        ->and($message->url)->toBe(route('portal.orders.show', $this->order))
        ->and($message->tag)->toBe('order-'.$this->order->id);
});

it('tells the customer when the order is cancelled', function () {
    $this->actingAs($this->admin)->post(route('admin.orders.cancel', $this->order), ['reason' => 'Hết hàng'])->assertRedirect();

    expect($this->sender->sentTo())->toBe([$this->customerDevice->id])
        ->and($this->sender->sent[$this->customerDevice->id]->title)->toContain('hủy');
});

it('tells the customer when the driver starts and completes the trip', function () {
    $note = tripFor($this->order, $this->driver);

    $this->actingAs($this->driver)->post(route('driver.start', $note))->assertRedirect();
    expect($this->sender->sentTo())->toBe([$this->customerDevice->id])
        ->and($this->sender->sent[$this->customerDevice->id]->title)->toContain('đang được giao');

    $this->sender->sent = [];
    $this->actingAs($this->driver)->post(route('driver.complete', $note))->assertRedirect(route('driver.index'));
    expect($this->sender->sentTo())->toBe([$this->customerDevice->id])
        ->and($this->sender->sent[$this->customerDevice->id]->title)->toContain('giao đủ');
});

it('tells the customer when the driver app starts and completes the trip over the API', function () {
    $note = tripFor($this->order, $this->driver);
    Sanctum::actingAs($this->driver);

    $this->postJson('/api/v1/delivery-notes/'.$note->id.'/start')->assertOk();
    expect($this->sender->sent[$this->customerDevice->id]->title)->toContain('đang được giao');

    $this->sender->sent = [];
    $this->postJson('/api/v1/delivery-notes/'.$note->id.'/complete')->assertOk();
    expect($this->sender->sentTo())->toBe([$this->customerDevice->id])
        ->and($this->sender->sent[$this->customerDevice->id]->title)->toContain('giao đủ');
});

it('tells only the assigned driver about a new trip', function () {
    $this->order->update(['status' => 'confirmed']);

    $this->actingAs($this->admin)->post(route('admin.orders.delivery-notes.store', $this->order), [
        'driver_id' => $this->driver->id,
        'items' => [['order_item_id' => $this->item->id, 'quantity' => 5]],
    ])->assertRedirect();

    $note = DeliveryNote::query()->sole();
    expect($this->sender->sentTo())->toBe([$this->driverDevice->id])
        ->and($this->sender->sent[$this->driverDevice->id]->url)->toBe(route('driver.show', $note))
        ->and($this->sender->sent[$this->driverDevice->id]->tag)->toBe('note-'.$note->id);
});

it('tells nobody about a trip without a driver or a bare driver assignment', function () {
    $this->order->update(['status' => 'confirmed']);

    $this->actingAs($this->admin)->post(route('admin.orders.delivery-notes.store', $this->order), [
        'items' => [['order_item_id' => $this->item->id, 'quantity' => 5]],
    ])->assertRedirect();
    $this->actingAs($this->admin)->post(route('admin.orders.assign-driver', $this->order), ['driver_id' => $this->driver->id])->assertRedirect();

    expect(DeliveryNote::query()->count())->toBe(1)
        ->and($this->sender->calls)->toBe(0);
});

it('still confirms the order when the push service is down', function () {
    $this->sender->throws = true;

    $this->actingAs($this->admin)->post(route('admin.orders.confirm', $this->order))->assertRedirect();

    expect($this->order->fresh()->status)->toBe('confirmed')
        ->and($this->sender->calls)->toBe(1);
});
