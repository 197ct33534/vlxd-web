<template x-if="paymentModalOpen">
    <div x-data="invoicePicker(@js(route('projects.invoices.options', $project)), {{ $initialInvoice }})" class="space-y-1">
        <label for="payment-invoice" class="block text-sm font-medium dark:text-gray-300">Phân bổ</label>
        <input type="search" placeholder="Tìm mã hóa đơn hoặc #ID" aria-label="Tìm hóa đơn"
               @input.debounce.300ms="search($event.target.value)" @keydown.enter.prevent
               class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700">
        <input type="hidden" name="invoice_id" :value="selected">
        <select id="payment-invoice" x-model="selected"
                class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700">
            <option value="">Tự động trừ hóa đơn cũ nhất (FIFO)</option>
            <template x-for="item in choices" :key="item.id">
                <option :value="String(item.id)" :selected="String(item.id) === selected" x-text="label(item)"></option>
            </template>
        </select>
        <p x-show="loading" role="status" class="text-xs">Đang tải hóa đơn…</p>
        <button type="button" x-show="error" @click="load()" class="text-sm text-red-600">Không tải được hóa đơn. Thử lại</button>
        <button type="button" x-show="more && !loading && !error" @click="load()" class="text-sm text-primary">Xem thêm hóa đơn</button>
    </div>
</template>
