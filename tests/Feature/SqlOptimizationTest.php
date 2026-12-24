<?php

use App\Http\Controllers\Admin\CustomerDebtController;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\CreditCheckService;
use App\Services\DeliveryService;
use App\Services\MonthlyReportService;
use App\Services\PaymentAllocationService;
use App\Services\StockService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->customer = Customer::create(['name' => 'An', 'email' => 'an@example.test', 'credit_days' => 10]);
    $this->project = $this->customer->projects()->create(['name' => 'A']);
});

it('indexes the project timelines and keeps email search and project count sorting', function () {
    expect(Schema::hasIndex('invoices', ['project_id', 'invoice_date']))->toBeTrue()
        ->and(Schema::hasIndex('payments', ['project_id', 'payment_date']))->toBeTrue();
    actingAsAdmin();
    $other = Customer::create(['name' => 'B', 'email' => 'b@example.test']);
    $other->projects()->createMany([['name' => 'B1'], ['name' => 'B2']]);
    $customers = $this->get(route('customers.index', ['search' => 'example.test', 'sort' => 'projects_desc']))
        ->assertOk()->viewData('customers');
    expect($customers->pluck('name')->all())->toBe(['B', 'An']);
});

it('bounds credit queries and preserves due dates, overrides and partial payments', function () {
    $due = today()->subDays(10);
    foreach (range(1, 10) as $n) {
        $project = $this->customer->projects()->create(['name' => 'Other'.$n, 'credit_days' => $n]);
        $project->invoices()->create(['invoice_date' => $due, 'total_amount' => 100]);
    }
    foreach (['partial' => 11, 'paid' => 12, 'today' => 10, 'undated' => null] as $code => $age) {
        $invoice = $this->project->invoices()->create([
            'code' => $code, 'invoice_date' => $age ? today()->subDays($age) : null, 'total_amount' => 100,
        ]);
        if ($age > 10) {
            $payment = $this->project->payments()->create(['amount' => $age === 11 ? 99.99 : 100]);
            $invoice->paymentAllocations()->create(['payment_id' => $payment->id, 'amount' => $payment->amount]);
        }
    }
    DB::enableQueryLog();
    $customers = app(CustomerDebtController::class)->index(app(CreditCheckService::class))->getData()['customers'];
    $queries = DB::getQueryLog();
    DB::disableQueryLog();
    $lines = $customers->first()['projects']->keyBy('project.name');
    expect(count($queries))->toBeLessThanOrEqual(4)
        ->and($lines['A']['credit']['details']['overdue'])->toBe(['partial'])
        ->and($lines['Other1']['credit']['is_exceeded'])->toBeTrue()
        ->and($lines['Other10']['credit']['is_exceeded'])->toBeFalse();
});

it('reallocates a payment to the selected invoice first then follows FIFO without a sum per invoice', function () {
    $invoices = $this->project->invoices()->createMany(array_fill(0, 100, [
        'invoice_date' => '2026-01-10', 'total_amount' => 100,
    ]));
    $allocate = app(PaymentAllocationService::class);
    $first = $this->project->payments()->create(['amount' => 9900]);
    $allocate->allocate($first);
    $last = $this->project->payments()->create(['amount' => 40.25]);

    DB::enableQueryLog();
    $allocate->allocate($last);
    $queries = DB::getQueryLog();
    DB::disableQueryLog();
    expect(count($queries))->toBeLessThanOrEqual(8)
        ->and($last->paymentAllocations()->sole()->invoice_id)->toEqual($invoices->last()->id);
    $first->update(['amount' => 70]);
    $allocate->allocate($first, $invoices->last()->id);
    $rows = $first->paymentAllocations()->orderBy('id')->get();
    expect($rows->pluck('invoice_id')->all())->toEqual([$invoices->last()->id, $invoices->first()->id])
        ->and($rows->pluck('amount')->all())->toBe(['59.75', '10.25'])
        ->and($this->project->fresh()->total_debt)->toBe('9889.75');
});

it('groups both receipt sources by month, excludes adjustments and fills missing months', function () {
    $this->travelTo(now()->setDate(2026, 2, 8));
    foreach (['2025-02-28', '2025-03-01', '2025-12-31', '2026-02-28', '2026-03-01'] as $date) {
        $this->project->invoices()->create(['invoice_date' => $date, 'total_amount' => 123.45]);
    }
    $this->project->payments()->create(['payment_date' => '2025-12-31', 'amount' => 40]);
    $this->customer->advances()->create(['payment_date' => '2025-12-31', 'amount' => 3, 'reference_code' => 'a', 'payment_method' => 'cash']);
    $this->customer->advances()->create(['payment_date' => '2025-12-31', 'amount' => 15, 'reference_code' => 'b', 'payment_method' => Payment::DEBT_ADJUSTMENT]);
    $this->project->payments()->create(['payment_date' => '2025-12-31', 'amount' => -20, 'payment_method' => Payment::DEBT_ADJUSTMENT]);
    $chart = app(MonthlyReportService::class)->last12Months();
    expect($chart['labels'])->toHaveCount(12)
        ->and($chart['labels'][0])->toBe('03/2025')
        ->and($chart['invoice_totals'])->toBe(array_replace(array_fill(0, 12, 0.0), [0 => 123.45, 9 => 123.45, 11 => 123.45]))
        ->and($chart['payment_totals'])->toBe(array_replace(array_fill(0, 12, 0.0), [9 => 43.0]));
});

