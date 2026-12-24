<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    @include('partials.landing-meta')
    @vite(['resources/css/landing.css', 'resources/css/premium.css'])
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;600;700;800;900&display=swap">
</head>
@php
    $name = $storeInfo->name ?: \App\Models\StoreInfo::DEFAULT_NAME;
    $phone = trim(strtok($storeInfo->phone ?: \App\Models\StoreInfo::DEFAULT_PHONE, '-,;|/'));
    $digits = preg_replace('/\D+/', '', $phone);
    $address = $storeInfo->address ?: '222 Đường Số 6, Bình Trưng Đông, Thủ Đức, TP. Hồ Chí Minh';
    $zalo = $storeInfo->zalo_oa_url ?: 'https://zalo.me/'.$digits;
@endphp
<body class="premium guide-page">
<header class="shell mast">
    <a class="identity" href="{{ route('landing') }}">
        <img class="store-logo" src="{{ asset('images/logo/sau-phung.webp') }}" width="54" height="54" alt="">
        <span>{{ $name === \App\Models\StoreInfo::DEFAULT_NAME ? 'Sáu Phụng' : $name }}<small>Vật liệu xây dựng</small></span>
    </a>
    <a class="btn hotline" href="tel:{{ $digits }}"><x-store-icon name="phone"/> {{ $phone }}</a>
</header>
<main>
    <section class="guide-head">
        <div class="shell pair">
            <div>
                <nav aria-label="Đường dẫn"><a href="{{ route('landing') }}">Trang chủ</a> / {{ $page['title'] }}</nav>
                <h1>{{ $page['title'] }}</h1>
                <p>{{ $page['intro'] }}</p>
                <div class="actions">
                    <a class="btn" href="#goi-lai">Nhận báo giá</a>
                    <a class="btn outline-btn" href="{{ $zalo }}">Nhắn Zalo</a>
                </div>
            </div>
            <img class="site-photo" fetchpriority="high" src="{{ asset('images/landing/'.$page['image'].'.webp') }}" alt="{{ isset($page['group']) ? 'Minh họa '.$page['title'] : '' }}">
        </div>
    </section>
    <div class="shell band guide-content">
        <article>
            @if($priceGroups->isNotEmpty())
                <h2>Giá tham khảo tại Thủ Đức</h2>
                <p>Cập nhật {{ $priceGroups->collapse()->max('updated_at')?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y') }}. Chưa gồm phí vận chuyển.</p>
                @include('partials.quotation-table')
                <div class="actions">
                    <a class="inline-link" href="{{ route('quotation.download') }}">Tải bảng giá Excel ↓</a>
                    <a class="inline-link" href="{{ route('landing') }}#bao-gia">Giá trên trang chủ →</a>
                </div>
            @elseif(isset($page['group']) || $path === 'bang-gia-vat-lieu-xay-dung')
                <p>Gọi {{ $phone }} để xác nhận đơn giá hiện tại.</p>
            @endif
            @foreach($page['tips'] as $heading => $copy)
                <h2>{{ $heading }}</h2>
                <p>{{ $copy }}</p>
            @endforeach
            <h2>{{ $name }}</h2>
            <p>{{ $address }}</p>
            <a class="inline-link" href="{{ config('site.maps_url') }}"><x-store-icon name="pin"/> Chỉ đường trên Google Maps ↗</a>
            @if($path === 'lien-he')
                <iframe title="Vị trí cửa hàng" src="https://maps.google.com/maps?q={{ rawurlencode($address) }}&amp;z=16&amp;output=embed" loading="lazy"></iframe>
            @endif
        </article>
        <aside id="goi-lai" class="request">
            <h2>Nhận báo giá</h2>
            <p>Ghi số lượng và địa chỉ giao để cửa hàng gọi lại.</p>
            @include('partials.landing-quote-form', ['variant' => 'card', 'initialMessage' => isset($page['group']) ? $page['title'].' ' : ''])
        </aside>
    </div>
</main>
@include('partials.storefront-links')
<footer><div class="shell"><div>{{ $name }}</div><a href="tel:{{ $digits }}">{{ $phone }}</a></div></footer>
</body>
</html>
