<?php

use App\Models\Customer;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

it('previews a photographed invoice and updates only the selected project when saved', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $customer = Customer::create(['name' => 'Anh Chi', 'phone' => '0900000000']);
    $project = Project::create(['name' => 'Lê Văn Thịnh', 'customer_id' => $customer->id]);
    $items = [
        ['product_name' => 'Cát Bê Tông Hạt To', 'unit' => 'Xe 4 Khối', 'quantity' => 1, 'price' => 2400000],
        ['product_name' => 'Xi Măng Sao Mai Đa Dụng', 'unit' => 'Bao', 'quantity' => 30, 'price' => 95000],
        ['product_name' => 'Cát Bê Tông Hạt To', 'unit' => 'Xe 4 Khối', 'quantity' => 1, 'price' => 2400000],
        ['product_name' => 'Cát Bê Tông Hạt To', 'unit' => 'Xe 4 Khối', 'quantity' => 1, 'price' => 2400000],
        ['product_name' => 'Xi Măng Sao Mai Đa Dụng', 'unit' => 'Bao', 'quantity' => 20, 'price' => 95000],
    ];
    config(['services.invoice_image.api_key' => 'test-key']);
    Http::fake(['api.openai.com/v1/responses' => Http::response([
        'status' => 'completed',
        'output' => [['content' => [['type' => 'output_text', 'text' => json_encode([
            'invoice_date' => '2026-11-28',
            'customer_name' => 'Anh Chi',
            'address' => 'đường Lê Văn Thịnh',
            'printed_total' => 11950000,
            'items' => $items,
        ], JSON_THROW_ON_ERROR)]]]],
    ])]);

    $createUrl = route('projects.invoices.create', $project);
    $this->post(route('projects.invoices.read-image', $project), [
        'invoice_image' => UploadedFile::fake()->image('invoice.png'),
    ])->assertRedirect($createUrl)
        ->assertSessionHas('invoice_image_preview.' . $project->id . '.items', $items);
    $this->assertDatabaseCount('invoices', 0);
    $this->get($createUrl)->assertOk()->assertSee('11.950.000')->assertSee('2026-11-28');

    $this->post(route('projects.invoices.store', $project), [
        'invoice_date' => '2026-11-28',
        'items' => $items,
    ])->assertRedirect(route('projects.invoices.index', $project));
    $this->assertDatabaseHas('invoices', ['project_id' => $project->id, 'total_amount' => 11950000]);
    $this->assertDatabaseCount('invoice_items', 5);
    $this->assertDatabaseHas('projects', ['id' => $project->id, 'total_debt' => 11950000]);
});
