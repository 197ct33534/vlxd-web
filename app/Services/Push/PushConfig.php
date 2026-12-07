<?php

namespace App\Services\Push;

class PushConfig
{
    /** Đủ cặp khóa VAPID để gửi Web Push. */
    public static function ready(): bool
    {
        return filled(config('push.vapid.public_key')) && filled(config('push.vapid.private_key'));
    }

    public static function publicKey(): ?string
    {
        return self::ready() ? (string) config('push.vapid.public_key') : null;
    }

    /**
     * Trên Windows, openssl_pkey_new() (tạo khóa EC cho VAPID và mã hóa từng tin) cần openssl.cnf.
     * Nếu chưa đặt OPENSSL_CONF thì trỏ tới file đi kèm bản PHP đang chạy. Linux: không làm gì.
     */
    public static function ensureOpenSslConfig(): void
    {
        if (PHP_OS_FAMILY !== 'Windows' || getenv('OPENSSL_CONF')) {
            return;
        }

        $config = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf';
        if (is_file($config)) {
            putenv('OPENSSL_CONF='.$config);
        }
    }
}
