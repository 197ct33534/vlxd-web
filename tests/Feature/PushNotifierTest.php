<?php

use App\Models\Customer;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\Push\PushMessage;
use App\Services\Push\PushNotifier;
use App\Services\Push\PushSender;
use Tests\Support\FakePushSender;

function subscribe(object $owner, string $endpoint): PushSubscription
{
    return PushSubscription::query()->create([
        'subscriber_type' => $owner->getMorphClass(),
        'subscriber_id' => $owner->getKey(),
        'endpoint' => $endpoint,
        'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
        'public_key' => 'pk',
        'auth_token' => 'at',
    ]);
}

function message(): PushMessage
{
    return new PushMessage('Đơn #12 đã xác nhận', 'Cửa hàng đã nhận đơn', '/m/orders/12', 'order-12');
}

beforeEach(function () {
    config(['push.vapid.public_key' => 'test-public', 'push.vapid.private_key' => 'test-private']);
    $this->sender = new FakePushSender;
    $this->app->instance(PushSender::class, $this->sender);
    $this->notifier = app(PushNotifier::class);
});

it('sends to every device of the customer and nobody else', function () {
    $customer = Customer::query()->create(['name' => 'A', 'phone' => '0901000001']);
    $other = Customer::query()->create(['name' => 'B', 'phone' => '0901000002']);
    $phone = subscribe($customer, 'https://push.example/a-phone');
    $laptop = subscribe($customer, 'https://push.example/a-laptop');
    subscribe($other, 'https://push.example/b-phone');

    $this->notifier->toCustomer($customer, message());
    app()->terminate(); // job gửi chạy sau response

    expect($this->sender->sentTo())->toBe([$phone->id, $laptop->id])
        ->and($this->sender->sent[$phone->id]->toArray())->toBe([
            'title' => 'Đơn #12 đã xác nhận', 'body' => 'Cửa hàng đã nhận đơn', 'url' => '/m/orders/12', 'tag' => 'order-12',
        ]);
});

it('sends to a single staff user', function () {
    $driver = User::factory()->create(['role' => 'driver']);
    $sub = subscribe($driver, 'https://push.example/driver');
    subscribe(User::factory()->create(['role' => 'driver']), 'https://push.example/driver-2');

    $this->notifier->toUser($driver, message());
    app()->terminate(); // job gửi chạy sau response

    expect($this->sender->sentTo())->toBe([$sub->id]);
});

it('sends to every admin but not employees or drivers', function () {
    $a1 = subscribe(User::factory()->create(['role' => 'admin']), 'https://push.example/admin-1');
    $a2 = subscribe(User::factory()->create(['role' => 'admin']), 'https://push.example/admin-2');
    subscribe(User::factory()->create(['role' => 'employee']), 'https://push.example/employee');
    subscribe(User::factory()->create(['role' => 'driver']), 'https://push.example/driver');
    // Khách có id trùng id admin không được nhận.
    subscribe(Customer::query()->create(['name' => 'C', 'phone' => '0901000003']), 'https://push.example/customer');

    $this->notifier->toAdmins(message());
    app()->terminate(); // job gửi chạy sau response

    expect($this->sender->sentTo())->toBe([$a1->id, $a2->id]);
});

it('deletes expired subscriptions and stamps delivered ones', function () {
    $customer = Customer::query()->create(['name' => 'A', 'phone' => '0901000001']);
    $gone = subscribe($customer, 'https://push.example/gone');
    $alive = subscribe($customer, 'https://push.example/alive');
    $flaky = subscribe($customer, 'https://push.example/flaky');
    $this->sender->outcomes = ['https://push.example/gone' => 'expired', 'https://push.example/flaky' => 'failed'];

    $this->notifier->toCustomer($customer, message());
    app()->terminate(); // job gửi chạy sau response

    expect(PushSubscription::query()->find($gone->id))->toBeNull()
        ->and($alive->fresh()->last_used_at)->not->toBeNull()
        ->and($flaky->fresh())->not->toBeNull()
        ->and($flaky->fresh()->last_used_at)->toBeNull();
});

it('does not call the sender when VAPID keys are missing', function () {
    config(['push.vapid.private_key' => null]);
    $customer = Customer::query()->create(['name' => 'A', 'phone' => '0901000001']);
    subscribe($customer, 'https://push.example/a');

    $this->notifier->toCustomer($customer, message());
    app()->terminate(); // job gửi chạy sau response

    expect($this->sender->calls)->toBe(0);
});

it('does not call the sender when the recipient has no devices', function () {
    $this->notifier->toCustomer(Customer::query()->create(['name' => 'A', 'phone' => '0901000001']), message());
    app()->terminate(); // job gửi chạy sau response

    expect($this->sender->calls)->toBe(0);
});

it('never lets a push service failure escape to the caller', function () {
    $customer = Customer::query()->create(['name' => 'A', 'phone' => '0901000001']);
    $sub = subscribe($customer, 'https://push.example/a');
    $this->sender->throws = true;

    $this->notifier->toCustomer($customer, message());
    app()->terminate(); // job gửi chạy sau response

    expect($this->sender->calls)->toBe(1)
        ->and($sub->fresh())->not->toBeNull();
});

it('sends each message once even if the app terminates again', function () {
    $customer = Customer::query()->create(['name' => 'A', 'phone' => '0901000001']);
    subscribe($customer, 'https://push.example/a');

    $this->notifier->toCustomer($customer, message());
    app()->terminate();
    app()->terminate();

    expect($this->sender->calls)->toBe(1);
});
