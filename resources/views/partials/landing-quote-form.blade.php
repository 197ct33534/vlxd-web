@php
    $hero = ($variant ?? 'hero') === 'hero';
    $quoteErrors = $errors->all();
    $siteKey = config('services.turnstile.site_key');
@endphp
<form method="POST" action="{{ route('landing.quote-request') }}"
      class="quote-form flex flex-col gap-3 text-left text-slate-900 {{ $hero ? 'rounded-xl bg-white p-4' : '' }}">
    @csrf
    @if(session('quote_request_success'))
        <div role="status" tabindex="-1" autofocus class="rounded-lg bg-emerald-700 p-3 text-sm font-semibold text-white">
            {{ __('landing.quote_success') }}
        </div>
    @endif
    @if($quoteErrors)
        <div role="alert" tabindex="-1" autofocus class="rounded-lg bg-red-700 p-3 text-sm text-white">
            @foreach($quoteErrors as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif
    <label>Họ tên khách hàng
        <input name="customer_name" autocomplete="name" maxlength="120" value="{{ old('customer_name') }}"
               placeholder="Nhập họ tên">
    </label>
    <label>Số điện thoại <span class="text-red-700" aria-hidden="true">*</span>
        <input name="phone" type="tel" inputmode="tel" autocomplete="tel" required maxlength="20"
               value="{{ old('phone') }}" placeholder="{{ __('landing.quote_phone_placeholder') }}">
    </label>
    <label>Yêu cầu
        <textarea name="message" rows="3" maxlength="1000"
                  placeholder="Loại vật liệu, số lượng và địa chỉ giao hàng">{{ old('message', $initialMessage ?? '') }}</textarea>
    </label>
    @if(filled($siteKey))
        <div class="cf-turnstile self-center" data-sitekey="{{ $siteKey }}" data-action="quote_request"
             data-callback="quoteVerified" data-size="compact" data-appearance="interaction-only" data-theme="light"></div>
        <p hidden role="alert" class="text-sm font-semibold text-red-700">
            Vui lòng đợi xác minh rồi gửi lại. Nếu không xác minh được, hãy tải lại trang hoặc liên hệ qua Zalo.
        </p>
        <noscript>Vui lòng bật JavaScript để xác minh hoặc liên hệ cửa hàng qua Zalo.</noscript>
    @endif
    <button type="submit" class="disabled:cursor-wait disabled:opacity-70 w-full rounded-lg bg-primary py-4 text-center font-bold text-white hover:bg-primary/90">
        {{ $hero ? __('landing.quote_submit') : __('landing.quote_submit_mobile') }}
    </button>
</form>
@once
    @if(filled($siteKey))
        <script>
            window.quoteVerified = () => {
                document.querySelector('.quote-form p[role="alert"]').hidden = true;
            };
        </script>
    @endif
    <script>
        document.querySelectorAll('.quote-form').forEach(form => {
            const button = form.querySelector('button[type="submit"]');
            const label = button.textContent;
            const widget = form.querySelector('.cf-turnstile');
            if (widget) {
                // Start verification as the form approaches, or immediately on keyboard focus.
                let observer;
                const loadChallenge = () => {
                    observer?.disconnect();
                    form.removeEventListener('focusin', loadChallenge);
                    if (window.turnstile || document.getElementById('quote-turnstile')) return;
                    const script = document.createElement('script');
                    script.id = 'quote-turnstile';
                    script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
                    document.head.append(script);
                };
                if ('IntersectionObserver' in window) {
                    observer = new IntersectionObserver(entries => {
                        if (entries.some(entry => entry.isIntersecting)) loadChallenge();
                    }, { rootMargin: '600px' });
                    observer.observe(form);
                    form.addEventListener('focusin', loadChallenge);
                } else {
                    loadChallenge();
                }
            }
            form.addEventListener('submit', event => {
                if (button.disabled || event.defaultPrevented) {
                    event.preventDefault();
                    return;
                }
                if (widget && !form.elements.namedItem('cf-turnstile-response')?.value) {
                    event.preventDefault();
                    form.querySelector('p[role="alert"]').hidden = false;
                    return;
                }
                button.disabled = true;
                button.textContent = 'Đang gửi…';
            });
            window.addEventListener('pageshow', event => {
                if (!event.persisted) return;
                button.disabled = false;
                button.textContent = label;
                if (widget) window.turnstile?.reset(widget);
            });
        });
    </script>
@endonce
