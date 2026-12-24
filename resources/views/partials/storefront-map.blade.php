<iframe title="Bản đồ cửa hàng" data-map-src="{{ $storeInfo->mapEmbedUrl() }}" loading="lazy"
        referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
<script>
    (() => {
        const map = document.currentScript.previousElementSibling;
        const load = () => { map.src = map.dataset.mapSrc; };
        if (!('IntersectionObserver' in window)) return load();

        const observer = new IntersectionObserver(([entry]) => {
            if (!entry.isIntersecting) return;
            observer.disconnect();
            load();
        }, { rootMargin: '400px' });
        observer.observe(map);
    })();
</script>
<noscript><a href="{{ $storeInfo->mapsUrl() }}">Xem bản đồ trên Google Maps ↗</a></noscript>
