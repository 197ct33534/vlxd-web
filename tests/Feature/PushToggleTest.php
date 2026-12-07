<?php

use App\Models\Customer;
use App\Models\PushSubscription;
use App\Models\StoreInfo;
use App\Models\User;

beforeEach(function () {
    StoreInfo::query()->create(['name' => 'Shop', 'phone' => '0900000000']);
    config(['push.vapid.public_key' => 'BTestPublicKey', 'push.vapid.private_key' => 'test-private']);
    $this->customer = Customer::query()->create(['name' => 'Khách bật push', 'phone' => '0903000001']);
});

function toggleTag(string $html): ?string
{
    return preg_match('/<button[^>]*data-push-toggle[^>]*>/', $html, $m) ? $m[0] : null;
}

it('shows the toggle on the portal home wired to the portal endpoint', function () {
    $html = $this->withSession(['portal_customer_id' => $this->customer->id])->get(route('portal.home'))->assertOk()->getContent();

    expect(toggleTag($html))->toContain('data-subscribe-url="'.route('portal.push.store').'"')
        ->toContain('data-vapid-key="BTestPublicKey"')
        ->and($html)->toContain('<link rel="manifest" href="/manifest.webmanifest"');
});

it('shows the toggle on the driver page with the driver manifest', function () {
    $driver = User::factory()->create(['role' => 'driver']);

    $html = $this->actingAs($driver)->get(route('driver.index'))->assertOk()->getContent();

    expect(toggleTag($html))->toContain('data-subscribe-url="'.route('push.store').'"')
        ->and($html)->toContain('<link rel="manifest" href="/manifest-driver.webmanifest"')
        ->not->toContain('href="/manifest.webmanifest"');
});

it('shows the toggle to admins on the dashboard with csrf and the admin manifest', function () {
    actingAsAdmin();

    $html = $this->get(route('dashboard'))->assertOk()->getContent();

    expect(toggleTag($html))->toContain('data-subscribe-url="'.route('push.store').'"')
        ->and($html)->toContain('<meta name="csrf-token"')
        ->toContain('<link rel="manifest" href="/manifest-admin.webmanifest"');
});

it('hides the toggle from employees', function () {
    $this->actingAs(User::factory()->create(['role' => 'employee']));

    expect(toggleTag($this->get(route('dashboard'))->assertOk()->getContent()))->toBeNull();
});

it('hides every toggle when VAPID keys are missing', function () {
    config(['push.vapid.private_key' => null]);

    $portal = $this->withSession(['portal_customer_id' => $this->customer->id])->get(route('portal.home'))->getContent();
    actingAsAdmin();
    $dashboard = $this->get(route('dashboard'))->getContent();

    expect(toggleTag($portal))->toBeNull()
        ->and(toggleTag($dashboard))->toBeNull();
});

it('tells the page which endpoints this account already receives on', function () {
    $endpoint = 'https://push.example/already-on';
    PushSubscription::query()->create([
        'subscriber_type' => $this->customer->getMorphClass(), 'subscriber_id' => $this->customer->id,
        'endpoint' => $endpoint, 'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
        'public_key' => 'pk', 'auth_token' => 'at',
    ]);

    $html = $this->withSession(['portal_customer_id' => $this->customer->id])->get(route('portal.home'))->getContent();

    expect(toggleTag($html))->toContain(PushSubscription::hashEndpoint($endpoint));
});

it('ships a service worker that shows and opens notifications', function () {
    $sw = file_get_contents(public_path('sw.js'));

    expect($sw)->toContain("addEventListener('push'")
        ->toContain("addEventListener('notificationclick'")
        ->toContain("'vlxd-shell-v4'");
});

it('ships install manifests for the admin and driver apps', function (string $file, string $startUrl) {
    $manifest = json_decode(file_get_contents(public_path($file)), true, flags: JSON_THROW_ON_ERROR);

    expect($manifest['start_url'])->toBe($startUrl)
        ->and($manifest['display'])->toBe('standalone')
        ->and($manifest['icons'])->not->toBeEmpty();
})->with([
    'admin' => ['manifest-admin.webmanifest', '/dashboard'],
    'driver' => ['manifest-driver.webmanifest', '/driver'],
]);

it('opens a new window instead of navigating an unrelated open tab', function () {
    $sw = file_get_contents(public_path('sw.js'));

    expect($sw)->toContain('openWindow(')
        ->not->toContain('.navigate(');
});