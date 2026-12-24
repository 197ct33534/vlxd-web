<?php

namespace App\Http\Controllers;

use App\Models\MaterialPrice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MaterialPriceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $prices = MaterialPrice::orderBy('display_order')->orderBy('name')->paginate(30);
        
        $agent = new \Jenssegers\Agent\Agent();
        if ($agent->isMobile()) {
            return view('material_prices.mobile_index', compact('prices'));
        }
        
        return view('material_prices.index', compact('prices'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('material_prices.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'unit' => 'nullable|string|max:50',
            'price' => 'required|numeric|min:0',
            'display_order' => 'nullable|integer',
        ]);

        MaterialPrice::create($request->all());

        return redirect()->route('material-prices.index')->with('success', __('msg.material_price_created'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(MaterialPrice $materialPrice)
    {
        return view('material_prices.edit', compact('materialPrice'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, MaterialPrice $materialPrice)
    {
        // Các trang đã mở trước khi cập nhật gửi giá trị mặc định "on" của checkbox.
        if ($request->input('is_active') === 'on') {
            $request->merge(['is_active' => true]);
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'unit' => 'nullable|string|max:50',
            'price' => 'required|numeric|min:0',
            'display_order' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $materialPrice->update($data);

        return redirect()->route('material-prices.index')->with('success', __('msg.material_price_updated'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(MaterialPrice $materialPrice)
    {
        $materialPrice->delete();
        return redirect()->route('material-prices.index')->with('success', __('msg.material_price_deleted'));
    }

    /**
     * Remove multiple material prices (bulk delete from index checkboxes).
     */
    public function destroyBulk(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:material_prices,id',
        ]);

        $count = MaterialPrice::whereIn('id', $validated['ids'])->delete();

        return redirect()->route('material-prices.index')->with('success', __('msg.material_prices_bulk_deleted', ['count' => $count]));
    }

    /**
     * One-time sync from invoice items history.
     */
    public function syncFromHistory()
    {
        // Để DB so khớp tên theo collation hiện tại. Không áp ràng buộc duy nhất
        // lên bảng giá cũ vì một tên có thể xuất hiện trên nhiều dòng.
        $existing = MaterialPrice::query()->groupBy('name')->selectRaw('name, MIN(id) AS price_id');
        $latestInvoiceItems = DB::table('invoice_items as i')
            ->whereIn('i.id', DB::table('invoice_items')->selectRaw('MAX(id)')->groupBy('product_name'))
            ->leftJoinSub($existing, 'm', 'm.name', '=', 'i.product_name')
            ->get(['i.product_name', 'i.unit', 'i.price', 'm.price_id']);

        $prices = MaterialPrice::whereKey($latestInvoiceItems->pluck('price_id')->filter())->get()->keyBy('id');
        $new = [];
        $now = now();
        foreach ($latestInvoiceItems as $item) {
            $data = ['unit' => $item->unit, 'price' => $item->price, 'is_active' => true];
            if ($price = $prices->get($item->price_id)) {
                $price->fill($data);
                if ($price->isDirty()) {
                    $price->save();
                }
            } else {
                $new[] = $data + ['name' => $item->product_name, 'created_at' => $now, 'updated_at' => $now];
            }
        }
        foreach (array_chunk($new, 100) as $rows) {
            MaterialPrice::insert($rows);
        }

        return redirect()->route('material-prices.index')->with('success', __('msg.material_price_synced'));
    }
}
