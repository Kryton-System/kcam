<x-app-layout>
    <x-slot:title>{{ __('exams.show.title') }} | {{ $exam->name }}</x-slot:title>

    <x-slot:header>
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900">
                {{ app()->isLocale('bn') ? ($exam->name_bn ?? $exam->name) : $exam->name }}
            </h1>
            <p class="text-xs md:text-sm text-slate-500 mt-1">
                {{ $exam->academicYear?->name }} |
                {{ $exam->starts_on ? \App\Support\Helpers\LocaleFormat::date($exam->starts_on) : '-' }} -
                {{ $exam->ends_on ? \App\Support\Helpers\LocaleFormat::date($exam->ends_on) : '-' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 print:hidden">
            <x-button :href="route('exams.index')" variant="secondary">← {{ __('exams.show.back') }}</x-button>
            <x-button :href="route('exams.routine', [$exam, 'class_id' => $selectedClass?->id])" variant="secondary">{{ __('routines.exam.open') }}</x-button>

            @if ($selectedClass)
                <x-button :href="route('exams.results.pdf', [$exam, 'class_id' => $selectedClass->id])" variant="secondary">
                    {{ __('exams.show.export_pdf') }}
                </x-button>
                <x-button variant="secondary" onclick="window.print()">{{ __('exams.show.print') }}</x-button>
            @endif

            @can('enter-marks')
                @unless ($exam->published_at)
                    <x-button :href="route('exams.marks.edit', $exam)" variant="secondary">{{ __('exams.show.enter_marks') }}</x-button>
                @endunless
            @endcan

            @can('publish-results')
                @if ($exam->published_at)
                    <form method="POST" action="{{ route('exams.unpublish', $exam) }}" x-data x-on:submit="if (! confirm(@js(__('exams.show.unpublish_confirm')))) $event.preventDefault()">
                        @csrf
                        <x-button type="submit" variant="secondary">{{ __('exams.show.unpublish') }}</x-button>
                    </form>
                @else
                    <form method="POST" action="{{ route('exams.publish', $exam) }}" x-data x-on:submit="if (! confirm(@js(__('exams.show.publish_confirm')))) $event.preventDefault()">
                        @csrf
                        <x-button type="submit" variant="primary">{{ __('exams.show.publish') }}</x-button>
                    </form>
                @endif
            @endcan
        </div>
    </x-slot:header>

    <style media="print">
        aside, nav, header, .print\:hidden { display: none !important; }
        body { padding: 0 !important; background: #fff !important; }
    </style>

    @can('manage-exams')
        <details class="mb-6 bg-white rounded-lg border border-slate-200/80 shadow-xs print:hidden">
            <summary class="px-5 py-3.5 cursor-pointer text-sm font-semibold text-slate-800">{{ __('exams.show.edit_details') }}</summary>
            <form method="POST" action="{{ route('exams.update', $exam) }}" class="px-5 pb-5 pt-2 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end border-t border-slate-100">
                @csrf
                @method('PUT')
                <x-input name="name" :label="__('exams.create.name')" :value="old('name', $exam->name)" required />
                <x-input name="name_bn" :label="__('exams.create.name_bn')" :value="old('name_bn', $exam->name_bn)" />
                <x-input name="starts_on" type="date" :label="__('exams.create.starts_on')" :value="old('starts_on', $exam->starts_on?->toDateString())" required />
                <div class="flex gap-2 items-end">
                    <div class="flex-1">
                        <x-input name="ends_on" type="date" :label="__('exams.create.ends_on')" :value="old('ends_on', $exam->ends_on?->toDateString())" required />
                    </div>
                    <x-button type="submit" variant="primary">{{ __('exams.show.save_details') }}</x-button>
                </div>
            </form>
        </details>
    @endcan

    <x-card class="mb-6 print:hidden">
        <form method="GET" class="flex flex-col sm:flex-row gap-3 sm:items-end">
            <div class="flex-1 max-w-xs">
                <x-select name="class_id" :label="__('exams.show.class_filter')" :selected="$selectedClass?->id">
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected((string) $selectedClass?->id === (string) $class->id)>{{ app()->isLocale('bn') ? ($class->name_bn ?? $class->name) : $class->name }}</option>
                    @endforeach
                </x-select>
            </div>
            <x-button type="submit" variant="secondary">{{ __('exams.marks.show') }}</x-button>
        </form>
    </x-card>

    @if ($tabulation)
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-6">
            <x-dashboard-figure :label="__('exams.show.summary_students')" :value="\App\Support\Helpers\LocaleFormat::number($tabulation['summary']['students'])" />
            <x-dashboard-figure :label="__('exams.show.summary_graded')" :value="\App\Support\Helpers\LocaleFormat::number($tabulation['summary']['graded'])" />
            <x-dashboard-figure :label="__('exams.show.summary_passed')" :value="\App\Support\Helpers\LocaleFormat::number($tabulation['summary']['passed'])" tone="success" />
            <x-dashboard-figure :label="__('exams.show.summary_failed')" :value="\App\Support\Helpers\LocaleFormat::number($tabulation['summary']['failed'])" :tone="$tabulation['summary']['failed'] > 0 ? 'warning' : 'neutral'" />
            <x-dashboard-figure :label="__('exams.show.summary_highest')" :value="\App\Support\Helpers\LocaleFormat::digits((string) $tabulation['summary']['highest_total'])" />
        </div>

        <x-card :title="(app()->isLocale('bn') ? ($selectedClass?->name_bn ?: $selectedClass?->name) : $selectedClass?->name).' - '.(app()->isLocale('bn') ? ($exam->name_bn ?: $exam->name) : $exam->name)">
            @if (empty($tabulation['rows']))
                <x-empty-state :title="__('exams.show.no_students')" />
            @else
                @php
                    $headers = [__('exams.show.col_roll'), __('exams.show.col_student')];
                    foreach ($tabulation['subjects'] as $sub) {
                        $headers[] = app()->isLocale('bn') ? ($sub->name_bn ?? $sub->name) : $sub->name;
                    }
                    $headers[] = __('exams.show.col_total');
                    $headers[] = __('exams.show.col_gpa');
                    $headers[] = __('exams.show.col_grade');
                    $headers[] = __('exams.show.col_rank');
                    $headers[] = __('exams.show.col_transcript');
                @endphp

                <x-table :headers="$headers">
                    @foreach ($tabulation['rows'] as $row)
                        @php
                            $enrollment = $row['enrollment'];
                            $student = $enrollment->student;
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 tabular-nums text-slate-600">{{ $enrollment->roll_no !== null ? \App\Support\Helpers\LocaleFormat::digits($enrollment->roll_no) : '-' }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ app()->isLocale('bn') ? ($student->name_bn ?? $student->name) : $student->name }}
                            </td>
                            @foreach ($tabulation['subjects'] as $sub)
                                @php
                                    $cell = $row['subject_marks'][$sub->id] ?? ['marks' => null, 'grade' => null];
                                @endphp
                                <td class="px-4 py-3 tabular-nums text-slate-700 whitespace-nowrap">
                                    @if ($cell['marks'] !== null)
                                        {{ \App\Support\Helpers\LocaleFormat::digits(rtrim(rtrim((string) $cell['marks'], '0'), '.')) }}
                                        <span class="text-xs text-slate-500">({{ $cell['grade'] }})</span>
                                    @else
                                        -
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-4 py-3 font-semibold text-slate-900 tabular-nums whitespace-nowrap">
                                {{ $row['graded_subjects'] > 0 ? \App\Support\Helpers\LocaleFormat::digits($row['total_obtained'].' / '.$row['total_full']) : '-' }}
                            </td>
                            <td class="px-4 py-3 font-semibold tabular-nums">
                                {{ $row['gpa'] !== null ? \App\Support\Helpers\LocaleFormat::number($row['gpa'], 2) : '-' }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($row['grade'] === null)
                                    <x-badge variant="neutral">{{ __('exams.show.pending') }}</x-badge>
                                @elseif ($row['passed'])
                                    <x-badge variant="success">{{ $row['grade'] }}</x-badge>
                                @else
                                    <x-badge variant="danger">{{ $row['grade'] }}</x-badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 tabular-nums font-semibold text-slate-800">
                                {{ $row['rank'] !== null ? '#'.\App\Support\Helpers\LocaleFormat::digits($row['rank']) : '-' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap space-x-2 print:hidden">
                                <a href="{{ route('students.transcript.show', [$student, 'exam_id' => $exam->id]) }}" class="text-emerald-700 font-medium hover:underline text-xs">{{ __('exams.show.view_transcript') }}</a>
                                <a href="{{ route('students.transcript.pdf', [$student, 'exam_id' => $exam->id]) }}" class="text-slate-700 font-medium hover:underline text-xs">{{ __('exams.show.pdf') }}</a>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>
    @endif
</x-app-layout>
