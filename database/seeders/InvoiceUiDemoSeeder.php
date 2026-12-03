<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Services\PaymentAllocationService;
use App\Services\ProjectDebtService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InvoiceUiDemoSeeder extends Seeder
{
    public function run(): void
    {
        $samples = [
            ['001', 'Nguyễn Văn An', 'Nhà phố An Phú', 'dang_thi_cong', 'active', 'Xi măng PCB40', 'bao', 50, 89000, 3000000],
            ['002', 'Trần Thị Bình', 'Sửa nhà Bình Minh', 'hoan_thanh', 'active', 'Gạch ống', 'viên', 2000, 2100, 4200000],
            ['003', 'Lê Minh Cường', 'Kho vật tư Long Bình', 'tam_ngung', 'inactive', 'Đá 1x2', 'm³', 3, 900000, 0],
        ];

        DB::transaction(function () use ($samples) {
            foreach ($samples as [$suffix, $name, $projectName, $projectStatus, $customerStatus, $product, $unit, $quantity, $price, $paid]) {
                $customer = Customer::firstOrCreate(
                    ['name' => "[Demo UI] $name", 'phone' => "0900000$suffix"],
                    ['address' => 'TP.HCM', 'status' => $customerStatus]
                );
                $project = $customer->projects()->firstOrCreate(['name' => $projectName], [
                    'address' => $customer->address,
                    'status' => $projectStatus,
                ]);
                $issuedOn = now()->subDays(3)->toDateString();
                $invoice = $project->invoices()->firstOrCreate(['code' => "UI-DEMO-$suffix"], [
                    'invoice_date' => $issuedOn,
                    'total_amount' => $quantity * $price,
                ]);

                if (!$invoice->wasRecentlyCreated) {
                    continue;
                }

                $invoice->items()->create([
                    'date' => $issuedOn,
                    'product_name' => $product,
                    'unit' => $unit,
                    'quantity' => $quantity,
                    'price' => $price,
                    'amount' => $quantity * $price,
                ]);

                if ($paid > 0) {
                    $payment = $project->payments()->create([
                        'payment_date' => now()->toDateString(),
                        'amount' => $paid,
                        'payment_type' => $paid < $invoice->total_amount ? 'tung_dot' : 'mot_lan',
                        'payment_method' => $suffix === '001' ? 'bank_transfer' : 'cash',
                        'reference_code' => $suffix === '001' ? 'CK-UI-DEMO-001' : null,
                    ]);
                    app(PaymentAllocationService::class)->allocate($payment, $invoice->id);
                } else {
                    app(ProjectDebtService::class)->recalculate($project->id);
                }
            }
        });
    }
}
