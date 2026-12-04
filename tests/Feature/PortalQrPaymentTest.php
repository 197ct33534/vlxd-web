<?php

use App\Models\BankTransferEvent;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\StoreInfo;
use App\Services\BankTransferMatcher;
use App\Services\ProjectDebtService;

function debtProject(Customer $customer, int $debt, string $name = 'CT QR'): Project
{
    $project = Project::query()->create(['customer_id' => $customer->id, 'name' => $name]);
    if ($debt > 0) {
        Invoice::query()->create(['project_id' => $project->id, 'code' => 'HD-'.$project->id, 'invoice_date' => '2026-11-01', 'total_amount' => $debt]);
    }
    app(ProjectDebtService::class)->recalculate($project->id);

    return $project->fresh();
}

beforeEach(function () {
    $this->store = StoreInfo::query()->create(['name' => 'Shop QR', 'bank_bin' => '970436', 'bank_account' => '0123456789', 'bank_owner' => 'CH VLXD']);
    $this->customer = Customer::query()->create(['name' => 'Thầu QR', 'phone' => '0900111222']);
    $this->project = debtProject($this->customer, 1500000);
    $this->withSession(['portal_customer_id' => $this->customer->id]);
});

it('shows a VietQR for the customer own project with the debt as default amount', function () {
    $this->get(route('portal.payments.show', $this->project))
        ->assertOk()
        ->assertSee('VLXD CT'.$this->project->id)
        ->assertSee('data-vietqr-payload="000201', false)
        ->assertSee('54071500000', false)
        ->assertSee('value="1500000"', false);

    // Ô "Còn nợ" ở đầu trang (mf-price) phải cập nhật theo số nợ mới khi tiền về.
    expect($this->get(route('portal.payments.show', $this->project))->getContent())
        ->toMatch('/<p class="mf-price[^"]*"[^>]*x-text="format\(newDebt\)/');
});

it('rebuilds the QR for a partial amount', function () {
    $this->get(route('portal.payments.show', [$this->project, 'amount' => 700000]))
        ->assertOk()
        ->assertSee('5406700000', false);
});

it('rejects amounts above the debt or below the minimum', function (int $amount) {
    $this->get(route('portal.payments.show', [$this->project, 'amount' => $amount]))
        ->assertSessionHasErrors('amount');
})->with([1500001, 999]);

it('accepts a tiny remaining debt below 1000 đ', function () {
    $small = debtProject($this->customer, 500, 'CT lẻ');

    $this->get(route('portal.payments.show', [$small, 'amount' => 500]))
        ->assertOk()
        ->assertSee('5403500', false);
});

it('hides other customers projects', function () {
    $other = debtProject(Customer::query()->create(['name' => 'Người khác', 'phone' => '0900333444']), 900000);

    $this->get(route('portal.payments.show', $other))->assertNotFound();
    $this->get(route('portal.payments.status', [$other, 'since' => time()]))->assertNotFound();
});

it('sends guests to the portal login', function () {
    $this->flushSession();

    $this->get(route('portal.payments.show', $this->project))->assertRedirect(route('portal.login'));
});

it('asks the customer to contact the shop when no bank is configured', function () {
    $this->store->update(['bank_bin' => null]);

    $this->get(route('portal.payments.show', $this->project))
        ->assertOk()
        ->assertSee('Liên hệ shop')
        ->assertDontSee('data-vietqr-payload', false);

    $this->get(route('portal.home'))->assertDontSee('Trả nợ bằng QR');
});

it('offers QR payment on the home page only for projects with debt', function () {
    debtProject($this->customer, 0, 'CT hết nợ');

    $html = $this->get(route('portal.home'))->assertOk()->getContent();

    expect(substr_count($html, 'Trả nợ bằng QR'))->toBe(1)
        ->and($html)->toContain(route('portal.payments.show', $this->project));
});

it('reports a received transfer to the waiting payment page', function () {
    $since = time() - 5;

    $this->getJson(route('portal.payments.status', [$this->project, 'since' => $since]))
        ->assertOk()
        ->assertJson(['received' => false, 'amount' => null, 'total_debt' => 1500000]);

    $event = BankTransferEvent::query()->create([
        'provider_event_id' => 777, 'bank' => 'VCB', 'transaction_at' => now(), 'account_number' => '0123456789',
        'amount' => 600000, 'description' => 'VLXD CT'.$this->project->id, 'created_at' => now(),
    ]);
    app(BankTransferMatcher::class)->match($event->id);

    $this->getJson(route('portal.payments.status', [$this->project, 'since' => $since]))
        ->assertOk()
        ->assertJson(['received' => true, 'amount' => 600000, 'total_debt' => 900000]);
});

it('builds the QR with digits only when the account was typed with dashes', function () {
    $this->store->update(['bank_account' => '0123-456-789']);

    $this->get(route('portal.payments.show', $this->project))
        ->assertOk()
        ->assertSee('01100123456789', false);
});

it('tells the customer to contact the shop on the home page when QR is not set up', function () {
    $this->store->update(['bank_bin' => null]);

    $this->get(route('portal.home'))
        ->assertOk()
        ->assertSee('Liên hệ shop để thanh toán');
});
