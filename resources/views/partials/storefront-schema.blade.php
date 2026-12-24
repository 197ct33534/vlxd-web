@php
    $home = route('landing');
    $phone = trim(strtok($storeInfo?->phone ?: \App\Models\StoreInfo::DEFAULT_PHONE, '-,;|/'));
    $defaultLocation = $storeInfo->storefrontAddress() === \App\Models\StoreInfo::DEFAULT_ADDRESS;
    $graph = [
        [
            '@type' => 'HardwareStore', '@id' => $home.'#store',
            'name' => $brand, 'url' => $home, 'telephone' => $phone,
            'image' => asset('images/logo/sau-phung.png'), 'logo' => asset('images/logo/sau-phung.png'),
            'hasMap' => $storeInfo->mapsUrl(),
            ...($defaultLocation ? ['geo' => ['@type' => 'GeoCoordinates'] + config('site.map_pin')] : []),
            'openingHoursSpecification' => [[
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                'opens' => \App\Models\StoreInfo::OPENS,
                'closes' => \App\Models\StoreInfo::CLOSES,
            ]],
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $defaultLocation ? \App\Models\StoreInfo::STREET : $storeInfo->storefrontAddress(),
                'addressLocality' => $defaultLocation ? \App\Models\StoreInfo::WARD : null,
                'addressRegion' => $defaultLocation ? \App\Models\StoreInfo::CITY : null,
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
