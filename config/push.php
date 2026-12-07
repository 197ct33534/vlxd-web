<?php

/*
| Web Push (VAPID). Tạo cặp khóa bằng: php artisan push:vapid-keys
| Thiếu khóa → không gửi thông báo và ẩn nút "Bật thông báo".
*/

return [
    'vapid' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        // env() trả '' cho biến có mặt nhưng để trống → dùng ?: để rơi về APP_URL.
        'subject' => env('VAPID_SUBJECT') ?: env('APP_URL', 'http://localhost'),
    ],

    // Giây chờ tối đa khi gửi tới push service (Apache mod_php giữ kết nối tới khi gửi xong).
    'timeout' => 5,
];
