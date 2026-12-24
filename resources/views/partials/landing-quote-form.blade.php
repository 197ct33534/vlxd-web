@php
    $hero = ($variant ?? 'hero') === 'hero';
    $quoteErrors = $errors->all();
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
                  placeholder="Loại vật liệu, số lượng và địa chỉ giao hàng">{{ old('message') }}</textarea>
    </label>
    <button type="submit" class="w-full rounded-lg bg-primary py-4 text-center font-bold text-white hover:bg-primary/90">
        {{ $hero ? __('landing.quote_submit') : __('landing.quote_submit_mobile') }}
    </button>
</form>
