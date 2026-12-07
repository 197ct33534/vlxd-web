<?php

namespace App\Services\Push;

use App\Models\PushSubscription;

interface PushSender
{
    /**
     * Gửi một thông báo tới nhiều máy trong một lượt.
     *
     * @param  PushSubscription[]  $subs
     * @return array<int, PushResult> theo id đăng ký; máy không có kết quả thì vắng mặt
     */
    public function sendMany(array $subs, PushMessage $message): array;
}
