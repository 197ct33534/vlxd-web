<?php

namespace App\Http\Controllers;

use App\Models\StoreInfo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StoreInfoController extends Controller
{
    public function photo(string $file)
    {
        $disk = Storage::disk('local');
        $path = 'storefront/'.$file;
        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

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
            'premium_brands' => 'nullable|string|max:255',
            'photos' => 'sometimes|array:warehouse,fleet,project',
            'photos.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=6000,max_height=6000',
            'remove_photos' => 'sometimes|array:warehouse,fleet,project',
            'remove_photos.*' => 'boolean',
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

        unset($validated['photos'], $validated['remove_photos']);
        $disk = Storage::disk('local');
        $previous = $storeInfo->premium_photos ?? [];
        $photos = $previous;
        try {
            foreach (StoreInfo::PHOTO_SLOTS as $slot => $title) {
                if ($request->hasFile("photos.$slot")) {
                    $path = $request->file("photos.$slot")->store('storefront', 'local');
                    if (!$path) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            "photos.$slot" => 'Không thể lưu ảnh. Vui lòng thử lại.',
                        ]);
                    }
                    $photos[$slot] = basename($path);
                } elseif ($request->boolean("remove_photos.$slot")) {
                    unset($photos[$slot]);
                }
            }
            if ($photos !== $previous) {
                $storeInfo->premium_photos = $photos;
            }
            $storeInfo->fill($validated)->saveOrFail();
        } catch (\Throwable $error) {
            foreach (array_diff($photos, $previous) as $file) {
                $disk->delete('storefront/'.$file);
            }
            throw $error;
        }
        foreach (array_diff($previous, $photos) as $file) {
            $disk->delete('storefront/'.$file);
        }

        return redirect()->route('store-settings.edit')->with('success', __('msg.store_updated'));
    }
}
