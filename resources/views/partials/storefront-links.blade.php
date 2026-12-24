<nav class="store-links" aria-label="Tra cứu vật liệu và cửa hàng">
    <div>
        @foreach(config('storefront') as $slug => $link)
            <a href="{{ route('public.'.$slug) }}" @if(request()->routeIs('public.'.$slug)) aria-current="page" @endif>
                {{ $slug === 'kinh-nghiem-xay-dung' ? 'Kinh nghiệm xây dựng' : $link['title'] }}
            </a>
        @endforeach
    </div>
</nav>
