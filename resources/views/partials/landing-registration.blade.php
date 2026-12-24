@if($storeInfo?->legal_name || $storeInfo?->tax_code)
    <div class="w-full break-words text-sm leading-relaxed">
        @if($storeInfo->legal_name)
            <div class="font-semibold">{{ $storeInfo->legal_name }}</div>
        @endif
        @if($storeInfo->tax_code)
            <div>Mã số thuế: {{ $storeInfo->tax_code }}</div>
        @endif
    </div>
@endif
