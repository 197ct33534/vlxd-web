@extends('layouts.dashboard')

@section('title', 'Tồn kho bãi')

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="mf-admin-title text-3xl font-black">Tồn kho bãi</h1>
        <a href="{{ route('admin.stock-receipts.create') }}" class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-primary px-4 py-3 font-bold text-white">Nhập kho</a>
    </div>
    <form method="GET" class="flex flex-wrap gap-2">
        <select name="category" aria-label="Lọc theo danh mục" class="min-h-[44px] w-full rounded-lg border-gray-300 sm:w-auto" onchange="this.form.submit()">
            <option value="">Mọi danh mục</option>
            @foreach($categories as $cat)
                <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
            @endforeach
        </select>
    </form>
    <div class="space-y-3 md:hidden">
        @forelse($products as $product)
            <article class="rounded-xl border border-border-light bg-container-light p-4 shadow-subtle dark:border-border-dark dark:bg-container-dark">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h2 class="break-words font-bold">{{ $product->name }}</h2>
                        <p class="break-words text-sm text-gray-500 dark:text-gray-400">{{ $product->category }}</p>
                    </div>
                    @if((float) $product->stock_quantity < 0)
                        <span class="rounded-full bg-red-600 px-2 py-0.5 text-xs font-semibold text-white">TỒN ÂM</span>
                    @endif
                </div>
                <dl class="mt-3 grid grid-cols-2 gap-3 border-t border-border-light pt-3 text-sm dark:border-border-dark">
                    <div class="min-w-0">
                        <dt class="text-gray-500 dark:text-gray-400">Tồn kho</dt>
                        <dd class="break-words font-bold">{{ number_format($product->stock_quantity, 3, ',', '.') }} {{ $product->base_unit }}</dd>
                    </div>
                    <div class="min-w-0 text-right">
                        <dt class="text-gray-500 dark:text-gray-400">Giá vốn BQ</dt>
                        <dd class="break-words font-bold">{{ number_format($product->avg_cost, 0, ',', '.') }} ₫</dd>
                    </div>
                </dl>
            </article>
        @empty
            <p class="rounded-xl bg-container-light p-4 text-sm text-gray-500 dark:bg-container-dark dark:text-gray-400">Chưa có hàng trong danh mục. Tạo sản phẩm khi nhập kho hoặc qua chuyến giao.</p>
        @endforelse
    </div>
    <div class="hidden overflow-x-auto rounded-xl bg-white shadow-subtle md:block">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left">
                <tr>
                    <th class="px-4 py-2">Hàng</th>
                    <th class="px-4 py-2">Danh mục</th>
                    <th class="px-4 py-2">ĐVT gốc</th>
                    <th class="px-4 py-2 text-right">Tồn</th>
                    <th class="px-4 py-2 text-right">Giá vốn BQ</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                    <tr class="border-t {{ (float) $product->stock_quantity < 0 ? 'bg-red-50' : '' }}">
                        <td class="px-4 py-2 font-semibold">
                            {{ $product->name }}
                            @if((float) $product->stock_quantity < 0)
                                <span class="ml-2 rounded-full bg-red-600 text-white text-xs px-2 py-0.5">TỒN ÂM</span>
                            @endif
                        </td>
                        <td class="px-4 py-2">{{ $product->category }}</td>
                        <td class="px-4 py-2">{{ $product->base_unit }}</td>
                        <td class="px-4 py-2 text-right font-bold">{{ number_format($product->stock_quantity, 3, ',', '.') }}</td>
                        <td class="px-4 py-2 text-right">{{ number_format($product->avg_cost, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-gray-500">Chưa có hàng trong danh mục. Tạo sản phẩm khi nhập kho hoặc qua chuyến giao.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
