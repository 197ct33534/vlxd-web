<?php

use App\Models\MaterialPrice;
use App\Models\StoreInfo;

it('lists public pages with self canonicals, structured data and crawlable links', function () {
    $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.url('/sitemap.xml'));
    $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());
    $urls = array_map('strval', $xml->xpath('//*[local-name()="loc"]'));
    expect(array_unique($urls))->toHaveCount(11);
    $home = $this->get('/')->assertOk();
    foreach ($urls as $url) {
        $home->assertSee($url);
        $html = $this->get($url)->assertOk()->assertHeaderMissing('X-Robots-Tag')
            ->assertSee('rel="canonical" href="'.$url.'"', false)->getContent();
        preg_match('~<script type="application/ld\\+json">(.*?)</script>~s', $html, $match);
        $graph = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['@graph'];
        expect($graph[0]['@type'])->toBe('HardwareStore');
        expect($graph[0]['address']['streetAddress'])->toBe('222 Đường Nguyễn Văn Giáp');
        expect($graph[0]['address']['addressLocality'])->toBe('Phường Bình Trưng');
        expect($graph[0]['geo'])->toMatchArray(['latitude' => 10.7822433, 'longitude' => 106.7765094]);
        expect($graph[0]['hasMap'])->toBe(config('site.maps_url'));
        expect($graph[0]['openingHoursSpecification'][0])->toMatchArray([
            'opens' => '07:00', 'closes' => '18:00',
            'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
        ]);
        expect($html)->toContain(StoreInfo::DEFAULT_ADDRESS, 'Mở cửa hằng ngày 07:00–18:00')
            ->not->toContain('Đường Số 6', 'Bình Trưng Đông');
        if ($url !== url('/')) {
            expect($graph[2]['itemListElement'][1]['item'])->toBe($url);
        }
    }
    $this->get('/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('/?theme=works')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('/vat-lieu/khong-co')->assertNotFound();
});

it('uses only current prices in the requested group and escapes store details', function () {
    StoreInfo::getOrCreateDefault()->update(['name' => 'Tên </script><script>alert(1)</script>']);
    MaterialPrice::create(['name' => 'Cát xây', 'price' => 530000, 'unit' => 'Xe']);
    MaterialPrice::create(['name' => 'Cát cũ', 'price' => 123, 'unit' => 'Xe', 'is_active' => false]);
    MaterialPrice::create(['name' => 'Gạch cũ', 'price' => 456, 'unit' => 'Viên']);
    $this->get('/vat-lieu/cat-xay-dung')->assertOk()->assertSee('530.000 đ')
        ->assertDontSee('Cát cũ')->assertDontSee('Gạch cũ')->assertDontSee('<script>alert(1)', false);
});

it('embeds the original entrance pin unless the admin specifies a different address', function () {
    foreach (['/', '/lien-he'] as $url) {
        $this->get($url)->assertOk()->assertSee('maps?q=10.7822433%2C106.7765094');
    }
    StoreInfo::getOrCreateDefault()->update(['address' => '123 Đường Mới']);
    $this->get('/lien-he')->assertOk()->assertSee('123 Đường Mới')
        ->assertSee('maps?q='.rawurlencode('123 Đường Mới'))
        ->assertDontSee('10.7822433')->assertDontSee(config('site.maps_url'));
});

it('prioritizes responsive hero assets and defers third-party embeds', function () {
    config(['services.turnstile.site_key' => 'public-widget']);
    $html = $this->get('/')->assertOk()
        ->assertSee('rel="preload" as="image" type="image/avif"', false)
        ->assertSee('data-map-src="', false)
        ->assertSee('data-sitekey="public-widget"', false)
        ->assertDontSee('fonts.googleapis.com')
        ->assertDontSee('<script src="https://challenges.cloudflare.com', false)
        ->getContent();

    preg_match('~imagesrcset="([^"]+)"~', $html, $preload);
    expect($html)->toContain('<source type="image/avif" srcset="'.$preload[1].'"');
    foreach ([960, 1280, 1920] as $width) {
        $file = "images/landing/delivery-{$width}.avif";
        expect($preload[1])->toContain(asset($file)." {$width}w");
        expect(getimagesize(public_path($file))[0])->toBe($width);
    }
});
