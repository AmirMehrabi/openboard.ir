@props(['name'])

<svg {{ $attributes->class('size-4') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('vote')
            <path d="m6 15 6-6 6 6"/>
            @break
        @case('bookmark')
            <path d="M19 21l-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>
            @break
        @case('report')
            <path d="M4 22V3m0 1c4-4 8 4 12 0v11c-4 4-8-4-12 0"/>
            @break
        @case('comment')
            <path d="M7.9 20A9 9 0 1 0 4 16.1L3 21Z"/>
            @break
        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16"/>
            @break
    @endswitch
</svg>
