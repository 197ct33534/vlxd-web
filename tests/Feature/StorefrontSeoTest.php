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
