<?php

namespace App\Console\Commands;

use App\Services\Push\PushConfig;
use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class GenerateVapidKeys extends Command
{
    protected $signature = 'push:vapid-keys';

    protected $description = 'In một cặp khóa VAPID mới để dán vào .env (không tự ghi file).';

    public function handle(): int
    {
        PushConfig::ensureOpenSslConfig();
        $keys = VAPID::createVapidKeys();

        $this->line('Dán vào .env (giữ bí mật khóa riêng, không commit):');
        $this->line('VAPID_PUBLIC_KEY='.$keys['publicKey']);
        $this->line('VAPID_PRIVATE_KEY='.$keys['privateKey']);

        return self::SUCCESS;
    }
}
