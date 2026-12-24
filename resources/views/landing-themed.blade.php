<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.landing-meta')
    @vite(['resources/css/landing.css', 'resources/css/storefront.css'])
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;600;700;800;900&family=Lora:wght@500;600&display=swap">
</head>
@php
    $name = $storeInfo?->name ?: \App\Models\StoreInfo::DEFAULT_NAME;
    $address = $storeInfo?->address ?: '222 Đường Số 6, Bình Trưng Đông, Thủ Đức, TP. Hồ Chí Minh';
    $phones = $storeInfo?->phone ?: \App\Models\StoreInfo::DEFAULT_PHONE;
    $primary = trim(strtok($phones, '-,;|/') ?: $phones);
    $digits = preg_replace('/\D+/', '', $primary);
    $zalo = $storeInfo?->zalo_oa_url ?: 'https://zalo.me/'.$digits;
    $materials = ['cement.png' => 'Xi măng', 'steel.png' => 'Sắt thép', 'sand.png' => 'Cát xây dựng',
                  'brick.png' => 'Gạch ống', 'stone.png' => 'Đá xây dựng', 'excavator.jpg' => 'Xe cuốc'];
    $cover = ['works' => 'site.jpg', 'studio' => 'brick.png', 'depot' => 'excavator.jpg'][$theme];
@endphp
<body class="storefront {{ $theme }}">
<header>
    <div class="wrap mast">
        <a class="identity" href="#top">
            <img src="{{ asset('brick.svg') }}?v=2" alt="" width="44" height="44" class="store-logo">
            {{ $name }}
        </a>
        <nav>
            <a href="#danh-muc">Vật liệu</a>
            <a href="#bao-gia">Bảng giá</a>
            <a href="#lien-he">Liên hệ</a>
        </nav>
        <a class="action" href="tel:{{ $digits }}">{{ $primary }}</a>
    </div>
</header>
<main id="top">
    <section class="intro">
        <div class="wrap feature">
            <img class="cover" src="{{ asset('images/landing/'.$cover) }}" alt="" fetchpriority="high">
            <div class="pitch">
                @if($theme === 'works')
                    <h1>Vật liệu xây&nbsp;dựng<br><em>giao tận nơi</em></h1>
                    <p>Gọi cho cửa hàng để chốt số lượng, giá vận chuyển và lịch giao tại công trình.</p>
                @elseif($theme === 'studio')
                    <h1>Từ viên gạch <em>đầu tiên.</em></h1>
                    <p>Bạn đang xây nhà hay sửa lại một góc sân? Gửi danh sách vật liệu qua Zalo để cửa hàng cùng bạn tính chi phí.</p>
                @else
                    <h1>Báo giá vật liệu xây&nbsp;dựng</h1>
                    <p>Để lại số điện thoại để cửa hàng gọi lại tư vấn.</p>
                @endif
                @if($theme !== 'depot')
                    <div class="actions">
                        <a class="action" href="tel:{{ $digits }}">Gọi {{ $primary }}</a>
                        <a class="outline" href="{{ $zalo }}">Nhắn Zalo ↗</a>
                    </div>
                @endif
            </div>
            @if($theme === 'depot')
                <div class="callback" id="goi-lai">
                    @include('partials.landing-quote-form', ['variant' => 'card'])
                    <a href="{{ $zalo }}">Gửi danh sách qua Zalo ↗</a>
                </div>
            @endif
        </div>
    </section>
    <section class="wrap products" id="danh-muc">
        <div class="heading">
            <h2>Danh mục vật liệu</h2>
            <a href="#bao-gia">Xem bảng giá ↓</a>
        </div>
        <div class="tiles">
            @foreach($materials as $image => $label)
                <a href="#goi-lai" data-material="{{ $label }}" aria-label="Nhận báo giá {{ $label }}">
                    <img src="{{ asset('images/landing/'.$image) }}" alt="" loading="lazy">
                    <span>{{ $label }} <b aria-hidden="true">→</b></span>
                </a>
            @endforeach
        </div>
    </section>
    <section id="bao-gia">
        <div class="wrap pricing">
            <div>
                <h2>Bảng giá tham khảo</h2>
                @if($latestPrices->isNotEmpty())
                    <table>
                        <thead><tr><th>Vật liệu</th><th>Đơn vị</th><th>Đơn giá</th></tr></thead>
                        <tbody>
                        @foreach($latestPrices->take(6) as $item)
                            <tr><td>{{ $item->name }}</td><td>{{ $item->unit }}</td><td>{{ number_format($item->price, 0, ',', '.') }} đ</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                    <a class="download" href="{{ route('quotation.download') }}">Tải bảng giá Excel ↓</a>
                @else
                    <p>Liên hệ cửa hàng để nhận đơn giá theo số lượng và địa điểm giao.</p>
                    <a class="download" href="tel:{{ $digits }}">Gọi hỏi giá ↗</a>
                @endif
            </div>
            @if($theme !== 'depot')
                <div class="callback" id="goi-lai">
                    <h2>Nhận báo giá</h2>
                    <p>Để lại số điện thoại để cửa hàng gọi lại tư vấn.</p>
                    @include('partials.landing-quote-form', ['variant' => 'card'])
                </div>
            @endif
        </div>
    </section>
</main>
<footer id="lien-he">
    <div class="wrap">
        <strong>{{ $name }}</strong>
        @include('partials.landing-registration')
        <a href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($address) }}">{{ $address }} ↗</a>
        <a href="tel:{{ $digits }}">{{ $phones }}</a>
        <a href="{{ $zalo }}">Nhắn Zalo ↗</a>
        <a href="{{ route('login') }}">Quản trị</a>
    </div>
</footer>
<div class="dock">
    <a href="tel:{{ $digits }}">Gọi ngay</a>
    <a href="{{ $zalo }}">Zalo</a>
    <a href="#goi-lai">Nhận báo giá</a>
</div>
<script>
    const message = document.querySelector('#goi-lai textarea[name="message"]');
    document.querySelectorAll('[data-material]').forEach(link => {
        link.addEventListener('click', () => {
            const material = link.dataset.material;
            const current = message.value.trim();
            if (current.toLocaleLowerCase('vi').includes(material.toLocaleLowerCase('vi'))) return;

            const updated = current ? current + '\n' + material : material;
            if (updated.length <= message.maxLength) message.value = updated;
        });
    });
</script>
</body>
</html>
