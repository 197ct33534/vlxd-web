<?php

namespace App\Services\Push;

class PushConfig
{
    /** Đủ cặp khóa VAPID để gửi Web Push. */
    public static function ready(): bool
    {
        return filled(config('push.vapid.public_key')) && filled(config('push.vapid.private_key'));
    }

    /** Subject VAPID: VAPID_SUBJECT, để trống thì APP_URL. Apple cần mailto: hoặc https://. */
    public static function subject(): string
    {
        $subject = config('push.vapid.subject');

        return filled($subject) ? (string) $subject : (string) config('app.url');
    }

    public static function publicKey(): ?string
    {
        return self::ready() ? (string) config('push.vapid.public_key') : null;
    }

    /**
     * Trên Windows, openssl_pkey_new() cần openssl.cnf. PHP chỉ đọc OPENSSL_CONF lúc khởi động,
     * nên trả về đường dẫn file đi kèm bản PHP để truyền qua tùy chọn 'config'. Linux: null.
     */
    public static function windowsOpenSslConfig(): ?string
    {
        if (PHP_OS_FAMILY !== 'Windows' || getenv('OPENSSL_CONF')) {
            return null;
        }

        $config = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf';

        return is_file($config) ? $config : null;
    }
}
