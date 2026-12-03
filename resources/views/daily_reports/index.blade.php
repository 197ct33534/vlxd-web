@extends('layouts.dashboard')

@section('title', __('daily_reports.page_title'))

@section('content')
<div class="flex flex-col gap-6">
    <!-- Header -->
    <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-text-light dark:text-text-dark text-3xl font-black tracking-tight">{{ __('daily_reports.title') }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __('daily_reports.subtitle') }}</p>
        </div>
        <a href="{{ route('daily-reports.create') }}" class="flex min-h-[44px] w-full items-center justify-center gap-2 bg-primary hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-colors text-sm font-semibold shadow-lg shadow-blue-500/30 sm:w-auto sm:shrink-0">
            <span class="material-symbols-outlined text-lg">add_task</span>
            {{ __('daily_reports.create') }}
        </a>
    </div>

    <!-- Reports List -->
    <div class="bg-container-light dark:bg-container-dark rounded-xl shadow-subtle overflow-hidden">
        <div class="divide-y divide-gray-100 dark:divide-gray-700 md:hidden">
            @forelse($reports as $report)
                <article class="space-y-3 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <time datetime="{{ $report->report_date->toDateString() }}" class="font-semibold text-gray-900 dark:text-white">
                            {{ $report->report_date->format('d/m/Y') }}
                        </time>
                        @include('daily_reports.partials.status', ['status' => $report->status])
                    </div>
                    <div class="space-y-1 break-words text-sm text-gray-600 dark:text-gray-300">
                        <p>{{ __('daily_reports.table.reporter') }}: {{ $report->user->name }}</p>
                        <p>{{ __('daily_reports.items_count', ['count' => $report->items->count()]) }}</p>
                    </div>
                    <a href="{{ route('daily-reports.show', $report->id) }}" class="inline-flex min-h-[44px] items-center rounded-lg bg-primary/10 px-3 text-sm font-semibold text-primary">
                        {{ __('daily_reports.view_details') }}
                    </a>
                </article>
            @empty
                <p class="p-6 text-center text-sm text-gray-500">{{ __('daily_reports.empty') }}</p>
            @endforelse
        </div>
        <div class="hidden overflow-x-auto mf-table-wrap md:block">
            <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">
                <thead class="text-xs text-gray-700 dark:text-gray-300 uppercase bg-background-light dark:bg-background-dark">
                    <tr>
                        <th class="px-6 py-4 font-bold">{{ __('daily_reports.table.date') }}</th>
                        <th class="px-6 py-4 font-bold">{{ __('daily_reports.table.reporter') }}</th>
                        <th class="px-6 py-4 font-bold">{{ __('daily_reports.table.items') }}</th>
                        <th class="px-6 py-4 font-bold text-center">{{ __('daily_reports.table.status') }}</th>
                        <th class="px-6 py-4 font-bold text-right">{{ __('daily_reports.table.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($reports as $report)
                        <tr class="hover:bg-primary/5 dark:hover:bg-primary/10 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900 dark:text-white">
                                {{ $report->report_date->format('d/m/Y') }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-full bg-primary/10 flex items-center justify-center text-primary text-xs font-bold">
                                        {{ substr($report->user->name, 0, 2) }}
                                    </div>
                                    <span class="font-medium">{{ $report->user->name }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-300 text-xs font-medium px-2.5 py-0.5 rounded border border-gray-200 dark:border-gray-700">
                                    {{ __('daily_reports.items_count', ['count' => $report->items->count()]) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                @include('daily_reports.partials.status', ['status' => $report->status])
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('daily-reports.show', $report->id) }}" class="text-blue-600 hover:text-blue-900 dark:hover:text-blue-400 font-medium hover:underline">{{ __('daily_reports.view_details') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <span class="material-symbols-outlined text-4xl text-gray-300">assignment_late</span>
                                    <p>{{ __('daily_reports.empty') }}</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-gray-100 dark:border-gray-700">
            {{ $reports->links() }}
        </div>
    </div>
</div>
@endsection
