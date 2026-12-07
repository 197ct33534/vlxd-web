<?php

use App\Models\BankTransferEvent;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Project;
use App\Models\PushSubscription;
use App\Models\StoreInfo;
use App\Models\User;
use App\Services\PaymentAllocationService;
use App\Services\ProjectDebtService;
use App\Services\Push\PushSender;
use Tests\Support\FakePushSender;

function pushTransfer(array $overrides = [])
{
    $payload = array_merge([
        'id' => 701, 'gateway' => 'Vietcombank', 'transactionDate' => '2026-12-07 09:30:00',
        'accountNumber' => '123456', 'transferType' => 'in', 'transferAmount' => 1000000,
        'referenceCode' => 'FT26341XY', 'code' => null, 'description' => 'chuyen tien',
    ], $overrides);
    $body = json_encode($payload, JSON_THROW_ON_ERROR);
    $timestamp = time();

    return test()->call('POST', route('webhooks.pay-personal'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_SEPAY_TIMESTAMP' => (string) $timestamp,
        'HTTP_X_SEPAY_SIGNATURE' => 'sha256='.hash_hmac('sha256', $timestamp.'.'.$body, 'test-secret'),
    ], $body);
}

function transferDevice(object $owner, string $name): PushSubscription
{
    $endpoint = 'https://push.example/transfer-'.$name;

    return PushSubscription::query()->create([
        'subscriber_type' => $owner->getMorphClass(), 'subscriber_id' => $owner->getKey(),
        'endpoint' => $endpoint, 'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
        'public_key' => 'pk', 'auth_token' => 'at',
    ]);
}

beforeEach(function () {
    config([
        'services.pay_personal.webhook_secret' => 'test-secret',
        'push.vapid.public_key' => 'test-public', 'push.vapid.private_key' => 'test-private',
    ]);
    $this->sender = new FakePushSender;
    $this->app->instance(PushSender::class, $this->sender);

    StoreInfo::query()->create(['name' => 'Shop', 'bank_account' => '123 456', 'bank_bin' => '970436']);
    $this->customer = Customer::query()->create(['name' => 'Thầu Push', 'phone' => '0911000222']);
    $this->project = Project::query()->create(['customer_id' => $this->customer->id, 'name' => 'CT Push']);
    Invoice::query()->create(['project_id' => $this->project->id, 'code' => 'HD-P', 'invoice_date' => '2026-11-01', 'total_amount' => 1500000]);
    app(ProjectDebtService::class)->recalculate($this->project->id);

    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->customerDevice = transferDevice($this->customer, 'customer');
    $this->adminDevice = transferDevice($this->admin, 'admin');
    transferDevice(Customer::query()->create(['name' => 'Khác', 'phone' => '0911000333']), 'other-customer');
    $this->code = 'NGUYEN VAN A '.$this->project->paymentCode();
});

it('tells the customer and admins when a transfer is matched automatically', function () {
    pushTransfer(['description' => $this->code])->assertNoContent();

    $customerMessage = $this->sender->sent[$this->customerDevice->id] ?? null;
    $adminMessage = $this->sender->sent[$this->adminDevice->id] ?? null;
    expect($this->sender->sentTo())->toBe([$this->customerDevice->id, $this->adminDevice->id])
        ->and($customerMessage->title)->toContain('Đã nhận')->toContain('1.000.000')
        ->and($customerMessage->url)->toBe(route('portal.home'))
        ->and($adminMessage->title)->toContain('tự trừ nợ')
        ->and($adminMessage->url)->toBe(route('admin.bank-transfers.index'));
});

it('sends nothing more when the provider resends the same transfer', function () {
    pushTransfer(['description' => $this->code])->assertNoContent();
    $this->sender->sent = [];
    $calls = $this->sender->calls;

    pushTransfer(['description' => $this->code])->assertNoContent();

    expect($this->sender->calls)->toBe($calls)
        ->and(Payment::query()->count())->toBe(1);
});

it('tells only the customer when an admin assigns the transfer by hand', function () {
    pushTransfer()->assertNoContent();
    $this->sender->sent = [];

    $event = BankTransferEvent::query()->sole();
    $this->actingAs($this->admin)
        ->post(route('admin.bank-transfers.assign', $event), ['project_id' => $this->project->id])
        ->assertRedirect();

    expect($this->sender->sentTo())->toBe([$this->customerDevice->id]);
});

it('tells admins about a transfer without a project code', function () {
    pushTransfer(['description' => 'chuyen tien khong ghi ma'])->assertNoContent();

    expect($this->sender->sentTo())->toBe([$this->adminDevice->id])
        ->and($this->sender->sent[$this->adminDevice->id]->title)->toContain('chưa gán')
        ->and($this->sender->sent[$this->adminDevice->id]->url)->toBe(route('admin.bank-transfers.index'));
});

it('tells admins when the amount differs from the manual receipt with the same reference', function () {
    Payment::query()->create([
        'project_id' => $this->project->id, 'payment_date' => '2026-12-07', 'amount' => 900000,
        'payment_type' => Payment::normalizeType('tung_dot'), 'for_project' => 'project',
        'payment_method' => 'bank_transfer', 'reference_code' => 'FT26341XY',
    ]);

    pushTransfer(['description' => $this->code])->assertNoContent();

    expect(BankTransferEvent::query()->sole()->payment_id)->toBeNull()
        ->and($this->sender->sentTo())->toBe([$this->adminDevice->id])
        ->and($this->sender->sent[$this->adminDevice->id]->title)->toContain('chưa gán');
});

it('tells nobody about money into another account', function () {
    pushTransfer(['description' => $this->code, 'accountNumber' => '999999'])->assertNoContent();

    expect($this->sender->calls)->toBe(0);
});

it('tells nobody when an ignored transfer is matched again', function () {
    pushTransfer(['description' => 'khong ma'])->assertNoContent();
    $this->sender->sent = [];
    $calls = $this->sender->calls;
    $event = BankTransferEvent::query()->sole();
    $event->forceFill(['ignored_at' => now()])->save();

    app(\App\Services\BankTransferMatcher::class)->match($event->id);
    app()->terminate();

    expect($this->sender->calls)->toBe($calls);
});

it('tells nobody when matching rolls back', function () {
    $this->app->instance(PaymentAllocationService::class, new class extends PaymentAllocationService
    {
        public function __construct()
        {
        }

        public function allocate(Payment $payment, ?int $specificInvoiceId = null): void
        {
            throw new RuntimeException('allocation failed');
        }
    });

    pushTransfer(['description' => $this->code])->assertNoContent();

    expect(BankTransferEvent::query()->sole()->payment_id)->toBeNull()
        ->and(Payment::query()->count())->toBe(0)
        ->and($this->sender->calls)->toBe(0);
});
