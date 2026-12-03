<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.catalog.index', [
            'products' => Product::orderBy('name')->paginate(20, ['*'], 'products_page')->withQueryString(),
            'suppliers' => Supplier::orderBy('name')->paginate(20, ['*'], 'suppliers_page')->withQueryString(),
            'product' => Product::with('conversions')->find($request->integer('product')) ?? new Product(),
            'supplier' => Supplier::find($request->integer('supplier')) ?? new Supplier(),
        ]);
    }

    public function saveProduct(Request $request, ?Product $product = null)
    {
        $product ??= new Product();
        $product->fill($request->validate([
            'name' => 'required|string|max:255',
            'code' => ['nullable', 'string', 'max:255', Rule::unique('products')->ignore($product->id)],
            'category' => 'required|string|max:50',
            'base_unit' => 'required|string|max:50',
            'retail_price' => 'required|numeric|min:0|max:9999999999999.99',
            'is_active' => 'required|boolean',
        ]))->save();

        return redirect()->route('admin.catalog.index', ['product' => $product->id])->with('success', 'Đã lưu vật tư.');
    }

    public function saveSupplier(Request $request, ?Supplier $supplier = null)
    {
        $supplier ??= new Supplier();
        $supplier->fill($request->validate([
            'name' => 'required|string|max:255',
            'code' => ['nullable', 'string', 'max:255', Rule::unique('suppliers')->ignore($supplier->id)],
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'tax_code' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:2000',
        ]))->save();

        return redirect()->route('admin.catalog.index', ['supplier' => $supplier->id])->with('success', 'Đã lưu nhà cung cấp.');
    }

    public function saveConversion(Request $request, Product $product)
    {
        $data = $request->validate([
            'unit_name' => ['required', 'string', 'max:50', Rule::notIn([$product->base_unit])],
            'conversion_factor' => 'required|numeric|min:0.0001|max:99999999.9999',
        ]);
        $product->conversions()->updateOrCreate(['unit_name' => $data['unit_name']], [
            'conversion_factor' => $data['conversion_factor'],
        ]);

        return redirect()->route('admin.catalog.index', ['product' => $product->id])->with('success', 'Đã lưu quy đổi.');
    }
}
