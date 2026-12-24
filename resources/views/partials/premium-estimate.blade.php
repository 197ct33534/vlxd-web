<div class="pricing">
    <div class="price-list">
        <label class="search" data-interactive hidden>
            <x-store-icon name="search"/>
            <input type="search" aria-label="Tìm vật liệu" placeholder="Tìm vật liệu hoặc quy cách…" autocomplete="off">
        </label>
        <div class="filters" data-interactive hidden>
            <button type="button" data-filter="" aria-pressed="true">Tất cả</button>
            @foreach($priceGroups as $category => $items)
                <button type="button" data-filter="{{ $category }}" aria-pressed="false">{{ $category }}</button>
            @endforeach
        </div>
        <table aria-label="Bảng giá vật liệu">
            <thead>
                <tr>
                    <th>Vật liệu</th>
                    <th>Đơn giá</th>
                    <th data-interactive hidden>Số lượng</th>
                </tr>
            </thead>
            @foreach($priceGroups as $category => $items)
                <tbody data-group="{{ $category }}">
                    <tr><th scope="rowgroup" colspan="3">{{ $category }}</th></tr>
                    @foreach($items as $item)
                        @php($label = $item->name.' · '.$item->unit)
                        <tr data-price="{{ (int) round($item->price) }}">
                            <td>{{ $item->name }}<small>{{ $item->unit }}</small></td>
                            <td>{{ number_format($item->price, 0, ',', '.') }} đ</td>
                            <td data-interactive hidden>
                                <div class="stepper">
                                    <button type="button" data-change="-1" aria-label="Giảm {{ $label }}">−</button>
                                    <input type="number" min="0" max="999999" step="1" inputmode="numeric" placeholder="0"
                                           aria-label="{{ $label }}" autocomplete="off">
                                    <button type="button" data-change="1" aria-label="Tăng {{ $label }}">+</button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            @endforeach
        </table>
        <p id="empty-result" hidden>Không tìm thấy vật liệu. <button type="button" data-filter="">Xóa bộ lọc</button></p>
    </div>
    <aside class="estimate" id="du-toan" data-interactive hidden>
        <h3><x-store-icon name="calc"/> Dự toán của bạn</h3>
        <p id="guide">Nhập số lượng trong bảng giá để tính chi phí vật liệu.</p>
        <ul id="selected"></ul>
        <div class="subtotal">Tạm tính <output aria-live="polite">0 đ</output></div>
        <p>Chưa bao gồm phí vận chuyển.</p>
        <a class="btn" id="use-list" href="#goi-lai">Nhận báo giá <x-store-icon name="arrow"/></a>
        <button type="button" id="copy-list" hidden>Sao chép để gửi qua Zalo</button>
        <div id="share" hidden>
            <p role="status"></p>
            <textarea readonly aria-label="Danh sách gửi qua Zalo" rows="4" hidden></textarea>
            <a class="inline-link" href="{{ $zalo }}" target="_blank" rel="noopener">Mở Zalo ↗</a>
        </div>
    </aside>
    <noscript><a class="btn" href="#goi-lai">Nhận báo giá</a></noscript>
</div>
