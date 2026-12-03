@props(['customers'])

<div class="min-w-0">
    <div class="grid gap-3 sm:grid-cols-2 lg:hidden">
        @forelse($customers as $customer)
            <article class="min-w-0 space-y-3 rounded-2xl border border-border-light bg-container-light p-4 shadow-subtle dark:border-border-dark dark:bg-container-dark">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <a href="{{ route('customers.projects.index', $customer->id) }}" class="min-w-0 break-words font-bold text-text-light hover:text-primary dark:text-text-dark">{{ $customer->name }}</a>
                    <span @class(['rounded-full px-2 py-1 text-xs font-semibold', 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' => $customer->status === 'active', 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200' => $customer->status !== 'active'])>
                        {{ __('customer.status.'.($customer->status === 'active' ? 'active' : 'inactive')) }}
                    </span>
                </div>
                <div class="space-y-1 break-words text-sm text-gray-600 dark:text-gray-400">
                    @if($customer->phone)<p>{{ $customer->phone }}</p>@endif
                    @if($customer->email)<p>{{ $customer->email }}</p>@endif
                    @if($customer->address)<p>{{ $customer->address }}</p>@endif
                </div>
                <dl class="grid grid-cols-2 gap-2 rounded-xl bg-background-light p-3 text-sm dark:bg-background-dark">
                    <div>
                        <dt>{{ __('customer.table.projects') }}</dt>
                        <dd class="font-bold">{{ $customer->projects_count ?? 0 }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt>{{ __('customer.table.debt') }}</dt>
                        <dd @class(['break-words font-bold', 'text-red-700 dark:text-red-400' => $customer->accountBalance() > 0])>{{ number_format(max(0, $customer->accountBalance()), 0, ',', '.') }} đ</dd>
                    </div>
                </dl>
                <x-customer.actions :customer="$customer" />
            </article>
        @empty
            <p class="rounded-xl bg-container-light p-4 text-center text-sm text-gray-500 dark:bg-container-dark sm:col-span-2">{{ __('customer.empty') }}</p>
        @endforelse
    </div>
    <div class="hidden overflow-x-auto rounded-xl bg-container-light shadow-subtle dark:bg-container-dark lg:block">
        <table class="w-full min-w-[680px] table-fixed text-left text-sm text-gray-500 dark:text-gray-400">
            <colgroup>
                <col class="w-[21%]">
                <col class="w-[18%]">
                <col class="w-[19%]">
                <col class="w-[8%]">
                <col class="w-[13%]">
                <col class="w-[10%]">
                <col class="w-[11%]">
            </colgroup>
            <thead class="text-xs text-gray-700 dark:text-gray-300 uppercase bg-background-light dark:bg-background-dark">
                <tr>
                    <th class="px-3 py-3 font-bold" scope="col">{{ __('customer.table.name') }}</th>
                    <th class="px-3 py-3 font-bold" scope="col">Liên hệ</th>
                    <th class="px-3 py-3 font-bold" scope="col">{{ __('customer.table.address') }}</th>
                    <th class="px-2 py-3 text-center font-bold" scope="col">{{ __('customer.table.projects') }}</th>
                    <th class="px-2 py-3 text-right font-bold" scope="col">{{ __('customer.table.debt') }}</th>
                    <th class="px-2 py-3 text-center font-bold" scope="col">{{ __('customer.table.status') }}</th>
                    <th class="px-2 py-3 text-right font-bold" scope="col">{{ __('customer.table.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $customer)
                    <x-customer.row :customer="$customer" />
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-4 text-center text-gray-500">{{ __('customer.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <div class="mt-3 rounded-xl border border-border-light bg-container-light p-4 dark:border-border-dark dark:bg-container-dark">
        <div class="text-sm text-gray-600 dark:text-gray-400 mb-3">
            {{ __('customer.pagination', [
                'from' => $customers->firstItem() ?? 0,
                'to' => $customers->lastItem() ?? 0,
                'total' => $customers->total(),
            ]) }}
        </div>
        {{ $customers->withQueryString()->onEachSide(1)->links('components.pagination-links', ['navigationLabel' => 'Phân trang khách hàng']) }}
    </div>
</div>
