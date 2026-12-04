<?php

use App\Models\BankTransferEvent;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectDebtService;

function projectWithDebt(string $name, int $debt): Project
{
    $customer = Customer::query()->create(['name' => 'Khách '.$name, 'phone' => '09'.random_int(10000000, 99999999)]);
    $project = Project::query()->create(['customer_id' => $customer->id, 'name' => $name]);
    Invoice::query()->create(['project_id' => $project->id, 'code' => 'HD-'.$name, 'invoice_date' => '2026-11-01', 'total_amount' => $debt]);
    app(ProjectDebtService::class)->recalculate($project->id);

    return $project;
}

function transferEvent(array $overrides = []): BankTransferEvent
{
    return BankTransferEvent::query()->create(array_merge([
        'provider_event_id' => random_int(1000, 999999),
        'bank' => 'ACB',
        'transaction_at' => '2026-12-04 08:00:00',
        'account_number' => '123456',
        'amount' => 400000,
        'reference_code' => 'REF'.random_int(100, 999),
        'description' => 'chuyen tien khong ghi ma',
        'created_at' => now(),
    ], $overrides));
}

beforeEach(function () {
    $this->a = projectWithDebt('CT A', 1000000);
    $this->b = projectWithDebt('CT B', 300000);
});

it('assigns an unmatched transfer to a project by hand', function () {
    actingAsAdmin();
    $event = transferEvent();

    $this->post(route('admin.bank-transfers.assign', $event), ['project_id' => $this->a->id])->assertRedirect();

    $event->refresh();
    expect($event->match_source)->toBe('manual')
        ->and($event->payment_id)->not->toBeNull()
        ->and((float) $this->a->fresh()->total_debt)->toBe(600000.0);
});

it('refuses to assign a transfer twice', function () {
    actingAsAdmin();
    $event = transferEvent();
    $this->post(route('admin.bank-transfers.assign', $event), ['project_id' => $this->a->id]);

    $this->post(route('admin.bank-transfers.assign', $event), ['project_id' => $this->b->id])
        ->assertSessionHasErrors('project_id');

    expect(Payment::query()->count())->toBe(1);
});

it('ignores and restores a transfer that is not a debt payment', function () {
    actingAsAdmin();
    $event = transferEvent();

    $this->post(route('admin.bank-transfers.ignore', $event))->assertRedirect();
    expect($event->fresh()->ignored_at)->not->toBeNull();

    $this->post(route('admin.bank-transfers.restore', $event))->assertRedirect();
    expect($event->fresh()->ignored_at)->toBeNull();
});

it('shows the matching status of each transfer', function () {
    actingAsAdmin();
    transferEvent(['description' => 'chua gan']);
    $ignored = transferEvent(['description' => 'tien ca nhan']);
    $ignored->forceFill(['ignored_at' => now()])->save();
    $overpaid = transferEvent(['amount' => 500000]);
    $this->post(route('admin.bank-transfers.assign', $overpaid), ['project_id' => $this->b->id]);

    $this->get(route('admin.bank-transfers.index'))
        ->assertOk()
        ->assertSee('Chưa gán')
        ->assertSee('Bỏ qua')
        ->assertSee('Đã gán')
        ->assertSee('CT B')
        ->assertSee('Trả dư');
});

it('lets the shop re-assign a transfer after deleting a wrong payment', function () {
    actingAsAdmin();
    $event = transferEvent();
    $this->post(route('admin.bank-transfers.assign', $event), ['project_id' => $this->a->id]);
    $this->delete(route('payments.destroy', $event->fresh()->payment_id));

    expect((float) $this->a->fresh()->total_debt)->toBe(1000000.0);

    $this->post(route('admin.bank-transfers.assign', $event), ['project_id' => $this->b->id])->assertRedirect();

    expect((float) $this->b->fresh()->total_debt)->toBe(0.0)
        ->and((float) $this->a->fresh()->total_debt)->toBe(1000000.0);
});

it('keeps the transfer actions admin-only', function () {
    $this->actingAs(User::factory()->create(['role' => 'employee']));
    $event = transferEvent();

    $this->post(route('admin.bank-transfers.assign', $event), ['project_id' => $this->a->id])->assertForbidden();
    $this->post(route('admin.bank-transfers.ignore', $event))->assertForbidden();
    $this->post(route('admin.bank-transfers.restore', $event))->assertForbidden();
});
