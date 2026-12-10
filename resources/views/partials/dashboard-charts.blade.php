{{--
    Owner dashboard charts drawn as inline SVG: no chart library, no external requests.
    Every mark has a <title> for the hover tooltip, and each chart has a screen-reader table.
--}}
@php
    use App\Support\Helpers\LocaleFormat;

    $finance = $charts['finance'];
    $attendanceSeries = $charts['attendance'];
    $methods = $charts['methods'];
    $classes = $charts['classes'];

    $financeMax = max(1, ...array_map(fn (array $r): int => max($r['collected'], $r['expenses']), $finance));
    $methodMax = max(1, ...array_map(fn (array $r): int => $r['amount'], $methods ?: [['amount' => 1]]));
    $classMax = max(1, ...array_map(fn (array $r): int => $r['students'], $classes ?: [['students' => 1]]));

    // Attendance line geometry (viewBox 300 x 120, rate axis 50% to 100%).
    $points = [];
    $count = count($attendanceSeries);
    foreach ($attendanceSeries as $i => $day) {
        $x = $count > 1 ? 10 + $i * (280 / ($count - 1)) : 150;
        $y = 110 - (max(50, min(100, $day['rate'])) - 50) * 2;
        $points[] = ['x' => round($x, 1), 'y' => round($y, 1)] + $day;
    }
    $line = implode(' ', array_map(fn (array $p): string => $p['x'].','.$p['y'], $points));
    $averageRate = $count > 0 ? round(array_sum(array_column($attendanceSeries, 'rate')) / $count, 1) : null;
