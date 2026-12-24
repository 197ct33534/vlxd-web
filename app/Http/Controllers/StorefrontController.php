<?php

namespace App\Http\Controllers;

use App\Models\StoreInfo;

class StorefrontController extends Controller
{
    public function robots()
    {
        return response("User-agent: *\nAllow: /\nSitemap: ".route('public.sitemap')."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap()
    {
        $urls = [route('landing')];
        foreach (array_keys(config('storefront')) as $path) {
            $urls[] = route('public.'.$path);
        }

        return response()->view('sitemap', compact('urls'))->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function show(string $path)
    {
        $page = config('storefront')[$path];
        $priceGroups = collect();
        if (isset($page['group']) || $path === 'bang-gia-vat-lieu-xay-dung') {
            $priceGroups = QuotationController::getPriceGroups();
            if (isset($page['group'])) {
                $priceGroups = $priceGroups->only($page['group']);
            }
        }

        return view('storefront-page', [
            'page' => $page, 'path' => $path, 'priceGroups' => $priceGroups,
            'storeInfo' => StoreInfo::current(),
        ]);
    }
}
