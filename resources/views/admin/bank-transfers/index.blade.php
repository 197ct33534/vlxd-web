@extends('layouts.dashboard')

@section('title', 'Giao dịch chuyển khoản')
@section('page_heading', 'Giao dịch chuyển khoản')

@section('content')
    <div class="flex flex-col gap-4">
        <div>
            <h1 class="text-3xl font-black tracking-tight text-text-light dark:text-text-dark">Giao dịch chuyển khoản</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Tiền vào có nội dung <span class="font-semibold">VLXD CT…</span> được tự ghi phiếu thu và trừ nợ.
                Giao dịch "Chưa gán" cần gán tay vào công trình, hoặc bỏ qua nếu không phải tiền trả nợ.
            </p>
        </div>

        {{-- session('success') do <x-toast /> của layout hiển thị. --}}
        @if(session('error'))
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ session('error') }}</div>
        @endif

        <div class="space-y-3">
            @forelse($transfers as $transfer)
                <article class="rounded-xl border border-border-light bg-container-light p-4 shadow-subtle dark:border-border-dark dark:bg-container-dark">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-lg font-black text-gray-900 dark:text-white">{{ number_format($transfer->amount, 0, ',', '.') }} đ</p>
                            <p class="text-xs text-gray-500">{{ $transfer->transaction_at?->format('d/m/Y H:i') }} · {{ $transfer->bank }} · {{ $transfer->reference_code ?? '—' }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            @if($transfer->isMatched())
                                <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-bold text-green-700">Đã gán · {{ $transfer->match_source === 'manual' ? 'tay' : 'tự động' }}</span>
                                @if($transfer->isOverpaid())
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">Trả dư</span>
                                @endif
                            @elseif($transfer->ignored_at)
                                <span class="rounded-full bg-gray-200 px-2.5 py-0.5 text-xs font-bold text-gray-600">Bỏ qua</span>
                            @else
                                <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-700">Chưa gán</span>
                            @endif
                        </div>
                    </div>

                    <p class="mt-2 break-words text-sm text-gray-700 dark:text-gray-300">{{ $transfer->description }}</p>

                    @if($transfer->isMatched())
                        <p class="mt-2 text-sm">
                            Công trình:
                            <a href="{{ route('projects.invoices.index', $transfer->project_id) }}" class="font-semibold text-primary hover:underline">
                                {{ $transfer->project?->name }}
                            </a>
                            <span class="text-gray-500">({{ $transfer->project?->customer?->name }})</span>
                        </p>
                    @elseif($transfer->ignored_at)
                        <form method="POST" action="{{ route('admin.bank-transfers.restore', $transfer) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="min-h-[44px] rounded-lg border border-border-light px-3 text-sm font-semibold text-gray-700 dark:border-border-dark dark:text-gray-300">Khôi phục</button>
                        </form>
                    @else
                        <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center">
                            <form method="POST" action="{{ route('admin.bank-transfers.assign', $transfer) }}" class="flex flex-1 gap-2" @submit="isLoading = true">
                                @csrf
                                <select name="project_id" required class="min-w-0 flex-1 rounded-lg border-border-light bg-background-light text-sm dark:border-border-dark dark:bg-background-dark">
                                    <option value="">Chọn công trình…</option>
                                    @foreach($projects as $project)
                                        <option value="{{ $project->id }}">{{ $project->customer?->name }} – {{ $project->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="min-h-[44px] shrink-0 rounded-lg bg-primary px-3 text-sm font-bold text-white">Gán</button>
                            </form>
                            <form method="POST" action="{{ route('admin.bank-transfers.ignore', $transfer) }}">
                                @csrf
                                <button type="submit" class="min-h-[44px] w-full rounded-lg border border-border-light px-3 text-sm font-semibold text-gray-600 dark:border-border-dark dark:text-gray-400">Bỏ qua</button>
                            </form>
                        </div>
                    @endif
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-border-light p-8 text-center text-sm text-gray-500 dark:border-border-dark">Chưa nhận được giao dịch chuyển khoản.</p>
            @endforelse
        </div>

        <div>{{ $transfers->links() }}</div>
    </div>
@endsection
