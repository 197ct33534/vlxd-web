<?php

namespace App\Http\Controllers;

use App\Models\StoreInfo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StoreInfoController extends Controller
{
    public function edit()
    {
        $storeInfo = StoreInfo::getOrCreateDefault();

        $quotes = DB::table('quote_requests')->orderByDesc('id')->simplePaginate(10);

        return view('store_settings.edit', compact('storeInfo', 'quotes'));
    }

    public function update(Request $request)
    {
        $storeInfo = StoreInfo::getOrCreateDefault();

        $validated = $request->validate([
            'landing_theme' => ['sometimes', 'required', 'string', \Illuminate\Validation\Rule::in(array_keys(config('site.themes')))],
            'name' => 'required|string|max:255',
            'legal_name' => 'nullable|string|max:255',
            'tax_code' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:100',
            'bank_account' => 'nullable|string|max:100',
            'bank_name' => 'nullable|string|max:255',
            'bank_bin' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(config('vietqr_banks')))],
            'bank_owner' => 'nullable|string|max:255',
            'note' => 'nullable|string',
            'zalo_oa_id' => 'nullable|string|max:100',
            'zalo_oa_url' => 'nullable|url|max:500',
        ]);

        // Chọn ngân hàng mà chưa gõ tên → lấy tên từ danh sách VietQR.
        if (filled($validated['bank_bin'] ?? null) && blank($validated['bank_name'] ?? null)) {
            $validated['bank_name'] = config('vietqr_banks')[$validated['bank_bin']]['name'];
        }

        $storeInfo->update($validated);

        return redirect()->route('store-settings.edit')->with('success', __('msg.store_updated'));
    }
}
