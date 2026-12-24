<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $store = DB::table('store_info')->first(['id', 'phone', 'zalo_oa_url']);
        if (!$store) {
            return;
        }

        $primary = strtok((string) $store->phone, '-,;|/') ?: '0909486474';
        $current = $store->zalo_oa_url ?: 'https://zalo.me/'.preg_replace('/\D+/', '', $primary);
        if ($current !== 'https://zalo.me/0909486474') {
            return;
        }

        DB::table('store_info')->where('id', $store->id)
            ->where('zalo_oa_url', $store->zalo_oa_url)
            ->update(['zalo_oa_url' => 'https://zalo.me/0967847582', 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Giữ liên hệ hiện tại của cửa hàng khi lùi phiên bản ứng dụng.
    }
};
