<?php

use App\Models\Customer;
use App\Models\PushSubscription;
use App\Models\User;

function b64u(string $bytes): string
{
    return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
}

/** Khóa công khai P-256 dạng uncompressed (65 byte, bắt đầu 0x04) như trình duyệt gửi. */
function validP256dh(): string
{
    return b64u("\x04".str_repeat("\x11", 64));
}

function validAuth(): string
{
    return b64u(str_repeat("\x22", 16));
}

function pushBody(string $endpoint = 'https://fcm.googleapis.com/fcm/send/abc123'): array
{
    return ['endpoint' => $endpoint, 'keys' => ['p256dh' => validP256dh(), 'auth' => validAuth()], 'contentEncoding' => 'aes128gcm'];
}

it('stores a subscription for the signed-in staff user', function () {
    $admin = actingAsAdmin();

    $this->postJson(route('push.store'), pushBody())->assertCreated();

    $sub = PushSubscription::query()->sole();
    expect($sub->subscriber_type)->toBe(User::class)
        ->and($sub->subscriber_id)->toBe($admin->id)
        ->and($sub->endpoint_hash)->toBe(PushSubscription::hashEndpoint(pushBody()['endpoint']))
        ->and($sub->public_key)->toBe(pushBody()['keys']['p256dh'])
        ->and($sub->auth_token)->toBe(pushBody()['keys']['auth'])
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
    'http endpoint' => [pushBody('http://fcm.googleapis.com/fcm/send/abc')],
    'missing auth key' => [['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'keys' => ['p256dh' => 'x']]],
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
    $this->postJson(route('push.store'), pushBody('https://fcm.googleapis.com/fcm/send/other-device'))->assertCreated();
    // Đăng ký của máy khác (không nằm trong session này) phải được giữ.
    PushSubscription::query()->where('endpoint', 'https://fcm.googleapis.com/fcm/send/other-device')->update(['endpoint_hash' => str_repeat('a', 64)]);

    $this->post(route('logout'))->assertRedirect(route('login'));

    expect($admin->pushSubscriptions()->pluck('endpoint')->all())->toBe(['https://fcm.googleapis.com/fcm/send/other-device']);
});

it('logout removes this device subscription for portal customers', function () {
    $customer = Customer::query()->create(['name' => 'Khách push', 'phone' => '0900333445']);
    $this->withSession(['portal_customer_id' => $customer->id])
        ->postJson(route('portal.push.store'), pushBody())
        ->assertCreated();

    $this->post(route('portal.logout'))->assertRedirect(route('portal.login'));

    expect(PushSubscription::query()->count())->toBe(0);
});

it('rejects endpoints that are not a known browser push service', function (string $endpoint) {
    actingAsAdmin();

    $this->postJson(route('push.store'), pushBody($endpoint))->assertUnprocessable();
    expect(PushSubscription::query()->count())->toBe(0);
})->with([
    'private ip' => ['https://10.255.255.1/x'],
    'internal host' => ['https://intranet.local/push'],
    'look-alike host' => ['https://fcm.googleapis.com.evil.example/x'],
]);

it('accepts the major browser push services', function (string $endpoint) {
    actingAsAdmin();

    $this->postJson(route('push.store'), pushBody($endpoint))->assertCreated();
})->with([
    'chrome' => ['https://fcm.googleapis.com/fcm/send/abc'],
    'firefox' => ['https://updates.push.services.mozilla.com/wpush/v2/abc'],
    'safari' => ['https://web.push.apple.com/QABC'],
    'edge' => ['https://wns2-par02p.notify.windows.com/w/?token=abc'],
]);

it('rejects keys that are not a P-256 public key and a 16 byte secret', function (array $keys) {
    actingAsAdmin();

    $this->postJson(route('push.store'), ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'keys' => $keys])->assertUnprocessable();
})->with([
    'short public key' => [['p256dh' => 'not-a-key', 'auth' => validAuth()]],
    'compressed public key' => [['p256dh' => b64u("\x02".str_repeat("\x11", 32)), 'auth' => validAuth()]],
    'short auth' => [['p256dh' => validP256dh(), 'auth' => b64u('abc')]],
]);

it('keeps only the five newest devices per account', function () {
    $admin = actingAsAdmin();
    foreach (range(1, 6) as $n) {
        $this->travel($n)->seconds();
        $this->postJson(route('push.store'), pushBody('https://fcm.googleapis.com/fcm/send/device-'.$n))->assertCreated();
    }

    expect($admin->pushSubscriptions()->orderBy('endpoint')->pluck('endpoint')->all())->toBe(array_map(
        fn ($n) => 'https://fcm.googleapis.com/fcm/send/device-'.$n, [2, 3, 4, 5, 6]
    ));
});

it('logout removes this device even after the session was renewed by remember me', function () {
    $admin = actingAsAdmin();
    $response = $this->postJson(route('push.store'), pushBody())->assertCreated();
    $cookie = collect($response->headers->getCookies())->first(fn ($c) => $c->getName() === PushSubscription::DEVICE_COOKIE);
    expect($cookie)->not->toBeNull();

    // Session hết hạn, remember-me tạo session mới không còn danh sách máy.
    $this->flushSession();
    $plain = \Illuminate\Cookie\CookieValuePrefix::remove(decrypt($cookie->getValue(), false));
    $this->actingAs($admin)->withCookie(PushSubscription::DEVICE_COOKIE, $plain)
        ->post(route('logout'))->assertRedirect(route('login'));

    expect(PushSubscription::query()->count())->toBe(0);
});

it('portal logout leaves the staff subscription of the same browser alone', function () {
    $admin = actingAsAdmin();
    $customer = Customer::query()->create(['name' => 'Khách chung máy', 'phone' => '0900333446']);
    $this->postJson(route('push.store'), pushBody())->assertCreated();

    $this->withSession(['portal_customer_id' => $customer->id])->post(route('portal.logout'))->assertRedirect(route('portal.login'));

    expect($admin->pushSubscriptions()->count())->toBe(1);
});