it('paginates payments separately and scopes searched and pinned invoice options', function (bool $mobile) {
    actingAsAdmin();
    if ($mobile) {
        useMobileUserAgent();
    }
    $invoices = $this->project->invoices()->createMany(array_map(fn ($id) => [
        'code' => 'Test-'.$id, 'invoice_date' => '2026-04-02', 'total_amount' => 100,
    ], range(1, 35)));
    $payments = $this->project->payments()->createMany(array_fill(0, 16, ['payment_date' => '2026-04-03', 'amount' => 30]));
    $payments->first()->paymentAllocations()->create(['invoice_id' => $invoices->last()->id, 'amount' => 30]);
    $response = $this->get(route('projects.invoices.index', [$this->project, 'page' => 2, 'payments_page' => 2, 'tab' => 'payments']))
        ->assertOk()->assertSee('invoicePicker')->assertSee('Phân trang thanh toán');
    expect($response->viewData('invoices')->currentPage())->toBe(2)
        ->and($response->viewData('payments')->count())->toBe(1)
        ->and($response->viewData('payments')->first()->first_invoice_id)->toEqual($invoices->last()->id);
    $url = route('projects.invoices.options', $this->project);
    $this->getJson($url.'?selected='.$invoices->last()->id)->assertOk()->assertJsonCount(30, 'options')
        ->assertJsonPath('more', true)->assertJsonPath('selected.code', 'Test-35');
    $foreign = $this->customer->projects()->create(['name' => 'Other'])->invoices()->create(['code' => 'Test-35']);
    $this->getJson($url.'?q=Test-35&selected='.$foreign->id)->assertJsonCount(1, 'options')->assertJsonPath('selected', null);
})->with([false, true]);

it('keeps history changes, portal customer scope and the newest confirmed price', function () {
    actingAsAdmin();
    foreach ([10, 20, 20] as $i => $price) {
        $invoice = $this->project->invoices()->create(['invoice_date' => '2026-01-0'.($i + 1)]);
        $invoice->insertItems([['product_name' => 'Sand', 'price' => $price, 'unit' => 'm3']]);
    }
    $summary = $this->get(route('projects.price_history', $this->project))->assertOk()->viewData('summaries')->sole();
    expect($summary->line_count)->toBe(3)->and($summary->direction)->toBe('same')->and($summary->has_variation)->toBeTrue();
    $order = $this->customer->orders()->create(['code' => 'ORD', 'project_id' => $this->project->id, 'status' => 'confirmed', 'confirmed_at' => '2026-01-04']);
    $order->items()->create(['product_name' => 'Sand', 'price' => 21, 'quantity' => 2, 'unit' => 'm3']);
    $this->withSession(['portal_customer_id' => $this->customer->id]);
    $args = ['project_id' => $this->project->id, 'product_name' => 'an'];
    $this->getJson(route('portal.orders.latest-price', $args))->assertOk()->assertJsonPath('source', 'order')->assertJsonPath('price', 21);
    $this->getJson(route('portal.orders.suggest', $args))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.price', 21);
    $foreign = Customer::create(['name' => 'Foreign'])->projects()->create(['name' => 'Foreign']);
    $this->getJson(route('portal.orders.latest-price', ['project_id' => $foreign->id, 'product_name' => 'an']))->assertForbidden();
});

