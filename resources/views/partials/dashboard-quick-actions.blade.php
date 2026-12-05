@php
    $visible = collect($actions)->filter(fn (array $action): bool => (bool) ($action['show'] ?? false));
@endphp

@if ($visible->isNotEmpty())
    <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2.5 mb-6" role="navigation" aria-label="{{ __('dashboard.quick.heading') }}">
        @foreach ($visible as $action)
            <a
                href="{{ route($action['route']) }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200/90 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-800 shadow-2xs hover:border-emerald-500 hover:text-emerald-700 hover:bg-emerald-50/40 transition-colors min-h-[44px]"
            >
                @if (! empty($action['icon']))
                    <span class="w-2 h-2 rounded-full {{ $action['dot'] ?? 'bg-emerald-600' }} shrink-0"></span>
                @endif
                <span>{{ $action['label'] }}</span>
            </a>
        @endforeach
    </div>
@endif
