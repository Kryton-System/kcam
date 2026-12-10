@props([
    'label',
    'value',
    'note' => null,
    'tone' => 'neutral', // neutral, success, warning, danger
    'href' => null,
    'progress' => null, // 0..100 integer/float
])

@php
    $accent = match ($tone) {
        'success' => 'border-l-emerald-600',
        'warning' => 'border-l-amber-500',
        'danger' => 'border-l-rose-600',
        default => 'border-l-slate-300',
    };

    $barColor = match ($tone) {
        'success' => 'bg-emerald-600',
        'warning' => 'bg-amber-500',
        'danger' => 'bg-rose-600',
        default => 'bg-slate-600',
    };

    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->merge([
        'class' => "block bg-white border border-slate-200/90 border-l-4 {$accent} rounded-xl px-4 py-3.5 shadow-2xs transition-colors ".($href ? 'hover:border-emerald-300 hover:bg-slate-50/60' : ''),
    ]) }}
>
    <div class="flex items-start justify-between gap-2">
        <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
        @isset($icon)
            <span class="text-slate-400 shrink-0">{{ $icon }}</span>
        @endisset
    </div>

    <p class="mt-1.5 text-lg min-[400px]:text-xl font-bold text-slate-900 tabular-nums tracking-tight break-words">{{ $value }}</p>

    @if ($progress !== null)
        @php
            $pct = max(0, min(100, (float) $progress));
        @endphp
        <div class="mt-2 h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
            <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $pct }}%"></div>
        </div>
    @endif

    @if ($note)
        <p class="mt-1.5 text-xs text-slate-500">{{ $note }}</p>
    @endif
</{{ $tag }}>
