@extends('layouts.dashboard')

@section('title', 'Thông tin cửa hàng')

@section('content')
    <div class="flex flex-col gap-6 max-w-3xl">
        @if(session('success'))
            <div class="rounded-lg bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 px-4 py-3 text-sm text-green-800 dark:text-green-200">
                {{ session('success') }}
            </div>
        @endif

        <div>
            <h1 class="text-text-light dark:text-text-dark text-3xl font-black tracking-tight">Thông tin cửa hàng</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Dùng cho trang chủ, file Excel báo giá và có thể tái sử dụng khi in phiếu / PDF sau này.
            </p>
        </div>

        <form method="POST" enctype="multipart/form-data" action="{{ route('store-settings.update') }}" class="space-y-5 bg-container-light dark:bg-container-dark rounded-xl shadow-subtle border border-border-light dark:border-border-dark p-6">
            @csrf
            @method('PUT')

            <div class="space-y-3">
                <label class="block font-medium">Tên công ty trên giấy phép kinh doanh
                    <input name="legal_name" maxlength="255" value="{{ old('legal_name', $storeInfo->legal_name) }}"
                           class="mt-1 block w-full rounded-lg border-gray-300 dark:bg-gray-800">
                </label>
                <label class="block font-medium">Mã số thuế
                    <input name="tax_code" maxlength="50" value="{{ old('tax_code', $storeInfo->tax_code) }}"
                           class="mt-1 block w-full rounded-lg border-gray-300 dark:bg-gray-800">
                </label>
                <p class="text-sm text-gray-500">Hai thông tin này sẽ hiển thị ở chân trang chủ khi được điền.</p>
            </div>

            <fieldset class="space-y-3">
                <legend class="font-bold">Giao diện trang chủ</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach(config('site.themes') as $key => [$title, $description])
                        <div class="rounded-lg border border-border-light dark:border-border-dark p-4">
                            <label class="flex items-start gap-3 cursor-pointer">
                                <input type="radio" name="landing_theme" value="{{ $key }}" class="mt-1 text-primary"
                                       @checked(old('landing_theme', $storeInfo->landing_theme ?? $storeInfo::DEFAULT_THEME) === $key)>
                                <span>
                                    <strong>{{ $title }}</strong>
                                    <span class="block mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $description }}</span>
                                </span>
                            </label>
                            <a class="inline-block mt-2 ml-7 text-sm font-semibold underline" target="_blank" rel="noopener"
                               href="{{ route('landing', ['theme' => $key]) }}">Xem trước {{ $title }} ↗</a>
                        </div>
                    @endforeach
                </div>
                @error('landing_theme') <p class="text-red-600">{{ $message }}</p> @enderror
            </fieldset>

            <details class="rounded-lg border p-4" @if($errors->hasAny(['photos*', 'premium_brands'])) open @endif>
                <summary class="cursor-pointer font-semibold">Ảnh và thương hiệu của Sáu Phụng Premium</summary>
                <p class="my-3 text-sm">Chỉ đăng ảnh được phép công khai. Dùng ảnh ngang JPG, PNG hoặc WebP, tối đa 2 MB mỗi ảnh. Mục để trống sẽ được ẩn.</p>
                @foreach($storeInfo::PHOTO_SLOTS as $slot => $title)
                    <div class="mb-4">
                        <label class="block font-medium">{{ $title }}
                            <input class="block w-full mt-1 text-sm" type="file" name="photos[{{ $slot }}]" accept="image/jpeg,image/png,image/webp">
                        </label>
                        @if(isset($storeInfo->premium_photos[$slot]))
                            <img class="my-2 w-36 rounded" src="{{ route('storefront.photo', $storeInfo->premium_photos[$slot]) }}" alt="{{ $title }}">
                            <label><input type="checkbox" name="remove_photos[{{ $slot }}]" value="1"> Xóa ảnh hiện tại</label>
                        @endif
                        @error('photos.'.$slot) <p class="text-red-600">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <label class="block font-medium">Thương hiệu phân phối (cách nhau bằng dấu phẩy)
                    <input class="mt-1 block w-full rounded-lg border-gray-300 dark:bg-gray-800" name="premium_brands" maxlength="255"
                           value="{{ old('premium_brands', $storeInfo->premium_brands) }}" placeholder="Ví dụ: Hà Tiên, Sao Mai">
                </label>
                @error('premium_brands') <p class="text-red-600">{{ $message }}</p> @enderror
            </details>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300" for="name">Tên hiển thị <span class="text-red-500">*</span></label>
                <input type="text" name="name" id="name" value="{{ old('name', $storeInfo->name) }}" required
                       class="mt-1 block w-full rounded-lg border-border-light dark:border-border-dark bg-background-light dark:bg-background-dark focus:ring-primary focus:border-primary text-text-light dark:text-text-dark"/>
                @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300" for="address">Địa chỉ</label>
                <textarea name="address" id="address" rows="2"
                          class="mt-1 block w-full rounded-lg border-border-light dark:border-border-dark bg-background-light dark:bg-background-dark focus:ring-primary focus:border-primary text-text-light dark:text-text-dark">{{ old('address', $storeInfo->address) }}</textarea>
                @error('address') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300" for="phone">Điện thoại / Hotline</label>
                <input type="text" name="phone" id="phone" value="{{ old('phone', $storeInfo->phone) }}"
                       class="mt-1 block w-full rounded-lg border-border-light dark:border-border-dark bg-background-light dark:bg-background-dark focus:ring-primary focus:border-primary text-text-light dark:text-text-dark"/>
                @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300" for="zalo_oa_id">Zalo OA ID</label>
                    <input type="text" name="zalo_oa_id" id="zalo_oa_id" value="{{ old('zalo_oa_id', $storeInfo->zalo_oa_id) }}"
                           class="mt-1 block w-full rounded-lg border-border-light dark:border-border-dark bg-background-light dark:bg-background-dark focus:ring-primary focus:border-primary text-text-light dark:text-text-dark"/>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300" for="zalo_oa_url">Link Zalo OA / zalo.me</label>
                    <input type="url" name="zalo_oa_url" id="zalo_oa_url" value="{{ old('zalo_oa_url', $storeInfo->zalo_oa_url) }}" placeholder="https://zalo.me/..."
                           class="mt-1 block w-full rounded-lg border-border-light dark:border-border-dark bg-background-light dark:bg-background-dark focus:ring-primary focus:border-primary text-text-light dark:text-text-dark"/>
                    @error('zalo_oa_url') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300" for="bank_bin">Ngân hàng nhận chuyển khoản (để tạo mã QR)</label>
                <select name="bank_bin" id="bank_bin"
                        class="mt-1 block w-full rounded-lg border-border-light dark:border-border-dark bg-background-light dark:bg-background-dark focus:ring-primary focus:border-primary text-text-light dark:text-text-dark">
                    <option value="">— Chưa chọn (không hiện QR trên portal) —</option>
                    @foreach(config('vietqr_banks') as $bin => $bank)
                        {{-- PHP đổi khóa '970436' thành số nguyên → so sánh dạng chuỗi. --}}
                        <option value="{{ $bin }}" @selected((string) old('bank_bin', $storeInfo->bank_bin) === (string) $bin)>{{ $bank['name'] }} ({{ $bank['short'] }})</option>
                    @endforeach
                </select>
                @error('bank_bin') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                <p class="mt-1 text-xs text-gray-500">Khách trả nợ bằng QR sẽ chuyển vào ngân hàng + số tài khoản dưới đây.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300" for="bank_name">Tên ngân hàng hiển thị</label>
                    <input type="text" name="bank_name" id="bank_name" value="{{ old('bank_name', $storeInfo->bank_name) }}"
                           class="mt-1 block w-full rounded-lg border-border-light dark:border-border-dark bg-background-light dark:bg-background-dark focus:ring-primary focus:border-primary text-text-light dark:text-text-dark"/>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300" for="bank_account">Số tài khoản</label>
                    <input type="text" name="bank_account" id="bank_account" value="{{ old('bank_account', $storeInfo->bank_account) }}"
                           class="mt-1 block w-full rounded-lg border-border-light dark:border-border-dark bg-background-light dark:bg-background-dark focus:ring-primary focus:border-primary text-text-light dark:text-text-dark"/>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300" for="bank_owner">Chủ tài khoản</label>
                <input type="text" name="bank_owner" id="bank_owner" value="{{ old('bank_owner', $storeInfo->bank_owner) }}"
                       class="mt-1 block w-full rounded-lg border-border-light dark:border-border-dark bg-background-light dark:bg-background-dark focus:ring-primary focus:border-primary text-text-light dark:text-text-dark"/>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300" for="note">Ghi chú (in / PDF)</label>
                <textarea name="note" id="note" rows="3" placeholder="Ví dụ: MST, dòng chú thích dưới báo giá..."
                          class="mt-1 block w-full rounded-lg border-border-light dark:border-border-dark bg-background-light dark:bg-background-dark focus:ring-primary focus:border-primary text-text-light dark:text-text-dark">{{ old('note', $storeInfo->note) }}</textarea>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <button type="submit" class="rounded-lg h-10 px-4 bg-primary text-white text-sm font-bold shadow-subtle hover:bg-primary/90 transition-colors">
                    Lưu
                </button>
            </div>
        </form>
        <section id="yeu-cau-bao-gia" class="rounded-xl bg-container-light dark:bg-container-dark p-6">
            <h2 class="text-xl font-bold">Yêu cầu báo giá từ website</h2>
            @forelse($quotes as $quote)
                <article class="border-b py-4 break-words">
                    <time class="block text-sm text-gray-500">{{ \Illuminate\Support\Carbon::parse($quote->created_at)->format('d/m/Y H:i') }}</time>
                    <strong>{{ $quote->customer_name }}</strong>
                    <a class="underline" href="tel:{{ preg_replace('/\D/', '', $quote->phone) }}">{{ $quote->phone }}</a>
                    <p class="whitespace-pre-line">{{ $quote->message }}</p>
                </article>
            @empty
                <p class="mt-3">Chưa có yêu cầu báo giá.</p>
            @endforelse
            {{ $quotes->fragment('yeu-cau-bao-gia')->links() }}
        </section>
    </div>
@endsection
