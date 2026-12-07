<?php

use App\Models\Customer;
use App\Models\PushSubscription;
use App\Models\User;

function pushBody(string $endpoint = 'https://fcm.googleapis.com/fcm/send/abc123'): array
{
    return ['endpoint' => $endpoint, 'keys' => ['p256dh' => 'BPublicKeyValue', 'auth' => 'AuthSecret'], 'contentEncoding' => 'aes128gcm'];
}

it('stores a subscription for the signed-in staff user', function () {
    $admin = actingAsAdmin();

    $this->postJson(route('push.store'), pushBody())->assertCreated();

    $sub = PushSubscription::query()->sole();
    expect($sub->subscriber_type)->toBe(User::class)
        ->and($sub->subscriber_id)->toBe($admin->id)
        ->and($sub->endpoint_hash)->toBe(PushSubscription::hashEndpoint(pushBody()['endpoint']))
        ->and($sub->public_key)->toBe('BPublicKeyValue')
        ->and($sub->auth_token)->toBe('AuthSecret')
        ->and($admin->pushSubscriptions()->count())->toBe(1);
});

it('stores a subscription for the signed-in portal customer', function () {
    $customer = Customer::query()->create(['name' => 'Khách push', 'phone' => '0900333444']);

    $this->withSession(['portal_customer_id' => $customer->id])
        ->postJson(route('portal.push.store'), pushBody())
        ->assertCreated();

    $sub = PushSubscription::query()->sole();
    expect($sub->subscriber_type)->toBe(Customer::class)
        ->and($sub->subscriber_id)->toBe($customer->id)
        ->and($customer->pushSubscriptions()->count())->toBe(1);
});

it('re-owns an endpoint when another account subscribes on the same device', function () {
    $first = User::factory()->create(['role' => 'admin']);
    $second = User::factory()->create(['role' => 'driver']);

    $this->actingAs($first)->postJson(route('push.store'), pushBody())->assertCreated();
    $this->actingAs($second)->postJson(route('push.store'), pushBody())->assertCreated();

    $sub = PushSubscription::query()->sole();
    expect($sub->subscriber_id)->toBe($second->id);
});

it('rejects an endpoint that is not https or keys that are missing', function (array $body) {
    actingAsAdmin();

    $this->postJson(route('push.store'), $body)->assertUnprocessable();
    expect(PushSubscription::query()->count())->toBe(0);
})->with([
    'http endpoint' => [pushBody('http://push.example.com/abc')],
    'missing auth key' => [['endpoint' => 'https://push.example.com/abc', 'keys' => ['p256dh' => 'x']]],
]);

it('deletes only the caller own subscription', function () {
    $owner = User::factory()->create(['role' => 'admin']);
    $other = User::factory()->create(['role' => 'admin']);
    $this->actingAs($other)->postJson(route('push.store'), pushBody())->assertCreated();

    $this->actingAs($owner)->deleteJson(route('push.destroy'), ['endpoint' => pushBody()['endpoint']])->assertNoContent();
    expect(PushSubscription::query()->count())->toBe(1);

    $this->actingAs($other)->deleteJson(route('push.destroy'), ['endpoint' => pushBody()['endpoint']])->assertNoContent();
    expect(PushSubscription::query()->count())->toBe(0);
});

it('sends a guest posting to the portal endpoint to the portal login', function () {
    $this->post(route('portal.push.store'), pushBody())->assertRedirect(route('portal.login'));
});

it('logout removes this device subscription for staff', function () {
    $admin = actingAsAdmin();
    $this->postJson(route('push.store'), pushBody())->assertCreated();
    $this->postJson(route('push.store'), pushBody('https://push.example.com/other-device'))->assertCreated();
    // Đăng ký của máy khác (không nằm trong session này) phải được giữ.
    PushSubscription::query()->where('endpoint', 'https://push.example.com/other-device')->update(['endpoint_hash' => str_repeat('a', 64)]);

    $this->post(route('logout'))->assertRedirect(route('login'));

    expect($admin->pushSubscriptions()->pluck('endpoint')->all())->toBe(['https://push.example.com/other-device']);
});

it('logout removes this device subscription for portal customers', function () {
    $customer = Customer::query()->create(['name' => 'Khách push', 'phone' => '0900333445']);
    $this->withSession(['portal_customer_id' => $customer->id])
        ->postJson(route('portal.push.store'), pushBody())
        ->assertCreated();

    $this->post(route('portal.logout'))->assertRedirect(route('portal.login'));

    expect(PushSubscription::query()->count())->toBe(0);
});
