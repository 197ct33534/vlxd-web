@props(['customer'])

<div class="flex flex-wrap items-center gap-1.5 md:justify-end">
    <a href="{{ route('customers.projects.index', $customer->id) }}"
       class="inline-flex items-center gap-1 min-h-[44px] rounded-md px-2 md:min-h-0 py-1.5 text-xs font-semibold text-gray-600 hover:bg-blue-50 hover:text-blue-600 dark:text-gray-400 dark:hover:bg-primary/10 dark:hover:text-primary">
        <span class="material-symbols-outlined text-base leading-none">folder_open</span>
        <span>{{ __('customer.view_projects') }}</span>
    </a>
    <button type="button"
        class="inline-flex items-center gap-1 min-h-[44px] rounded-md px-2 md:min-h-0 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800">
        <span class="material-symbols-outlined text-base leading-none">visibility</span>
        <span>{{ __('customer.btn.preview') }}</span>
    </button>
    <button type="button"
        @click="$dispatch('open-edit-customer', { customer: {{ json_encode($customer) }} })"
        class="inline-flex items-center gap-1 min-h-[44px] rounded-md px-2 md:min-h-0 py-1.5 text-xs font-semibold text-gray-600 hover:bg-primary/10 hover:text-primary dark:text-gray-400">
        <span class="material-symbols-outlined text-base leading-none">edit</span>
        <span>{{ __('common.edit') }}</span>
    </button>
    <button type="button"
        @click="$dispatch('open-delete-customer', { url: '{{ route('customers.destroy', $customer->id) }}' })"
        class="inline-flex items-center gap-1 min-h-[44px] rounded-md px-2 md:min-h-0 py-1.5 text-xs font-semibold text-gray-600 hover:bg-red-50 hover:text-red-600 dark:text-gray-400 dark:hover:bg-red-900/20">
        <span class="material-symbols-outlined text-base leading-none">delete</span>
        <span>{{ __('common.delete') }}</span>
    </button>
</div>
