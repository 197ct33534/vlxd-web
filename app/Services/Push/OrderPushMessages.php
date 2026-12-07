<?php

namespace App\Services\Push;

use App\Models\DeliveryNote;
use App\Models\Order;

/** Nội dung thông báo cho các sự kiện đơn hàng và chuyến giao. */
class OrderPushMessages
{
    /** @param string $event confirmed | delivering | partially_delivered | delivered | cancelled */
    public static function forCustomer(Order $order, string $event): PushMessage
    {
        [$title, $body] = match ($event) {
            'confirmed' => ["Đơn {$order->code} đã được xác nhận", 'Cửa hàng đã nhận đơn và sẽ sắp xếp giao sớm.'],
            'delivering' => ["Đơn {$order->code} đang được giao", 'Xe đang trên đường tới công trình.'],
            'partially_delivered' => ["Đơn {$order->code} đã giao một phần", 'Phần còn lại sẽ giao ở chuyến sau.'],
            'delivered' => ["Đơn {$order->code} đã giao đủ", 'Cảm ơn anh/chị đã đặt hàng.'],
            'cancelled' => ["Đơn {$order->code} đã bị hủy", 'Liên hệ cửa hàng nếu cần đặt lại.'],
            default => ["Đơn {$order->code}: {$order->statusLabel()}", 'Mở để xem chi tiết đơn hàng.'],
        };

        return new PushMessage($title, $body, route('portal.orders.show', $order), 'order-'.$order->id);
    }

    public static function newOrderForAdmins(Order $order): PushMessage
    {
        $order->loadMissing('customer');
        $lines = $order->items()->count();
        $body = trim(($order->customer->name ?? 'Khách').' đặt '.$lines.' mặt hàng'
            .($order->total_amount > 0 ? ' · '.number_format((float) $order->total_amount, 0, ',', '.').'đ' : ''));

        return new PushMessage("Đơn mới {$order->code}", $body, route('admin.orders.show', $order), 'order-'.$order->id);
    }

    public static function tripForDriver(DeliveryNote $note): PushMessage
    {
        $note->loadMissing('order');
        $parts = array_filter([
            'Đơn '.$note->order->code,
            'giao '.$note->delivery_date->format('d/m'),
            $note->order->delivery_address,
        ]);

        return new PushMessage("Chuyến mới {$note->code}", implode(' · ', $parts), route('driver.show', $note), 'note-'.$note->id);
    }
}
