<?php

namespace App\Console\Commands;

use App\Services\Push\PushConfig;
use Illuminate\Console\Command;

class GenerateVapidKeys extends Command
{
    protected $signature = 'push:vapid-keys';

    protected $description = 'In một cặp khóa VAPID mới để dán vào .env (không tự ghi file).';

    public function handle(): int
    {
        // Tự tạo khóa EC P-256 (giống Minishlink\WebPush\VAPID::createVapidKeys) để truyền được
        // tùy chọn 'config' — cần trên Windows, nơi OPENSSL_CONF thường chưa được đặt.
        $options = ['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC];
        if ($config = PushConfig::windowsOpenSslConfig()) {
            $options['config'] = $config;
        }

        $key = openssl_pkey_new($options);
        $details = $key ? openssl_pkey_get_details($key) : false;
        if (! $details || ! isset($details['ec'])) {
            $this->error('Không tạo được khóa EC (kiểm tra extension openssl / OPENSSL_CONF).');

            return self::FAILURE;
        }

        $pad = fn (string $bytes) => str_pad($bytes, 32, "\0", STR_PAD_LEFT);
        $base64url = fn (string $bytes) => rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');

        $this->line('Dán vào .env (giữ bí mật khóa riêng, không commit):');
        $this->line('VAPID_PUBLIC_KEY='.$base64url("\x04".$pad($details['ec']['x']).$pad($details['ec']['y'])));
        $this->line('VAPID_PRIVATE_KEY='.$base64url($pad($details['ec']['d'])));

        return self::SUCCESS;
    }
}
