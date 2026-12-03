@extends('layouts.dashboard')

@section('title', 'Giao dịch chuyển khoản')
@section('page_heading', 'Giao dịch chuyển khoản')

@section('content')
    <p class="mb-4 text-sm">Đối chiếu giao dịch đến với công trình trước khi ghi phiếu thu.</p>
    <div class="overflow-x-auto rounded-xl border border-border-light bg-container-light dark:bg-container-dark">
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b border-border-light">
                    <th class="p-3">Thời gian (VN)</th>
                    <th class="p-3">Ngân hàng</th>
                    <th class="p-3">Số tiền</th>
                    <th class="p-3">Mã giao dịch / thanh toán</th>
                    <th class="p-3">Nội dung</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transfers as $transfer)
                    <tr class="border-b border-border-light">
                        <td class="whitespace-nowrap p-3">{{ $transfer->transaction_at }}</td>
                        <td class="p-3">{{ $transfer->bank }}</td>
                        <td class="whitespace-nowrap p-3 font-semibold">{{ number_format($transfer->amount, 0, ',', '.') }} ₫</td>
                        <td class="p-3">
                            <div>{{ $transfer->reference_code ?? '—' }}</div>
                            @if($transfer->payment_code)
                                <div>{{ $transfer->payment_code }}</div>
                            @endif
                        </td>
                        <td class="min-w-48 break-words p-3">{{ $transfer->description }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center">Chưa nhận được giao dịch chuyển khoản.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $transfers->links() }}</div>
@endsection
