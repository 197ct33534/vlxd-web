@php
    $brand = $storeInfo?->name ?? __('landing.meta_brand_fallback');
    $shortBrand = $brand === \App\Models\StoreInfo::DEFAULT_NAME ? 'Sáu Phụng' : $brand;
    $titlePage = isset($page) ? $page['title'].' | '.$shortBrand.' Thủ Đức'
        : 'Vật liệu xây dựng '.$shortBrand.' Thủ Đức | Cát, đá, gạch, xi măng';
    $shareUrl = isset($page) ? route('public.'.$path) : route('landing');
    $desc = $page['intro'] ?? config('site.meta_description');
    if (blank($desc) && ! empty($storeInfo?->note)) {
        $desc = \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', strip_tags($storeInfo->note)), 200);
    }
    if (blank($desc)) {
        $desc = $shortBrand.' cung cấp cát, đá, xi măng, gạch và sắt thép tại Thủ Đức, TP.HCM. Xem bảng giá và hẹn giao tận công trình. Gọi '.($storeInfo?->phone ?: \App\Models\StoreInfo::DEFAULT_PHONE).'.';
    }
    $ogImage = isset($page) ? asset('images/landing/'.$page['image'].'.webp') : (config('site.og_image') ?: asset('images/landing/delivery.webp'));
    $fbAppId = config('site.facebook_app_id');
@endphp
<title>{{ $titlePage }}</title>
@if(config('site.google_verification'))
<meta name="google-site-verification" content="{{ config('site.google_verification') }}">
@endif
@include('partials.storefront-schema')
<link rel="icon" href="{{ asset('favicon.ico') }}?v=3" sizes="16x16 32x32 48x48">
<link rel="icon" href="{{ asset('truck.svg') }}" type="image/svg+xml" sizes="any">
<meta name="description" content="{{ $desc }}"/>
<link rel="canonical" href="{{ $shareUrl }}"/>
<meta property="og:type" content="website"/>
<meta property="og:site_name" content="{{ $brand }}"/>
<meta property="og:title" content="{{ $titlePage }}"/>
<meta property="og:description" content="{{ $desc }}"/>
<meta property="og:url" content="{{ $shareUrl }}"/>
<meta property="og:locale" content="vi_VN"/>
<meta property="og:image" content="{{ $ogImage }}"/>
<meta property="og:image:alt" content="{{ $titlePage }}"/>
@if($fbAppId)
<meta property="fb:app_id" content="{{ $fbAppId }}"/>
@endif
<meta name="twitter:card" content="summary_large_image"/>
<meta name="twitter:title" content="{{ $titlePage }}"/>
<meta name="twitter:description" content="{{ $desc }}"/>
<meta name="twitter:image" content="{{ $ogImage }}"/>
