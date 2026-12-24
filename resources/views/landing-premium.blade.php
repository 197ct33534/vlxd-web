<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.landing-meta')
    @php
        $heroSources = collect([960, 1280, 1920])
            ->map(fn ($width) => asset("images/landing/delivery-{$width}.avif")." {$width}w")->join(', ');
        // The wide image covers a 64vw-high frame on mobile (2061 / 763 × 64).
        $heroSizes = '(max-width: 760px) 173vw, 100vw';
    @endphp
    <link rel="preload" as="image" type="image/avif" imagesrcset="{{ $heroSources }}" imagesizes="{{ $heroSizes }}" fetchpriority="high">
    @vite(['resources/css/landing.css', 'resources/css/premium.css', 'resources/js/premium.js'])
</head>
@php
    $name = $storeInfo->name ?: \App\Models\StoreInfo::DEFAULT_NAME;
    $brand = $name === \App\Models\StoreInfo::DEFAULT_NAME ? 'Sáu Phụng' : $name;
    $phones = $storeInfo->phone ?: \App\Models\StoreInfo::DEFAULT_PHONE;
    $primary = trim(strtok($phones, '-,;|/') ?: $phones);
    $digits = preg_replace('/\D+/', '', $primary);
    $zalo = $storeInfo->zalo_oa_url ?: 'https://zalo.me/'.$digits;
    $photos = ['Cát' => 'sand-384.webp', 'Đá' => 'stone-384.webp', 'Đất' => 'excavator-384.webp',
               'Xi măng' => 'cement-384.webp', 'Gạch' => 'brick-384.webp', 'Sắt' => 'steel-384.webp'];
    $labels = ['Cát' => 'Cát xây dựng', 'Đá' => 'Đá xây dựng', 'Đất' => 'Đất', 'Sắt' => 'Sắt thép'];
    $updated = $priceGroups->collapse()->max('updated_at');
    $brands = collect(explode(',', (string) $storeInfo->premium_brands))->map(fn ($label) => trim($label))->filter()->unique();
@endphp
<body id="top" class="storefront premium">
<header>
    <div class="shell mast">
        <a class="identity" href="#top">
            <img src="{{ asset('images/logo/sau-phung-144.webp') }}" alt="" width="54" height="54" class="store-logo">
            <span>{{ $brand }}<small>Vật liệu xây dựng</small></span>
        </a>
        <nav aria-label="Trang chủ">
            <a href="#danh-muc">Vật liệu</a>
            <a href="#bao-gia">Bảng giá</a>
            <a href="#giao-hang">Giao hàng</a>
            <a href="#lien-he">Liên hệ</a>
        </nav>
        <a class="btn hotline" href="tel:{{ $digits }}"><x-store-icon name="phone"/> {{ $primary }}</a>
    </div>
