<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use App\Services\DeliveryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DriverUiDemoSeeder extends Seeder
{
    public function run(DeliveryService $deliveries): void
    {
        DB::transaction(function () use ($deliveries) {
            $driver = User::where('role', 'driver')
                ->orderByRaw('CASE WHEN email = ? THEN 0 ELSE 1 END', ['driver@vlxd.test'])
                ->orderBy('id')->firstOrFail();

            foreach (['001' => 'pending', '002' => 'delivering'] as $suffix => $status) {
                $invoice = Invoice::where('code', "UI-DEMO-$suffix")->firstOrFail();
                $project = $invoice->project;
                $line = $invoice->items()->firstOrFail();
                $order = Order::firstOrCreate(['code' => "DH-DEMO-DRIVER-$suffix"], [
                    'customer_id' => $project->customer_id,
                    'project_id' => $project->id,
                    'delivery_address' => $project->address,
                    'driver_id' => $driver->id,
                    'status' => $status === 'pending' ? 'confirmed' : 'delivering',
                    'confirmed_at' => now(),
                    'total_amount' => $line->amount,
                    'note' => '[Demo UI] Đơn giao thử',
                ]);
                if (!$order->wasRecentlyCreated) {
                    continue;
                }

                $item = $order->items()->create($line->only(['product_name', 'unit', 'quantity', 'price', 'amount']));
                $note = $deliveries->createDeliveryNote($order, [
                    'driver_id' => $driver->id,
                    'license_plate' => '51C-000.01',
                    'is_direct_delivery' => true,
                    'note' => '[Demo UI] Chuyến giao thử',
                    'items' => [['order_item_id' => $item->id, 'quantity' => $item->quantity]],
                ]);
                if ($status === 'delivering') {
                    $note->update(['status' => $status]);
                }
            }
        });
    }
}
