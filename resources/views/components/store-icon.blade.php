@props(['name'])
<svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round">
    @switch($name)
        @case('phone')
            <path d="M7 3H4a2 2 0 0 0-2 2c1 9 8 16 17 17a2 2 0 0 0 2-2v-3l-5-2-2 2a16 16 0 0 1-7-7l2-2z"/>
            @break
        @case('clock')
            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
            @break
        @case('pin')
            <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/>
            @break
        @case('chat')
            <path d="M21 11a9 9 0 0 1-13 8l-6 2 2-6a9 9 0 1 1 17-4Z"/><path d="M8 11h.1m3.9 0h.1m3.9 0h.1"/>
            @break
        @case('arrow')
            <path d="M3 12h17m-7-7 7 7-7 7"/>
            @break
        @case('calc')
            <rect x="4" y="2" width="16" height="20" rx="2"/><path d="M8 7h8M8 12h.1m3.9 0h.1m3.9 0h.1M8 17h.1m3.9 0h.1m3.9 0h.1"/>
            @break
        @case('search')
            <circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/>
            @break
        @case('download')
            <path d="M12 2v13m-5-5 5 5 5-5M3 16v5h18v-5"/>
            @break
        @case('truck')
            <path d="M5 18H2V5h13v13H9m6-10h4l3 5v5h-2m-5 0h1"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>
    @endswitch
</svg>
