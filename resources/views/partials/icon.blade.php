{{--
    Satu set ikon SVG (stroke currentColor). Pakai: @include('partials.icon', ['name' => 'home'])
--}}
@php($cls = $class ?? 'ico')
<svg class="{{ $cls }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('book')
            <path d="M12 7c-1.8-1.4-4-2-6.5-2H4v13h1.5c2.5 0 4.7.6 6.5 2 1.8-1.4 4-2 6.5-2H20V5h-1.5C16 5 13.8 5.6 12 7Z"/>
            <path d="M12 7v13"/>
            @break
        @case('home')
            <path d="M3.5 10.5 12 3.5l8.5 7"/>
            <path d="M5.5 9.6V20h13V9.6"/>
            <path d="M10 20v-5h4v5"/>
            @break
        @case('grid')
            <rect x="4" y="4" width="6.5" height="6.5" rx="1.6"/>
            <rect x="13.5" y="4" width="6.5" height="6.5" rx="1.6"/>
            <rect x="4" y="13.5" width="6.5" height="6.5" rx="1.6"/>
            <rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.6"/>
            @break
        @case('library')
            <path d="M4.5 4.5h3.5V20H4.5z"/>
            <path d="M10 4.5h3.5V20H10z"/>
            <path d="m16 5.2 3.2.9-3.5 13.6-3.2-.9z"/>
            @break
        @case('download')
            <path d="M12 4v9.5"/>
            <path d="m8.5 10.5 3.5 3.5 3.5-3.5"/>
            <path d="M4.5 19.5h15"/>
            @break
        @case('headphones')
            <path d="M4.5 14.5v-2a7.5 7.5 0 0 1 15 0v2"/>
            <path d="M4.5 14.5h2.6v5.2H5.6a1.1 1.1 0 0 1-1.1-1.1z"/>
            <path d="M19.5 14.5h-2.6v5.2h1.5a1.1 1.1 0 0 0 1.1-1.1z"/>
            @break
        @case('heart')
            <path d="M12 19.6s-7-4-7-8.6a3.9 3.9 0 0 1 7-2.2 3.9 3.9 0 0 1 7 2.2c0 4.6-7 8.6-7 8.6Z"/>
            @break
        @case('star')
            <path d="m12 4 2.4 4.9 5.4.8-3.9 3.8.9 5.4-4.8-2.5-4.8 2.5.9-5.4L4.2 9.7l5.4-.8z" fill="currentColor" stroke="none"/>
            @break
        @case('users')
            <circle cx="9" cy="9" r="3.2"/>
            <path d="M3.5 19c0-2.8 2.5-4.6 5.5-4.6s5.5 1.8 5.5 4.6"/>
            <path d="M16 6.2a3 3 0 0 1 0 5.8"/>
            <path d="M17.5 14.8c1.9.5 3 1.9 3 4.2"/>
            @break
        @case('settings')
            <circle cx="12" cy="12" r="2.8"/>
            <path d="M12 3.5v2M12 18.5v2M4.7 7.8l1.7 1M17.6 15.2l1.7 1M4.7 16.2l1.7-1M17.6 8.8l1.7-1"/>
            @break
        @case('support')
            <path d="M4.5 5.5h15v10h-9l-4 3.5v-3.5H4.5z"/>
            <path d="M8.5 10.5h7"/>
            @break
        @case('logout')
            <path d="M10 5H6a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h4"/>
            <path d="m15 8 4 4-4 4"/>
            <path d="M19 12H9"/>
            @break
        @case('search')
            <circle cx="11" cy="11" r="6.2"/>
            <path d="m15.6 15.6 3.9 3.9"/>
            @break
        @case('bell')
            <path d="M18 9a6 6 0 1 0-12 0c0 5-2 6-2 6h16s-2-1-2-6"/>
            <path d="M10.3 19a2 2 0 0 0 3.4 0"/>
            @break
        @case('chevron-down')
            <path d="m6.5 9.5 5.5 5 5.5-5"/>
            @break
        @case('chevron-right')
            <path d="m9.5 6.5 5 5.5-5 5.5"/>
            @break
        @case('filter')
            <path d="M4.5 7h15M7 12h10M10 17h4"/>
            @break
        @case('book-open')
            <path d="M12 7c-1.6-1.2-3.6-1.8-5.8-1.8H4.5v11.6h1.7c2.2 0 4.2.6 5.8 1.8 1.6-1.2 3.6-1.8 5.8-1.8h1.7V5.2h-1.7C15.6 5.2 13.6 5.8 12 7Z"/>
            <path d="M12 7v11.6"/>
            @break
    @endswitch
</svg>