</header>
<main>
    <section class="hero">
        <picture>
            <source type="image/avif" srcset="{{ $heroSources }}" sizes="{{ $heroSizes }}">
            <img class="hero-photo" src="{{ asset('images/landing/delivery.webp') }}" width="2061" height="763" alt="" fetchpriority="high">
        </picture>
        <div class="shell">
            <div class="pitch">
                <p class="eyebrow">Giao tận công trình</p>
                <h1>Vật liệu xây dựng <strong>{{ $brand }}</strong></h1>
                <p>Chọn vật liệu, tính chi phí và hẹn lịch giao phù hợp với tiến độ công trình của bạn.</p>
                <div class="actions">
                    <a class="btn" href="#bao-gia"><x-store-icon name="calc"/> Tính chi phí</a>
                    <a class="btn outline-btn" href="{{ $zalo }}"><x-store-icon name="chat"/> Nhắn Zalo</a>
                </div>
            </div>
        </div>
    </section>
    @if($priceGroups->isNotEmpty())
        <section id="danh-muc" class="shell band">
            <div class="section-head">
                <h2>Danh mục vật liệu</h2>
                <a class="inline-link" href="#bao-gia" data-filter="">Xem bảng giá <x-store-icon name="arrow"/></a>
            </div>
            <div class="materials">
                @foreach($priceGroups as $category => $items)
                    @php($lowest = $items->sortBy('price')->first())
                    <a class="tile" href="#bao-gia" data-filter="{{ $category }}">
                        <img src="{{ asset('images/landing/'.($photos[$category] ?? 'site-720.webp')) }}" alt="" loading="lazy" decoding="async" fetchpriority="low">
                        <span class="tile-arrow"><x-store-icon name="arrow"/></span>
                        <span class="caption">
                            <b>{{ $labels[$category] ?? $category }}</b>
                            <small>Từ {{ number_format($lowest->price, 0, ',', '.') }} đ / {{ $lowest->unit }}</small>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @else
        <div id="danh-muc"></div>
    @endif
    <section id="bao-gia" class="band">
        <div class="shell">
            <div class="section-head">
                <div>
                    <h2>Bảng giá tham khảo</h2>
                    @if($updated)
                        <p>Cập nhật {{ $updated->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y') }}</p>
                    @endif
                </div>
                @if($priceGroups->isNotEmpty())
                    <a class="inline-link" href="{{ route('quotation.download') }}"><x-store-icon name="download"/> Tải Excel</a>
                @endif
            </div>
            @if($priceGroups->isEmpty())
                <p>Liên hệ cửa hàng để nhận đơn giá theo số lượng và địa điểm giao.</p>
                <a class="btn" href="#goi-lai">Nhận báo giá</a>
            @else
                @include('partials.premium-estimate')
            @endif
        </div>
    </section>
    <section id="giao-hang" class="shell band">
        <div class="pair">
            <img class="site-photo" width="720" height="480" src="{{ asset('images/landing/site-720.webp') }}"
                 srcset="{{ asset('images/landing/site-720.webp') }} 720w, {{ asset('images/landing/site-1200.webp') }} 1200w"
                 sizes="(max-width: 760px) 87vw, (max-width: 1440px) 42vw, 600px" fetchpriority="low" alt="Minh họa xe ben giao vật liệu tại công trình" loading="lazy">
            <div>
                <p class="eyebrow">Vận chuyển vật liệu</p>
                <h2>Giao hàng đến công trình</h2>
                <p>Gửi địa chỉ, độ rộng đường vào và thời gian cần hàng. Cửa hàng sẽ tư vấn loại xe, xác nhận cước vận chuyển và lịch giao trước khi bạn đặt.</p>
                <a class="inline-link" href="tel:{{ $digits }}"><x-store-icon name="truck"/> Hỏi lịch giao hàng <x-store-icon name="arrow"/></a>
            </div>
        </div>
        @if($storeInfo->premium_photos)
            <div class="gallery">
                @foreach($storeInfo::PHOTO_SLOTS as $slot => $title)
                    @if(isset($storeInfo->premium_photos[$slot]))
                        <figure>
                            <img src="{{ route('storefront.photo', $storeInfo->premium_photos[$slot]) }}" loading="lazy" alt="">
                            <figcaption>{{ $title }}</figcaption>
                        </figure>
                    @endif
                @endforeach
            </div>
        @endif
        @if($brands->isNotEmpty())
            <div class="brands">
                <h3>Thương hiệu phân phối</h3>
                @foreach($brands as $label)
                    <span>{{ $label }}</span>
                @endforeach
            </div>
        @endif
    </section>
    <section class="contact band" id="lien-he">
        <div class="shell pair">
            <div class="location">
                <p class="eyebrow">Liên hệ cửa hàng</p>
                <h2>{{ $brand }}</h2>
                <a href="{{ $storeInfo->mapsUrl() }}"><x-store-icon name="pin"/> {{ $storeInfo->storefrontAddress() }} ↗</a>
                <p class="hours"><x-store-icon name="clock"/> {{ \App\Models\StoreInfo::HOURS }}</p>
                <a href="tel:{{ $digits }}"><x-store-icon name="phone"/> {{ $phones }}</a>
                <a href="{{ $zalo }}"><x-store-icon name="chat"/> Nhắn Zalo ↗</a>
                @include('partials.storefront-map')
            </div>
            <div class="request" id="goi-lai">
                <h2>Nhận báo giá</h2>
                <p>Để lại số điện thoại để cửa hàng gọi lại xác nhận.</p>
                @include('partials.landing-quote-form', ['variant' => 'card'])
            </div>
        </div>
    </section>
</main>
@include('partials.storefront-links')
<footer>
    <div class="shell">
        <div>
            @if(!$storeInfo->legal_name)
                <strong>{{ $name }}</strong>
            @endif
            @include('partials.landing-registration')
        </div>
        <a href="{{ route('login') }}">Quản trị</a>
    </div>
</footer>
<nav class="dock" aria-label="Liên hệ nhanh">
    <a href="tel:{{ $digits }}"><x-store-icon name="phone"/> Gọi ngay</a>
    <a href="{{ $zalo }}"><x-store-icon name="chat"/> Zalo</a>
    <a href="#bao-gia" id="mobile-total"><x-store-icon name="calc"/> <span>{{ $priceGroups->isEmpty() ? 'Báo giá' : 'Tính chi phí' }}</span></a>
</nav>
</body>
</html>
