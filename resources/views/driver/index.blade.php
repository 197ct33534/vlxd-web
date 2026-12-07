@extends('layouts.driver')

@section('title', 'Giao hàng')
@section('heading', 'Chuyến giao hôm nay')

@section('bottom_nav')
<nav class="fixed bottom-0 inset-x-0 z-40 bg-white border-t border-gray-200 pb-[env(safe-area-inset-bottom)] lg:hidden">
    <div class="max-w-lg mx-auto flex justify-around text-xs font-semibold py-2">
        <a href="{{ route('driver.index') }}" class="text-primary flex flex-col items-center mf-touch">
            <span class="material-symbols-outlined">local_shipping</span>
            Chuyến giao
        </a>
        <form method="POST" action="{{ route('logout') }}">@csrf
            <button class="flex flex-col items-center text-gray-500 mf-touch">
                <span class="material-symbols-outlined">logout</span>
                Thoát
            </button>
        </form>
    </div>
</nav>
@endsection

@section('content')
<x-push-toggle :subscribe-url="route('push.store')" :owner="auth()->user()" class="mb-3 lg:max-w-md" />

<div class="grid gap-3 pb-8 lg:grid-cols-2 lg:gap-5">
    @forelse($notes as $note)
        <a href="{{ route('driver.show', $note) }}" class="block rounded-2xl border border-gray-200 bg-white p-4 transition-colors hover:border-primary lg:p-6">
            <div class="flex justify-between gap-3">
                <div class="min-w-0 break-words">
                    <p class="font-bold">{{ $note->code }}</p>
                    <p class="text-sm">{{ $note->order?->customer?->name }}</p>
                    <p class="text-xs text-gray-500 mt-1">{{ $note->license_plate }} · {{ $note->order?->delivery_address }}</p>
                </div>
                <span class="h-fit shrink-0 rounded-full px-2 py-1 text-xs font-bold {{ $note->status === 'delivering' ? 'bg-indigo-100 text-indigo-800' : 'bg-blue-100 text-blue-800' }}">
                    {{ $note->statusLabel() }}
                </span>
            </div>
        </a>
    @empty
        <div class="rounded-2xl border border-dashed p-6 text-center text-gray-500 text-sm lg:col-span-2">Không có chuyến giao.</div>
    @endforelse
</div>
@endsection
