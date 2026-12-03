@extends('layouts.dashboard')
@section('title', 'Danh mục kho')
@section('page_heading', 'Danh mục kho')

@section('content')
<div class="grid gap-6 xl:grid-cols-2">
    <section class="min-w-0 space-y-4 rounded-xl bg-container-light p-4 dark:bg-container-dark">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-xl font-bold">{{ $product->exists ? 'Sửa vật tư' : 'Thêm vật tư' }}</h1>
            @if($product->exists)
                <a class="text-sm font-semibold text-primary" href="{{ route('admin.catalog.index') }}">Thêm mới</a>
            @endif
        </div>
        <form method="POST" action="{{ route('admin.catalog.products.save', $product->id) }}" class="grid gap-3 sm:grid-cols-2">
            @csrf
            @foreach(['name' => 'Tên vật tư', 'code' => 'Mã hàng', 'category' => 'Danh mục', 'base_unit' => 'Đơn vị gốc', 'retail_price' => 'Giá bán'] as $field => $label)
                <label class="block text-sm font-medium">
                    {{ $label }}
                    <input class="mt-1 block w-full rounded-lg border-gray-300 dark:bg-gray-800" name="{{ $field }}" value="{{ $product->$field ?? ($field === 'retail_price' ? 0 : '') }}" @required($field !== 'code') @if($field === 'retail_price') type="number" min="0" step="0.01" @endif>
                </label>
            @endforeach
            <label class="block text-sm font-medium">Trạng thái
                <select class="mt-1 block w-full rounded-lg border-gray-300 dark:bg-gray-800" name="is_active">
                    <option value="1" @selected($product->is_active ?? true)>Đang dùng</option>
                    <option value="0" @selected(!($product->is_active ?? true))>Ngừng dùng</option>
                </select>
            </label>
            <button class="min-h-[44px] rounded-lg bg-primary px-4 font-semibold text-white sm:justify-self-start">Lưu vật tư</button>
        </form>
        @if($product->exists)
            <div class="space-y-3 border-t border-border-light pt-4 dark:border-border-dark">
                <h2 class="font-bold">Quy đổi sang {{ $product->base_unit }}</h2>
                <ul class="space-y-1 text-sm">
                    @foreach($product->conversions as $conversion)
                        <li>1 {{ $conversion->unit_name }} = {{ $conversion->conversion_factor }} {{ $product->base_unit }}</li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ route('admin.catalog.conversions.save', $product) }}" class="grid gap-2 sm:grid-cols-2">
                    @csrf
                    <label class="text-sm">Đơn vị bán
                        <input class="mt-1 w-full rounded-lg border-gray-300 dark:bg-gray-800" name="unit_name" required>
                    </label>
                    <label class="text-sm">Số đơn vị gốc
                        <input class="mt-1 w-full rounded-lg border-gray-300 dark:bg-gray-800" type="number" name="conversion_factor" min="0.0001" step="0.0001" required>
                    </label>
                    <button class="min-h-[44px] rounded-lg border border-primary px-4 font-semibold text-primary sm:justify-self-start">Lưu quy đổi</button>
                </form>
            </div>
        @endif
        <ul class="divide-y divide-border-light dark:divide-border-dark">
            @forelse($products as $entry)
                <li><a class="block break-words py-3 text-sm hover:text-primary" href="{{ route('admin.catalog.index', ['product' => $entry->id]) }}">{{ $entry->name }} · {{ $entry->base_unit }} @unless($entry->is_active) · Ngừng dùng @endunless</a></li>
            @empty
                <li class="py-3 text-sm text-gray-500">Chưa có vật tư.</li>
            @endforelse
        </ul>
        {{ $products->links() }}
    </section>
    <section class="min-w-0 space-y-4 rounded-xl bg-container-light p-4 dark:bg-container-dark">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-xl font-bold">{{ $supplier->exists ? 'Sửa nhà cung cấp' : 'Thêm nhà cung cấp' }}</h2>
            @if($supplier->exists)
                <a class="text-sm font-semibold text-primary" href="{{ route('admin.catalog.index') }}">Thêm mới</a>
            @endif
        </div>
        <form method="POST" action="{{ route('admin.catalog.suppliers.save', $supplier->id) }}" class="grid gap-3 sm:grid-cols-2">
            @csrf
            @foreach(['name' => 'Tên nhà cung cấp', 'code' => 'Mã', 'phone' => 'Điện thoại', 'address' => 'Địa chỉ', 'tax_code' => 'Mã số thuế', 'note' => 'Ghi chú'] as $field => $label)
                <label class="block text-sm font-medium">
                    {{ $label }}
                    <input class="mt-1 block w-full rounded-lg border-gray-300 dark:bg-gray-800" name="{{ $field }}" value="{{ $supplier->$field }}" @required($field === 'name')>
                </label>
            @endforeach
            <button class="min-h-[44px] rounded-lg bg-primary px-4 font-semibold text-white sm:justify-self-start">Lưu nhà cung cấp</button>
        </form>
        <ul class="divide-y divide-border-light dark:divide-border-dark">
            @forelse($suppliers as $entry)
                <li><a class="block break-words py-3 text-sm hover:text-primary" href="{{ route('admin.catalog.index', ['supplier' => $entry->id]) }}">{{ $entry->name }} @if($entry->phone) · {{ $entry->phone }} @endif</a></li>
            @empty
                <li class="py-3 text-sm text-gray-500">Chưa có nhà cung cấp.</li>
            @endforelse
        </ul>
        {{ $suppliers->links() }}
    </section>
</div>
@endsection
