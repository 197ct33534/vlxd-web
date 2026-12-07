<?php

namespace App\Services\Push;

use App\Models\Customer;
use App\Models\Order;
use App\Models\PushSubscription;
use App\Models\User;
use Throwable;

/**
 * Gửi Web Push tới khách, một nhân viên hoặc mọi admin. Gửi sau khi trả response nên
 * không làm chậm thao tác; lỗi push service chỉ được report(), không bao giờ lọt ra ngoài.
 */
class PushNotifier
{
    public function __construct(private readonly PushSender $sender)
    {
    }

    public function toCustomer(Customer $customer, PushMessage $message): void
    {
        $this->queue($customer->pushSubscriptions()->pluck('id')->all(), $message);
    }

    /** Báo khách của đơn khi đơn đổi trạng thái (xem OrderPushMessages::forCustomer). */
    public function orderEvent(Order $order, string $event): void
    {
        $order->loadMissing('customer');
        if ($order->customer) {
            $this->toCustomer($order->customer, OrderPushMessages::forCustomer($order, $event));
        }
    }

    public function toUser(User $user, PushMessage $message): void
    {
        $this->queue($user->pushSubscriptions()->pluck('id')->all(), $message);
    }

    public function toAdmins(PushMessage $message): void
    {
        $ids = PushSubscription::query()
            ->where('subscriber_type', (new User)->getMorphClass())
            ->whereIn('subscriber_id', User::query()->where('role', 'admin')->select('id'))
            ->pluck('id')
            ->all();

        $this->queue($ids, $message);
    }

    /** Gửi ngay (chạy trong job sau response). */
    public function deliver(array $subscriptionIds, PushMessage $message): void
    {
        $subs = PushSubscription::query()->whereIn('id', $subscriptionIds)->get();
        if ($subs->isEmpty()) {
            return;
        }

        try {
            $results = $this->sender->sendMany($subs->all(), $message);
        } catch (Throwable $e) {
            report($e);

            return;
        }

        $expired = [];
        $delivered = [];
        foreach ($results as $id => $result) {
            if ($result->expired) {
                $expired[] = $id;
            } elseif ($result->ok) {
                $delivered[] = $id;
            }
        }

        if ($expired !== []) {
            PushSubscription::query()->whereIn('id', $expired)->delete();
        }
        if ($delivered !== []) {
            PushSubscription::query()->whereIn('id', $delivered)->update(['last_used_at' => now()]);
        }
    }

    /** @param array<int, int|string> $subscriptionIds */
    private function queue(array $subscriptionIds, PushMessage $message): void
    {
        if ($subscriptionIds === [] || ! PushConfig::ready()) {
            return;
        }

        // Gửi sau khi trả response (Apache mod_php: chạy trong terminate). Laravel không xóa
        // callback terminating sau khi chạy, nên cờ $done chặn gửi lặp khi app terminate nhiều lần.
        $ids = array_map('intval', $subscriptionIds);
        $done = false;
        app()->terminating(static function () use (&$done, $ids, $message) {
            if ($done) {
                return;
            }
            $done = true;
            app(PushNotifier::class)->deliver($ids, $message);
        });
    }
}
