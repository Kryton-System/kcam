@props([
    'active' => false,
    'href' => '#',
    'icon' => null,
])

@php
    $baseClasses = 'flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600';
    $classes = $baseClasses.' '.($active
        ? 'font-semibold bg-emerald-50 text-emerald-800'
        : 'font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900');
@endphp

<a href="{{ $href }}" @if ($active) aria-current="page" @endif {{ $attributes->merge(['class' => $classes]) }}>
    @if ($icon)
        <span class="w-5 h-5 flex items-center justify-center {{ $active ? 'text-emerald-700' : 'text-slate-400' }}">
            {{ $icon }}
        </span>
    @endif
    <span>{{ $slot }}</span>
</a>
