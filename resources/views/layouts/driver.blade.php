@extends('layouts.mobile-customer')

@section('driver_desktop', '1')

@section('header_actions')
    <nav aria-label="Điều hướng tài xế" class="ml-3 hidden items-center gap-2 border-l border-gray-200 pl-3 lg:flex">
        <a href="{{ route('driver.index') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-primary hover:bg-blue-50">Chuyến giao</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="rounded-lg px-3 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-100">Thoát</button>
        </form>
    </nav>
@endsection