it('preserves unit conversions, manual overrides and stock balances for repeated products', function () {
    $product = Product::create(['name' => 'Cement', 'category' => 'C', 'base_unit' => 'kg']);
    $product->conversions()->create(['unit_name' => 'bag', 'conversion_factor' => 50]);
    $supplier = Supplier::create(['name' => 'Depot']);
    app(StockService::class)->importStock(['supplier_id' => $supplier->id], [
        ['product_id' => $product->id, 'quantity' => 100, 'unit_price' => 2],
        ['product_id' => $product->id, 'quantity' => 100, 'unit_price' => 4],
    ]);
    $order = $this->customer->orders()->create(['code' => 'O-1', 'project_id' => $this->project->id, 'status' => 'confirmed']);
    $item = $order->items()->create(['product_name' => 'Cement', 'unit' => 'bag', 'quantity' => 3, 'price' => 200]);
    $line = ['order_item_id' => $item->id, 'quantity' => 1, 'product_id' => $product->id];
    $service = app(DeliveryService::class);
    $note = $service->createDeliveryNote($order, ['items' => [$line, $line + ['is_overridden' => true, 'converted_quantity' => 42]]]);
    expect($note->items->pluck('converted_quantity')->all())->toBe(['50.000', '42.000']);
    $service->completeDelivery($note, null, null, null);
    expect($product->fresh()->stock_quantity)->toBe('108.000')->and($product->fresh()->avg_cost)->toBe('3.00');
    $another = $this->customer->orders()->create(['code' => 'O-2', 'project_id' => $this->project->id]);
    expect(fn () => $service->createDeliveryNote($another, ['items' => [$line]]))->toThrow(ModelNotFoundException::class);
    $this->assertDatabaseCount('delivery_notes', 1);
});

it('nets each customer separately including advances, overpayments and debt adjustments', function () {
    $this->project->update(['total_invoice' => 100, 'total_paid' => 10]);
    $this->customer->projects()->create(['name' => 'B', 'total_invoice' => 60, 'total_paid' => 70]);
    $this->customer->advances()->create(['payment_date' => today(), 'amount' => 30, 'reference_code' => 'a', 'payment_method' => 'cash']);
    $this->customer->advances()->create(['payment_date' => today(), 'amount' => -5, 'reference_code' => 'b', 'payment_method' => Payment::DEBT_ADJUSTMENT]);
    Customer::create(['name' => 'Other'])->projects()->create(['name' => 'C', 'total_paid' => 200]);
    expect(Customer::totalOutstandingDebt())->toBe(55.0);
});

it('syncs the latest material prices without overwriting unrelated rows or display order', function () {
    actingAsAdmin();
    $existing = \App\Models\MaterialPrice::create(['name' => 'Old', 'display_order' => 3, 'is_active' => false]);
    $invoice = $this->project->invoices()->create(['invoice_date' => today()]);
    $invoice->insertItems([
        ['product_name' => 'Old', 'unit' => 'kg', 'price' => 1],
        ['product_name' => 'New', 'unit' => 'm', 'price' => 3],
        ['product_name' => 'Old', 'unit' => 'bag', 'price' => 9],
    ]);
    $this->post(route('material-prices.sync'))->assertRedirect();
    $this->post(route('material-prices.sync'))->assertRedirect();
    $this->assertDatabaseCount('material_prices', 2);
    $this->assertDatabaseHas('material_prices', ['id' => $existing->id, 'is_active' => 1, 'unit' => 'bag', 'price' => 9, 'display_order' => 3]);
    $this->assertDatabaseHas('material_prices', ['name' => 'New', 'unit' => 'm', 'price' => 3]);
});

it('uses inclusive dates and the correct opening and closing balances for a partial PDF period', function () {
    actingAsAdmin();
    \App\Models\StoreInfo::create(['name' => 'Store']);
    foreach (['2026-03-31', '2026-04-01', '2026-04-30', '2026-05-01'] as $date) {
        $this->project->invoices()->create(['invoice_date' => $date, 'total_amount' => 100]);
        $this->project->payments()->create(['payment_date' => $date, 'amount' => 20]);
    }
    $data = [];
    \Illuminate\Support\Facades\View::composer('pdf.debt_reconciliation', function ($view) use (&$data) {
        $data = $view->getData();
    });
    $this->get(route('admin.projects.reconciliation-pdf', [$this->project, 'from_date' => '2026-04-01', 'to_date' => '2026-04-30']))
        ->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($data['opening'])->toBe(80.0)->and($data['closing'])->toBe(240.0)
        ->and($data['invoices'])->toHaveCount(2)->and($data['payments'])->toHaveCount(2)
        ->and($data['coversBook'])->toBeFalse();
});

it('keeps allocation order across batch boundaries and stores invoice items in batches', function () {
    $first = $this->project->invoices()->create(['invoice_date' => '2026-01-01', 'total_amount' => 1]);
    $first->insertItems(array_fill(0, 205, ['product_name' => 'Sand', 'price' => 1]));
    expect($first->items()->count())->toBe(205);
    foreach (range(1, 5) as $n) {
        DB::table('invoices')->insert(array_fill(0, 100, [
            'project_id' => $this->project->id, 'invoice_date' => '2026-01-02', 'total_amount' => 1,
        ]));
    }
    $payment = $this->project->payments()->create(['amount' => 500.50]);
    app(PaymentAllocationService::class)->allocate($payment);
    expect($payment->paymentAllocations()->count())->toBe(501)
        ->and($payment->paymentAllocations()->latest('id')->first()->amount)->toBe('0.50')
        ->and($this->project->fresh()->total_debt)->toBe('0.50');
});
