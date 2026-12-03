<section class="mb-4 space-y-3 rounded-xl border border-border-light bg-container-light p-4 dark:border-border-dark dark:bg-container-dark">
    <h2 class="font-semibold">Nhập từ ảnh hóa đơn</h2>
    <p class="text-sm">Công trình lưu hóa đơn: <strong>{{ $project->name }}</strong> · {{ $project->customer?->name }}</p>
    @if(config('services.invoice_image.api_key'))
        <form method="POST" action="{{ route('projects.invoices.read-image', $project) }}" enctype="multipart/form-data"
              class="flex flex-wrap items-end gap-3" @submit="isLoading = true">
            @csrf
            <div>
                <label for="invoice-image" class="block text-sm">Ảnh JPG, PNG hoặc WebP, tối đa 8 MB</label>
                <input id="invoice-image" name="invoice_image" type="file" accept="image/jpeg,image/png,image/webp" required class="max-w-full text-sm">
            </div>
            <button type="submit" class="min-h-[44px] rounded-lg bg-primary px-4 text-sm font-semibold text-white">Đọc ảnh</button>
        </form>
        <p class="text-sm text-gray-500">Ảnh được gửi đến OpenAI để đọc các dòng hóa đơn.</p>
    @else
        <p class="text-sm text-gray-500">Cửa hàng chưa cấu hình dịch vụ đọc ảnh.</p>
    @endif
    @if($preview)
        <div class="rounded-lg border border-amber-400 p-3 text-sm">
            <p>Đối chiếu khách hàng, công trình, từng dòng và tổng tiền trước khi lưu. Điền lại những ô còn trống.</p>
            @if($preview['customer_name'] || $preview['address'])
                <p>Trên ảnh: {{ implode(' · ', array_filter([$preview['customer_name'], $preview['address']])) }}</p>
            @endif
            @if($preview['printed_total'] !== null)
                <p>Tổng in trên ảnh: <strong>{{ number_format($preview['printed_total'], 0, ',', '.') }} ₫</strong></p>
            @endif
        </div>
    @endif
</section>
