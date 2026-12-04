<?php

use App\Models\BankTransferEvent;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Project;
use App\Models\StoreInfo;
use App\Services\BankTransferMatcher;
use App\Services\PaymentAllocationService;
use App\Services\ProjectDebtService;

function sendTransfer(array $overrides = [])
{
    $payload = array_merge([
        'id' => 501,
        'gateway' => 'Vietcombank',
        'transactionDate' => '2026-12-04 09:30:00',
        'accountNumber' => '123456',
        'transferType' => 'in',
        'transferAmount' => 1000000,
        'referenceCode' => 'FT26338AB',
        'code' => null,
        'description' => 'NGUYEN VAN A chuyen tien',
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

beforeEach(function () {
    config(['services.pay_personal.webhook_secret' => 'test-secret']);
    StoreInfo::query()->create(['name' => 'Shop', 'bank_account' => '123 456', 'bank_bin' => '970436']);

    $customer = Customer::query()->create(['name' => 'Thầu CK', 'phone' => '0911000111']);
    $this->project = Project::query()->create(['customer_id' => $customer->id, 'name' => 'CT CK']);
    Invoice::query()->create([
        'project_id' => $this->project->id, 'code' => 'HD-CK', 'invoice_date' => '2026-11-01', 'total_amount' => 1500000,
    ]);
    app(ProjectDebtService::class)->recalculate($this->project->id);
    $this->code = 'NGUYEN VAN A '.$this->project->paymentCode();
});

it('turns a transfer with the project code into a payment that lowers the debt', function () {
    sendTransfer(['description' => $this->code])->assertNoContent();

    $payment = Payment::query()->sole();
    expect($payment->project_id)->toBe($this->project->id)
        ->and($payment->payment_method)->toBe('bank_transfer')
        ->and((float) $payment->amount)->toBe(1000000.0)
        ->and($payment->reference_code)->toBe('FT26338AB')
        ->and((float) $this->project->fresh()->total_debt)->toBe(500000.0);

    $event = BankTransferEvent::query()->sole();
    expect($event->payment_id)->toBe($payment->id)
        ->and($event->project_id)->toBe($this->project->id)
        ->and($event->match_source)->toBe('auto')
        ->and((int) $event->debt_before_match)->toBe(1500000)
        ->and($event->matched_at)->not->toBeNull();
});

it('creates only one payment when the same transfer arrives twice or is matched again', function () {
    sendTransfer(['description' => $this->code]);
    sendTransfer(['description' => $this->code]);
    $event = BankTransferEvent::query()->sole();

    $again = app(BankTransferMatcher::class)->match($event->id);

    expect(Payment::query()->count())->toBe(1)
        ->and($again?->id)->toBe($event->fresh()->payment_id);
});

it('ignores transfers into another account', function () {
    sendTransfer(['description' => $this->code, 'accountNumber' => '999999'])->assertNoContent();

    expect(Payment::query()->count())->toBe(0)
        ->and(BankTransferEvent::query()->sole()->payment_id)->toBeNull();
});

it('links to an existing hand-entered payment with the same bank reference', function () {
    $manual = Payment::query()->create([
        'project_id' => $this->project->id, 'payment_date' => '2026-12-04', 'amount' => 1000000,
        'payment_type' => Payment::normalizeType('tung_dot'), 'for_project' => 'project',
        'payment_method' => 'bank_transfer', 'reference_code' => 'FT26338AB',
    ]);

    sendTransfer(['description' => $this->code]);

    expect(Payment::query()->count())->toBe(1)
        ->and(BankTransferEvent::query()->sole()->payment_id)->toBe($manual->id);
});

it('leaves transfers without a project code unassigned', function () {
    sendTransfer(['description' => 'Thanh toan PAY42', 'code' => 'PAY42'])->assertNoContent();

    expect(Payment::query()->count())->toBe(0)
        ->and(BankTransferEvent::query()->sole()->project_id)->toBeNull();
});

it('puts the transfer back to unassigned when its payment is deleted', function () {
    sendTransfer(['description' => $this->code]);

    Payment::query()->sole()->delete();

    $event = BankTransferEvent::query()->sole();
    expect($event->payment_id)->toBeNull()
        ->and($event->project_id)->toBeNull()
        ->and($event->matched_at)->toBeNull()
        ->and($event->match_source)->toBeNull();
});

it('still acknowledges the webhook when matching fails', function () {
    $this->mock(PaymentAllocationService::class)
        ->shouldReceive('allocate')->andThrow(new RuntimeException('boom'));

    sendTransfer(['description' => $this->code])->assertNoContent();

    expect(BankTransferEvent::query()->count())->toBe(1)
        ->and(Payment::query()->count())->toBe(0);
});

it('matches when the shop typed its account number with dots', function () {
    StoreInfo::query()->first()->update(['bank_account' => '123.456']);

    sendTransfer(['description' => $this->code, 'accountNumber' => '123456']);

    expect(Payment::query()->count())->toBe(1);
});

it('records the debt before matching rounded up like the QR page', function () {
    Invoice::query()->create([
        'project_id' => $this->project->id, 'code' => 'HD-LE', 'invoice_date' => '2026-11-02', 'total_amount' => 0.40,
    ]);
    app(ProjectDebtService::class)->recalculate($this->project->id);

    sendTransfer(['description' => $this->code, 'transferAmount' => 1500001]);

    $event = BankTransferEvent::query()->sole();
    expect((int) $event->debt_before_match)->toBe(1500001)
        ->and($event->isOverpaid())->toBeFalse();
});

it('does not link a hand-entered payment whose amount differs', function () {
    Payment::query()->create([
        'project_id' => $this->project->id, 'payment_date' => '2026-12-04', 'amount' => 900000,
        'payment_type' => Payment::normalizeType('tung_dot'), 'for_project' => 'project',
        'payment_method' => 'bank_transfer', 'reference_code' => 'FT26338AB',
    ]);

    sendTransfer(['description' => $this->code]);

    expect(Payment::query()->count())->toBe(1)
        ->and(BankTransferEvent::query()->sole()->payment_id)->toBeNull();
});
