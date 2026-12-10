@php
    $bn = app()->isLocale('bn');
    $days = __('routines.class.days');
    $label = fn ($model) => $model ? ($bn ? ($model->name_bn ?: $model->name) : $model->name) : '';
@endphp

<x-app-layout>
    <x-slot:title>{{ __('routines.class.title') }}</x-slot:title>

    <x-slot:header>
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900 tracking-tight">{{ __('routines.class.title') }}</h1>
            <p class="text-xs md:text-sm text-slate-500 mt-1">{{ __('routines.class.subtitle') }} @if ($year) | {{ $year->name }} @endif</p>
        </div>
        @if ($section)
            <div class="flex flex-wrap gap-2">
                @if ($canManage && ! $editing)
                    <x-button :href="route('routines.index', ['section_id' => $section->id, 'edit' => 1])" variant="secondary">{{ __('routines.class.edit') }}</x-button>
                @endif
                <x-button :href="route('routines.print', [$section, 'print' => 1])" target="_blank">{{ __('routines.class.print') }}</x-button>
            </div>
        @endif
    </x-slot:header>

    @if (! $section)
        <x-card><p class="text-sm text-slate-500">{{ __('routines.class.empty') }}</p></x-card>
    @else
        <x-card class="mb-6">
            <form method="GET" action="{{ route('routines.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-56">
                    <x-select name="section_id" :label="__('routines.class.section')">
                        @foreach ($sections as $option)
                            <option value="{{ $option->id }}" @selected($option->id === $section->id)>{{ $label($option->schoolClass) }} | {{ $label($option) }}</option>
                        @endforeach
                    </x-select>
                </div>
                @if ($editing)<input type="hidden" name="edit" value="1">@endif
                <x-button type="submit" variant="secondary">{{ __('routines.class.show') }}</x-button>
            </form>
        </x-card>

        <x-card :title="$label($section->schoolClass).' | '.$label($section)" :subtitle="$editing ? __('routines.class.periods_hint') : null">
            @if ($editing)
                <form method="POST" action="{{ route('routines.update') }}" x-data="{ busy: false }" @submit="busy = true" @pageshow.window="busy = false">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="section_id" value="{{ $section->id }}">
            @endif

            <div class="overflow-x-auto -mx-2 px-2">
                <table class="w-full min-w-[720px] text-sm border-collapse">
                    <thead>
                        <tr>
                            <th class="sticky left-0 bg-white border border-slate-200 px-2 py-2 text-left text-xs uppercase tracking-wide text-slate-500">{{ __('routines.class.time') }}</th>
                            @foreach ($periods as $n => $time)
                                @php $periodLabel = __('routines.class.period', ['n' => \App\Support\Helpers\LocaleFormat::digits($n)]); @endphp
                                <th class="border border-slate-200 bg-slate-50 px-2 py-2 text-left align-top">
                                    <span class="block text-xs font-bold text-slate-800">{{ __('routines.class.period', ['n' => \App\Support\Helpers\LocaleFormat::digits($n)]) }}</span>
                                    @if ($editing)
                                        <span class="mt-1 flex gap-1">
                                            <input type="time" name="periods[{{ $n }}][starts_at]" value="{{ old("periods.$n.starts_at", $time['starts_at']) }}" class="w-[5.5rem] rounded border border-slate-300 px-1 py-1 text-xs" aria-label="{{ $periodLabel }}: {{ __('routines.exam.starts') }}">
                                            <input type="time" name="periods[{{ $n }}][ends_at]" value="{{ old("periods.$n.ends_at", $time['ends_at']) }}" class="w-[5.5rem] rounded border border-slate-300 px-1 py-1 text-xs" aria-label="{{ $periodLabel }}: {{ __('routines.exam.ends') }}">
                                        </span>
                                    @elseif ($time['starts_at'])
                                        <span class="block text-[11px] font-normal text-slate-500">{{ \Carbon\Carbon::parse($time['starts_at'])->format('h:i A') }} - {{ \Carbon\Carbon::parse($time['ends_at'])->format('h:i A') }}</span>
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($days as $day => $dayName)
                            <tr>
                                <th class="sticky left-0 bg-white border border-slate-200 px-2 py-2 text-left text-xs font-bold text-slate-700 whitespace-nowrap">{{ $dayName }}</th>
                                @foreach ($periods as $n => $time)
                                    @php $cell = $cells->get($day)?->get($n); $periodLabel = __('routines.class.period', ['n' => \App\Support\Helpers\LocaleFormat::digits($n)]); @endphp
                                    <td class="border border-slate-200 px-1.5 py-1.5 align-top {{ $cell && ! $editing ? 'bg-emerald-50/50' : '' }}">
                                        @if ($editing)
                                            <select name="cells[{{ $day }}][{{ $n }}][subject_id]" class="w-full rounded border border-slate-300 px-1 py-1 text-xs" aria-label="{{ $dayName }}, {{ $periodLabel }}: {{ __('routines.class.subject') }}">
                                                <option value="">-</option>
                                                @foreach ($subjects as $subject)
                                                    <option value="{{ $subject->id }}" @selected((int) old("cells.$day.$n.subject_id", $cell?->subject_id) === $subject->id)>{{ $label($subject) }}</option>
                                                @endforeach
                                            </select>
                                            <select name="cells[{{ $day }}][{{ $n }}][staff_id]" class="mt-1 w-full rounded border border-slate-300 px-1 py-1 text-xs text-slate-600" aria-label="{{ $dayName }}, {{ $periodLabel }}: {{ __('routines.class.teacher') }}">
                                                <option value="">{{ __('routines.class.teacher') }}</option>
                                                @foreach ($teachers as $teacher)
                                                    <option value="{{ $teacher->id }}" @selected((int) old("cells.$day.$n.staff_id", $cell?->staff_id) === $teacher->id)>{{ $teacher->name }}</option>
                                                @endforeach
                                            </select>
                                        @elseif ($cell)
                                            <span class="block text-xs font-semibold text-slate-900">{{ $label($cell->subject) }}</span>
                                            @if ($cell->teacher)<span class="block text-[11px] text-slate-500">{{ $cell->teacher->name }}</span>@endif
                                            @if ($cell->room)<span class="block text-[10px] text-slate-400">{{ __('routines.class.room') }} {{ $cell->room }}</span>@endif
                                        @else
                                            <span class="text-xs text-slate-300">-</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($editing)
                    @foreach (['periods', 'cells', 'section_id'] as $field)
                        @error($field)<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                    @endforeach
                    @if ($errors->any() && ! $errors->hasAny(['periods', 'cells', 'section_id']))
                        <p class="mt-2 text-sm text-red-600">{{ $errors->first() }}</p>
                    @endif
                    <div class="mt-4 flex justify-end gap-2">
                        <x-button :href="route('routines.index', ['section_id' => $section->id])" variant="secondary">{{ __('common.confirm.cancel') }}</x-button>
                        <x-button type="submit" x-bind:disabled="busy">{{ __('routines.class.save') }}</x-button>
                    </div>
                </form>
            @endif
        </x-card>
    @endif
</x-app-layout>
