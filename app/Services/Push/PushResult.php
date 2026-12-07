<?php

namespace App\Services\Push;

final class PushResult
{
    /** @param bool $expired push service trả 404/410: đăng ký không còn dùng được */
    public function __construct(
        public readonly bool $ok,
        public readonly bool $expired,
    ) {
    }
}
