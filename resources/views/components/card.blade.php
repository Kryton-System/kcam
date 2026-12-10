@props([
    'title' => null,
    'subtitle' => null,
    'action' => null,
    'footer' => null,
    'headingLevel' => 'h2',
])

@php
    $headingTag = in_array($headingLevel, ['h2', 'h3', 'h4'], true) ? $headingLevel : 'h2';
@endphp

<div {{ $attributes->merge(['class' => 'bg-white rounded-lg border border-slate-200/80 shadow-xs overflow-hidden']) }}>
    @if ($title || $subtitle || $action)
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                @if ($title)
                    <{{ $headingTag }} class="text-base font-semibold text-slate-900">{{ $title }}</{{ $headingTag }}>
                @endif
                @if ($subtitle)
                    <p class="text-xs text-slate-500 mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>

            @if ($action)
                <div>
                    {{ $action }}
                </div>
            @endif
        </div>
    @endif

    <div class="p-5">
        {{ $slot }}
    </div>

    @if ($footer)
        <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-100">
            {{ $footer }}
        </div>
    @endif
</div>
