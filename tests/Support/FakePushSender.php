<?php

namespace Tests\Support;

use App\Models\PushSubscription;
use App\Services\Push\PushMessage;
use App\Services\Push\PushResult;
use App\Services\Push\PushSender;
use RuntimeException;

/** Thay WebPushSender trong test: ghi lại thông báo, trả kết quả cấu hình theo endpoint. */
class FakePushSender implements PushSender
{
    /** @var array<int, PushMessage> subscription id => message */
    public array $sent = [];

    public int $calls = 0;

    /** @var array<string, string> endpoint => 'ok' | 'expired' | 'failed' */
    public array $outcomes = [];

    public bool $throws = false;

    public function sendMany(array $subs, PushMessage $message): array
    {
        $this->calls++;
        if ($this->throws) {
            throw new RuntimeException('push service down');
        }

        $results = [];
        foreach ($subs as $sub) {
            /** @var PushSubscription $sub */
            $this->sent[$sub->id] = $message;
            $outcome = $this->outcomes[$sub->endpoint] ?? 'ok';
            $results[$sub->id] = new PushResult($outcome === 'ok', $outcome === 'expired');
        }

        return $results;
    }

    /** @return list<int> */
    public function sentTo(): array
    {
        $ids = array_keys($this->sent);
        sort($ids);

        return $ids;
    }
}
