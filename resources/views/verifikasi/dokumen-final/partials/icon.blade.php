@php($icon = $name ?? 'document')
<svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
    @switch($icon)
        @case('number')
            <path d="M8 4 6 20M16 4l-2 16M4 9h15M3 15h15" />
            @break
        @case('calendar')
            <rect x="3.5" y="5.5" width="17" height="15" rx="2" />
            <path d="M7 3.5v4M17 3.5v4M3.5 10h17" />
            @break
        @case('subject')
            <path d="M5 5.5h14M5 10h14M5 14.5h9M5 19h7" />
            @break
        @case('recipient')
            <circle cx="9" cy="8" r="3" />
            <path d="M3.5 19c.6-3 2.4-4.5 5.5-4.5s4.9 1.5 5.5 4.5M15 8h5M17.5 5.5 20 8l-2.5 2.5" />
            @break
        @case('copy')
            <rect x="8" y="7" width="11" height="13" rx="1.5" />
            <path d="M16 7V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h3" />
            @break
        @case('review')
            <path d="M3 12s3.2-5 9-5 9 5 9 5-3.2 5-9 5-9-5-9-5Z" />
            <circle cx="12" cy="12" r="2.2" />
            @break
        @case('signature')
            <path d="m4 17 3.5-3.5 4 4L19 10l2 2-7.5 7.5H4V17Z" />
            <path d="m14 8 2-2 2 2-2 2M4 21h16" />
            @break
        @case('verified')
            <circle cx="12" cy="12" r="8.5" />
            <path d="m8 12 2.5 2.5L16 9" />
            @break
        @case('alert')
            <path d="M12 3.5 20 19H4l8-15.5Z" />
            <path d="M12 9v4M12 16.5v.1" />
            @break
        @case('lock')
            <rect x="5" y="10" width="14" height="10" rx="2" />
            <path d="M8 10V7a4 4 0 0 1 8 0v3" />
            @break
        @default
            <path d="M6 3.5h8l4 4V20.5H6zM14 3.5v4h4M9 12h6M9 16h6" />
    @endswitch
</svg>