@endphp

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    {{-- Fee income vs expenses, last six months --}}
    <x-card :title="__('dashboard.charts.finance_title')" :subtitle="__('dashboard.charts.finance_subtitle')">
        <div class="flex items-center gap-4 text-xs text-slate-600 mb-3" aria-hidden="true">
            <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-emerald-600"></span>{{ __('dashboard.charts.collected') }}</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-slate-400"></span>{{ __('dashboard.charts.expenses') }}</span>
        </div>
        <div class="grid grid-cols-6 gap-2 h-44 items-end border-b border-slate-200" role="img" aria-label="{{ __('dashboard.charts.finance_title') }}">
            @foreach ($finance as $row)
                @php
                    $label = LocaleFormat::monthName((int) substr($row['month'], 5, 2));
                    $collectedPct = round($row['collected'] / $financeMax * 100, 1);
                    $expensePct = round($row['expenses'] / $financeMax * 100, 1);
                @endphp
                <div class="h-full flex items-end justify-center gap-[2px] group">
                    <div class="w-1/3 max-w-5 rounded-t bg-emerald-600 group-hover:bg-emerald-700 transition-colors" style="height: {{ $collectedPct }}%"
                         title="{{ $label }}: {{ __('dashboard.charts.collected') }} {{ LocaleFormat::taka($row['collected']) }}"></div>
                    <div class="w-1/3 max-w-5 rounded-t bg-slate-400 group-hover:bg-slate-500 transition-colors" style="height: {{ $expensePct }}%"
                         title="{{ $label }}: {{ __('dashboard.charts.expenses') }} {{ LocaleFormat::taka($row['expenses']) }}"></div>
                </div>
            @endforeach
        </div>
        <div class="grid grid-cols-6 gap-2 mt-1.5 text-[11px] text-slate-500 text-center" aria-hidden="true">
            @foreach ($finance as $row)
                <span class="truncate">{{ mb_substr(LocaleFormat::monthName((int) substr($row['month'], 5, 2)), 0, 3) }}</span>
            @endforeach
        </div>
        <div class="sr-only">
        <table>
            <caption>{{ __('dashboard.charts.finance_title') }}</caption>
            <tr><th scope="col">{{ __('dashboard.charts.month') }}</th><th scope="col">{{ __('dashboard.charts.collected') }}</th><th scope="col">{{ __('dashboard.charts.expenses') }}</th></tr>
            @foreach ($finance as $row)
                <tr><td>{{ LocaleFormat::monthName((int) substr($row['month'], 5, 2)) }} {{ LocaleFormat::digits(substr($row['month'], 0, 4)) }}</td><td>{{ LocaleFormat::taka($row['collected']) }}</td><td>{{ LocaleFormat::taka($row['expenses']) }}</td></tr>
            @endforeach
        </table>
        </div>
    </x-card>

    {{-- Attendance rate, last 14 school days --}}
    <x-card :title="__('dashboard.charts.attendance_title')" :subtitle="__('dashboard.charts.attendance_subtitle')">
        @if ($count === 0)
            <p class="text-sm text-slate-500 py-12 text-center">{{ __('dashboard.charts.no_attendance') }}</p>
        @else
            <p class="text-xs text-slate-600 mb-2">{{ __('dashboard.charts.average', ['rate' => LocaleFormat::number($averageRate, 1)]) }}</p>
            <svg viewBox="0 0 300 120" class="w-full h-44" role="img" aria-label="{{ __('dashboard.charts.attendance_title') }}">
                @foreach ([100, 75, 50] as $tick)
                    @php $ty = 110 - ($tick - 50) * 2; @endphp
                    <line x1="10" x2="290" y1="{{ $ty }}" y2="{{ $ty }}" stroke="#e2e8f0" stroke-width="0.6" />
                    <text x="0" y="{{ $ty + 3 }}" font-size="7" fill="#64748b">{{ LocaleFormat::digits((string) $tick) }}%</text>
                @endforeach
                <polygon points="10,110 {{ $line }} 290,110" fill="#059669" fill-opacity="0.08" />
                <polyline points="{{ $line }}" fill="none" stroke="#059669" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />
                @foreach ($points as $p)
                    <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="3" fill="#ffffff" stroke="#059669" stroke-width="1.5">
                        <title>{{ LocaleFormat::date($p['date']) }}: {{ LocaleFormat::number($p['rate'], 1) }}% ({{ LocaleFormat::number($p['present']) }}/{{ LocaleFormat::number($p['total']) }})</title>
                    </circle>
                    <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="9" fill="transparent"><title>{{ LocaleFormat::date($p['date']) }}: {{ LocaleFormat::number($p['rate'], 1) }}%</title></circle>
                @endforeach
            </svg>
            <div class="sr-only">
            <table>
                <caption>{{ __('dashboard.charts.attendance_title') }}</caption>
                <tr><th scope="col">{{ __('dashboard.charts.date') }}</th><th scope="col">{{ __('dashboard.charts.rate') }}</th></tr>
                @foreach ($attendanceSeries as $day)
                    <tr><td>{{ LocaleFormat::date($day['date']) }}</td><td>{{ LocaleFormat::number($day['rate'], 1) }}%</td></tr>
                @endforeach
            </table>
            </div>
        @endif
    </x-card>

    {{-- Collection by payment method, this month --}}
    <x-card :title="__('dashboard.charts.methods_title')" :subtitle="__('dashboard.charts.methods_subtitle')">
        @forelse ($methods as $row)
            <div class="flex items-center gap-3 py-1.5" title="{{ $row['method'] }}: {{ LocaleFormat::taka($row['amount']) }}">
                <span class="w-20 sm:w-28 shrink-0 text-sm text-slate-700 truncate">{{ $row['method'] }}</span>
                <div class="flex-1 min-w-12 h-3 rounded bg-slate-100 overflow-hidden">
                    <div class="h-full rounded bg-emerald-600" style="width: {{ round($row['amount'] / $methodMax * 100, 1) }}%"></div>
                </div>
                <span class="sm:w-28 shrink-0 whitespace-nowrap text-right text-sm font-semibold text-slate-900 tabular-nums">{{ LocaleFormat::taka($row['amount']) }}</span>
            </div>
        @empty
            <p class="text-sm text-slate-500 py-8 text-center">{{ __('dashboard.charts.no_payments') }}</p>
        @endforelse
    </x-card>

    {{-- Students per class --}}
    <x-card :title="__('dashboard.charts.classes_title')" :subtitle="__('dashboard.charts.classes_subtitle')">
        @forelse ($classes as $row)
            <div class="flex items-center gap-3 py-1" title="{{ $row['name'] }}: {{ LocaleFormat::number($row['students']) }}">
                <span class="w-24 shrink-0 text-sm text-slate-700 truncate">{{ $row['name'] }}</span>
                <div class="flex-1 min-w-12 h-3 rounded bg-slate-100 overflow-hidden">
                    <div class="h-full rounded bg-sky-600" style="width: {{ round($row['students'] / $classMax * 100, 1) }}%"></div>
                </div>
                <span class="w-10 shrink-0 text-right text-sm font-semibold text-slate-900 tabular-nums">{{ LocaleFormat::number($row['students']) }}</span>
            </div>
        @empty
            <p class="text-sm text-slate-500 py-8 text-center">{{ __('dashboard.charts.no_classes') }}</p>
        @endforelse
    </x-card>
</div>
