@php
    $home = route('landing');
    $phone = trim(strtok($storeInfo?->phone ?: \App\Models\StoreInfo::DEFAULT_PHONE, '-,;|/'));
    $graph = [
        [
            '@type' => 'HardwareStore', '@id' => $home.'#store',
            'name' => $brand, 'url' => $home, 'telephone' => $phone,
            'image' => asset('images/logo/sau-phung.png'), 'logo' => asset('images/logo/sau-phung.png'),
            'hasMap' => config('site.maps_url'),
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $storeInfo?->address ?: '222 Đường Số 6, Bình Trưng Đông',
                'addressLocality' => $storeInfo?->address ? null : 'Thủ Đức',
                'addressRegion' => $storeInfo?->address ? null : 'TP. Hồ Chí Minh',
                'addressCountry' => 'VN',
            ]),
        ],
        ['@type' => 'WebSite', '@id' => $home.'#website', 'url' => $home, 'name' => $brand,
         'inLanguage' => 'vi-VN', 'publisher' => ['@id' => $home.'#store']],
    ];
    if (isset($page)) {
        $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => $home],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $page['title'], 'item' => $shareUrl],
        ]];
    }
    $schema = ['@context' => 'https://schema.org', '@graph' => $graph];
@endphp
<script type="application/ld+json">@json($schema)</script>
