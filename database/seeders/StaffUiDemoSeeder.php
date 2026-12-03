<?php

namespace Database\Seeders;

use App\Models\DailyReport;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StaffUiDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $employees = [
                ['Phạm Minh Tuấn', '0900000101', 9500000, [1000000, 500000]],
                ['Võ Thị Mai', '0900000102', 8500000, [700000]],
                ['Đỗ Hoàng Nam', '0900000103', 7800000, []],
            ];
            foreach ($employees as [$name, $phone, $salary, $advances]) {
                $employee = Employee::firstOrCreate(
                    ['name' => "[Demo UI] $name", 'phone' => $phone],
                    ['base_salary' => $salary]
                );
                foreach ($advances as $index => $amount) {
                    $employee->salaryAdvances()->firstOrCreate(
                        ['note' => '[Demo UI] Ứng lương đợt '.($index + 1)],
                        ['amount' => $amount, 'date' => now()->subDays($index + 1)->toDateString()]
                    );
                }
            }

            $author = User::where('role', 'admin')->orderBy('id')->firstOrFail();
            foreach (['001' => 'pending', '002' => 'approved', '003' => 'rejected'] as $suffix => $status) {
                $invoice = Invoice::where('code', "UI-DEMO-$suffix")->firstOrFail();
                $item = $invoice->items()->firstOrFail();
                $note = "[Demo UI] Báo cáo $suffix";
                if ($status === 'rejected') {
                    $note .= ' – Cần kiểm tra lại số lượng giao.';
                }
                $report = DailyReport::firstOrCreate(['user_id' => $author->id, 'admin_note' => $note], [
                    'report_date' => now()->subDays((int) $suffix - 1)->toDateString(),
                    'status' => $status,
                ]);
                if ($report->wasRecentlyCreated) {
                    $report->items()->create([
                        'project_id' => $invoice->project_id,
                        'product_name' => $item->product_name,
                        'unit' => $item->unit,
                        'quantity' => $item->quantity,
                        'price' => $item->price,
                    ]);
                }
            }
        });
    }
}
