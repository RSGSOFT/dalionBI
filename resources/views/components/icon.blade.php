@props(['name'])
@php
    // Outline icons, 24x24, 1.5 stroke.
    $paths = [
        'overview' => 'M4 13h6V4H4v9Zm0 7h6v-4H4v4Zm10 0h6v-9h-6v9Zm0-16v4h6V4h-6Z',
        'monitoring' => 'M3 12h4l3 7 4-14 3 7h4',
        'schedule' => 'M12 7v5l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'runs' => 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01',
        'relations' => 'M9 7H7a5 5 0 0 0 0 10h2m6-10h2a5 5 0 0 1 0 10h-2m-7-5h8',
        'mcp-access' => 'M8 9l-3 3 3 3m8-6 3 3-3 3m-3-9-2 12',
        'settings' => 'M4 7h10m4 0h2M4 17h2m4 0h10M16 9a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM8 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z',
        'data' => 'M20 6c0 1.7-3.6 3-8 3S4 7.700 4 6s3.600-3 8-3 8 1.300 8 3Zm0 0v12c0 1.700-3.600 3-8 3s-8-1.300-8-3V6m16 6c0 1.700-3.600 3-8 3s-8-1.300-8-3',
        'chevron' => 'm9 6 6 6-6 6',
        'menu' => 'M4 7h16M4 12h16M4 17h16',
        'logout' => 'M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 8l-4 4 4 4m-4-4h10',
    ];
@endphp
<svg {{ $attributes->merge(['class' => 'size-4 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name] }}"/></svg>
