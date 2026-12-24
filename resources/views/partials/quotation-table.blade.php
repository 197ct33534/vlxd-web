@if($priceGroups->isEmpty())
    <p class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-300">{{ __('landing.pricing_empty') }}</p>
@else
    <div class="quotation">
        @if($priceGroups->count() > 1)
            <div class="quotation-links" role="navigation" aria-label="Xem giá theo loại vật liệu">
                @foreach($priceGroups as $category => $items)
                    <a href="#gia-{{ Str::slug($category) }}">{{ $category }}</a>
                @endforeach
            </div>
        @endif
        <table aria-label="Bảng giá vật liệu">
            <thead>
                <tr>
                    <th scope="col">{{ __('landing.pricing_col_material') }}</th>
                    <th scope="col">{{ __('landing.pricing_col_unit') }}</th>
                    <th scope="col">{{ __('landing.pricing_col_price') }}</th>
                </tr>
            </thead>
            @foreach($priceGroups as $category => $items)
                <tbody id="gia-{{ Str::slug($category) }}">
                    <tr>
                        <th scope="rowgroup" colspan="3">{{ $category }}</th>
                    </tr>
                    @foreach($items as $item)
                        <tr>
                            <td>{{ $item->name }}</td>
                            <td>{{ $item->unit }}</td>
                            <td>{{ number_format($item->price, 0, ',', '.') }} đ</td>
                        </tr>
                    @endforeach
                </tbody>
            @endforeach
        </table>
    </div>
@endif
