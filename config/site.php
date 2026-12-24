<?php

return [
    'maps_url' => 'https://maps.app.goo.gl/XBSp6UB2LA2WBao79',

    'map_pin' => ['latitude' => 10.7822433, 'longitude' => 106.7765094],

    'themes' => [
        'classic' => ['Cổ điển', 'Cam và trắng, bố cục riêng cho điện thoại.'],
        'works' => ['Công trường', 'Ảnh toàn màn hình, nút gọi nổi bật trên nền vàng và đen.'],
        'depot' => ['Kho vật liệu', 'Danh mục ảnh và ô nhận báo giá ngay đầu trang, tông xanh dương.'],
        'studio' => ['Kiến trúc', 'Bố cục tạp chí, nền kem, chữ xanh rêu và ảnh khổ lớn.'],
        'premium' => ['Sáu Phụng Premium', 'Xanh navy và vàng, tra giá theo nhóm, tính chi phí và gửi danh sách vật liệu.'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Meta & chia sẻ (Facebook Messenger, Zalo, v.v.)
    |--------------------------------------------------------------------------
    | SITE_OG_IMAGE: URL ảnh tuyệt đối (https://...), khuyến nghị 1200×630px.
    | Để trống SITE_META_DESCRIPTION sẽ dùng ghi chú cửa hàng hoặc chuỗi mặc định.
    */

    'meta_description' => env('SITE_META_DESCRIPTION'),

    'og_image' => env('SITE_OG_IMAGE'),
    'google_verification' => env('GOOGLE_SITE_VERIFICATION'),

    'facebook_app_id' => env('FACEBOOK_APP_ID'),
];
