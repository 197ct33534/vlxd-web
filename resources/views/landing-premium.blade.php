<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.landing-meta')
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800;900&display=swap">
    @vite(['resources/css/landing.css', 'resources/css/premium.css', 'resources/js/premium.js'])
</head>
@php
    $name = $storeInfo->name ?: \App\Models\StoreInfo::DEFAULT_NAME;
    $brand = $name === \App\Models\StoreInfo::DEFAULT_NAME ? 'Sáu Phụng' : $name;
    $address = $storeInfo->address ?: '222 Đường Số 6, Bình Trưng Đông, Thủ Đức, TP. Hồ Chí Minh';
    $phones = $storeInfo->phone ?: \App\Models\StoreInfo::DEFAULT_PHONE;
    $primary = trim(strtok($phones, '-,;|/') ?: $phones);
    $digits = preg_replace('/\D+/', '', $primary);
    $zalo = $storeInfo->zalo_oa_url ?: 'https://zalo.me/'.$digits;
    $photos = ['Cát' => 'sand.webp', 'Đá' => 'stone.webp', 'Đất' => 'excavator.webp',
               'Xi măng' => 'cement.webp', 'Gạch' => 'brick.webp', 'Sắt' => 'steel.webp'];
    $labels = ['Cát' => 'Cát xây dựng', 'Đá' => 'Đá xây dựng', 'Đất' => 'Đất', 'Sắt' => 'Sắt thép'];
    $updated = $priceGroups->collapse()->max('updated_at');
    $brands = collect(explode(',', (string) $storeInfo->premium_brands))->map(fn ($label) => trim($label))->filter()->unique();
@endphp
<body id="top" class="storefront premium">
<header>
    <div class="shell mast">
        <a class="identity" href="#top">
            <img src="{{ asset('images/logo/sau-phung.webp') }}" alt="" width="54" height="54" class="store-logo">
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
        <img class="hero-photo" src="{{ asset('images/landing/delivery.webp') }}" alt="" fetchpriority="high">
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
                        <img src="{{ asset('images/landing/'.($photos[$category] ?? 'site.webp')) }}" alt="" loading="lazy">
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
            <img class="site-photo" src="{{ asset('images/landing/site.webp') }}" alt="Minh họa xe ben giao vật liệu tại công trình" loading="lazy">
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
                <a href="{{ config('site.maps_url') }}"><x-store-icon name="pin"/> {{ $address }} ↗</a>
                <a href="tel:{{ $digits }}"><x-store-icon name="phone"/> {{ $phones }}</a>
                <a href="{{ $zalo }}"><x-store-icon name="chat"/> Nhắn Zalo ↗</a>
                <iframe title="Bản đồ cửa hàng" src="https://maps.google.com/maps?q={{ rawurlencode($address) }}&amp;z=16&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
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
