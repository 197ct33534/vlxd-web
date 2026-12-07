@props(['subscribeUrl', 'owner' => null, 'variant' => 'card'])
{{-- Nút "Bật thông báo" cho máy hiện tại (Web Push). Ẩn khi chưa cấu hình khóa VAPID.
     data-subscribed: hash các endpoint tài khoản này đang nhận, để JS biết máy này đã bật chưa
     (tránh hiện "đã bật" cho tài khoản khác dùng chung trình duyệt). --}}
@if(\App\Services\Push\PushConfig::ready())
    @php
        $hashes = $owner && method_exists($owner, 'pushSubscriptions')
            ? $owner->pushSubscriptions()->pluck('endpoint_hash')->implode(',')
            : '';
    @endphp
    <div {{ $attributes->class([
        'rounded-2xl border border-gray-200 bg-white p-4' => $variant === 'card',
        'px-4 py-2' => $variant === 'menu',
    ]) }} data-push-root>
        <button type="button"
                data-push-toggle
                data-subscribe-url="{{ $subscribeUrl }}"
                data-vapid-key="{{ \App\Services\Push\PushConfig::publicKey() }}"
                data-subscribed="{{ $hashes }}"
                @class([
                    'mf-touch flex min-h-[44px] w-full items-center justify-center gap-2 rounded-xl bg-primary/10 px-4 text-sm font-bold text-primary disabled:opacity-60' => $variant === 'card',
                    'flex w-full items-center gap-2 py-1 text-left text-sm text-gray-700 hover:text-primary disabled:opacity-60 dark:text-gray-200' => $variant === 'menu',
                ])>
            <span class="material-symbols-outlined text-lg" data-push-icon aria-hidden="true">notifications</span>
            <span data-push-label>Bật thông báo</span>
        </button>
        <p class="mt-2 text-xs text-gray-500" data-push-status role="status" aria-live="polite"></p>
    </div>
    @once
        @vite('resources/js/push.js')
    @endonce
@endif
