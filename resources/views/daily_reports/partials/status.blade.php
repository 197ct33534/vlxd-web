@if($status === 'approved')
    <span class="inline-flex items-center gap-1 bg-green-100 text-green-800 text-xs font-medium px-2.5 py-0.5 rounded dark:bg-green-900 dark:text-green-300">
        <span class="material-symbols-outlined text-sm">check_circle</span> {{ __('daily_reports.status.approved') }}
    </span>
@elseif($status === 'rejected')
    <span class="inline-flex items-center gap-1 bg-red-100 text-red-800 text-xs font-medium px-2.5 py-0.5 rounded dark:bg-red-900 dark:text-red-300">
        <span class="material-symbols-outlined text-sm">cancel</span> {{ __('daily_reports.status.rejected') }}
    </span>
@else
    <span class="inline-flex items-center gap-1 bg-yellow-100 text-yellow-800 text-xs font-medium px-2.5 py-0.5 rounded dark:bg-yellow-900 dark:text-yellow-300">
        <span class="material-symbols-outlined text-sm">pending</span> {{ __('daily_reports.status.pending') }}
    </span>
@endif
