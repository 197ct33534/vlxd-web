@extends('layouts.mobile-customer')

@section('title', 'Trả nợ – '.$project->name)
@section('heading', 'Trả nợ bằng QR')

@section('content')
<div class="space-y-4 pb-8"
     x-data="{
        received: false,
        receivedAmount: 0,
        newDebt: {{ $debt }},
        startedAt: Date.now(),
        copied: '',
        copy(text, key) {
            navigator.clipboard?.writeText(text).then(() => { this.copied = key; setTimeout(() => this.copied = '', 2000); });
        },
        async poll() {
            if (this.received || Date.now() - this.startedAt > 15 * 60 * 1000) return;
            try {
                const res = await fetch(@js(route('portal.payments.status', [$project, 'since' => $since])), { headers: { Accept: 'application/json' } });
                if (res.ok) {
                    const data = await res.json();
                    if (data.received) {
                        this.received = true;
                        this.receivedAmount = data.amount;
                        this.newDebt = data.total_debt;
                        return;
                    }
                }
            } catch (e) {}
            setTimeout(() => this.poll(), 8000);
        },
        format(n) { return new Intl.NumberFormat('vi-VN').format(n); },
     }"
     @if($payload) x-init="setTimeout(() => poll(), 8000)" @endif
>
    <a href="{{ route('portal.home') }}" class="-ml-1 inline-flex min-h-[44px] items-center gap-1 text-sm font-semibold text-gray-500">
        <span class="material-symbols-outlined text-xl">arrow_back</span>
        Về trang chủ
    </a>

    <div class="rounded-2xl border border-gray-200 bg-white p-4">
        <p class="text-xs font-bold uppercase tracking-wide text-primary">Công trình</p>
        <p class="text-lg font-bold">{{ $project->name }}</p>
        <p class="mt-2 text-sm text-gray-500">Còn nợ</p>
        <p class="mf-price text-2xl text-primary" x-text="format(newDebt) + ' đ'">{{ number_format($debt, 0, ',', '.') }} đ</p>
    </div>

    @if($debt <= 0)
        <div class="rounded-2xl bg-green-50 p-4 text-sm font-medium text-green-800">Công trình này không còn nợ. Cảm ơn bạn!</div>
    @elseif(! $payload)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            Cửa hàng chưa bật thanh toán bằng QR. <span class="font-bold">Liên hệ shop</span> để được hướng dẫn chuyển khoản.
        </div>
    @else
        {{-- Đã nhận tiền --}}
        <div x-show="received" x-cloak class="rounded-2xl bg-green-600 p-5 text-center text-white">
            <span class="material-symbols-outlined text-4xl">check_circle</span>
            <p class="mt-1 text-lg font-bold">Đã nhận <span x-text="format(receivedAmount)"></span> đ</p>
            <p class="mt-1 text-sm opacity-90">Nợ còn lại: <span x-text="format(newDebt)"></span> đ</p>
            <a href="{{ route('portal.home') }}" class="mt-4 inline-flex min-h-[44px] items-center justify-center rounded-xl bg-white px-5 font-bold text-green-700">Về trang chủ</a>
        </div>

        <div x-show="!received" class="space-y-4">
            <form method="GET" action="{{ route('portal.payments.show', $project) }}" class="rounded-2xl border border-gray-200 bg-white p-4">
                <label for="amount" class="block text-sm font-semibold">Số tiền muốn trả</label>
                <div class="mt-2 flex gap-2">
                    <input type="number" id="amount" name="amount" inputmode="numeric" value="{{ $amount }}" min="{{ $minAmount }}" max="{{ $debt }}"
                           class="min-w-0 flex-1 rounded-xl border-gray-300 text-base"/>
                    <button type="submit" class="mf-touch shrink-0 rounded-xl bg-gray-900 px-4 text-sm font-bold text-white">Cập nhật mã</button>
                </div>
                @error('amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </form>

            <div class="rounded-2xl border border-gray-200 bg-white p-4 text-center">
                <p class="text-sm font-semibold text-gray-600">Mở app ngân hàng và quét mã</p>
                <canvas data-vietqr-payload="{{ $payload }}" class="mx-auto mt-3 h-[260px] w-[260px]"></canvas>
                <p class="mt-2 text-2xl font-black text-primary">{{ number_format($amount, 0, ',', '.') }} đ</p>
            </div>

            <div class="space-y-3 rounded-2xl border border-gray-200 bg-white p-4 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-gray-500">Ngân hàng</span>
                    <span class="text-right font-semibold">{{ $bank['name'] }}</span>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-gray-500">Số tài khoản</span>
                    <button type="button" @click="copy(@js($store->bankAccountDigits()), 'account')" class="mf-touch inline-flex items-center gap-1 font-semibold">
                        {{ $store->bank_account }}
                        <span class="material-symbols-outlined text-base text-primary" x-text="copied === 'account' ? 'check' : 'content_copy'">content_copy</span>
                    </button>
                </div>
                @if($store->bank_owner)
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-gray-500">Chủ tài khoản</span>
                        <span class="text-right font-semibold">{{ $store->bank_owner }}</span>
                    </div>
                @endif
                <div class="flex items-center justify-between gap-3">
                    <span class="text-gray-500">Nội dung</span>
                    <button type="button" @click="copy(@js($project->paymentCode()), 'code')" class="mf-touch inline-flex items-center gap-1 font-bold text-primary">
                        {{ $project->paymentCode() }}
                        <span class="material-symbols-outlined text-base" x-text="copied === 'code' ? 'check' : 'content_copy'">content_copy</span>
                    </button>
                </div>
                <p class="rounded-xl bg-amber-50 p-3 text-xs text-amber-900">Giữ nguyên nội dung <span class="font-bold">{{ $project->paymentCode() }}</span> để hệ thống tự ghi nhận tiền vào công trình.</p>
            </div>

            <p class="flex items-center justify-center gap-2 text-sm text-gray-500">
                <span class="material-symbols-outlined animate-spin text-base">progress_activity</span>
                Đang chờ tiền về… trang tự cập nhật
            </p>
        </div>
    @endif
</div>
@endsection

@push('scripts')
    @if($payload)
        @vite('resources/js/vietqr.js')
    @endif
@endpush
