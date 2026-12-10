<x-app-layout>
    @php $bn = app()->isLocale('bn'); @endphp
    <x-slot:title>{{ __('exams.transcript.title') }} | {{ $student->name }}</x-slot:title>

    <x-slot:header>
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900">{{ __('exams.transcript.heading') }}</h1>
            <p class="text-xs md:text-sm text-slate-500 mt-1">{{ $student->name }} | {{ $student->student_code }}</p>
        </div>

        <div class="flex flex-wrap gap-2 print:hidden">
            <x-button :href="$backRoute" variant="secondary">← {{ __('exams.transcript.back') }}</x-button>
            <x-button :href="$pdfRoute" variant="primary">{{ __('exams.transcript.export_pdf') }}</x-button>
            <x-button variant="secondary" onclick="window.print()">{{ __('exams.transcript.print') }}</x-button>
        </div>
    </x-slot:header>

    <style media="print">
        aside, nav, header, .print\:hidden { display: none !important; }
        body { padding: 0 !important; background: #fff !important; }
    </style>

    @if ($availableExams->isNotEmpty())
        <x-card class="mb-6 print:hidden">
            <form method="GET" class="flex flex-col sm:flex-row gap-3 sm:items-end">
                <div class="flex-1 max-w-sm">
                    <x-select name="exam_id" :label="__('exams.transcript.filter_exam')" :selected="$selectedExam?->id">
                        <option value="">{{ __('exams.transcript.all_exams') }}</option>
                        @foreach ($availableExams as $itemExam)
                            <option value="{{ $itemExam->id }}" @selected((string) $selectedExam?->id === (string) $itemExam->id)>{{ app()->isLocale('bn') ? ($itemExam->name_bn ?? $itemExam->name) : $itemExam->name }}</option>
                        @endforeach
                    </x-select>
                </div>
                <x-button type="submit" variant="secondary">{{ __('exams.transcript.apply') }}</x-button>
            </form>
        </x-card>
    @endif

    <div class="max-w-4xl bg-white border border-slate-300 rounded-xl p-6 sm:p-8 space-y-6">
        <div class="text-center border-b-2 border-slate-900 pb-4">
            <h2 class="text-xl font-bold text-slate-900">{{ ($bn ? ($school?->name_bn ?: $school?->name) : $school?->name) ?? config('app.name') }}</h2>
            @if ($school?->address)
                <p class="text-xs text-slate-600 mt-0.5">{{ app()->isLocale('bn') ? ($school->address_bn ?? $school->address) : $school->address }}</p>
            @endif
            <p class="text-sm font-bold text-emerald-800 mt-2 uppercase tracking-wider">{{ __('exams.transcript.heading') }}</p>
        </div>

        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-x-6 gap-y-3 text-sm bg-slate-50 rounded-lg p-4 border border-slate-200">
            <div><dt class="text-slate-500 text-xs">{{ __('exams.transcript.student_name') }}</dt><dd class="font-semibold text-slate-900">{{ app()->isLocale('bn') ? ($student->name_bn ?? $student->name) : $student->name }}</dd></div>
            <div><dt class="text-slate-500 text-xs">{{ __('exams.transcript.student_id') }}</dt><dd class="font-mono font-semibold text-slate-900">{{ $student->student_code }}</dd></div>
            <div><dt class="text-slate-500 text-xs">{{ __('exams.transcript.academic_year') }}</dt><dd class="font-semibold text-slate-900">{{ $academicYear?->name ?? '-' }}</dd></div>
            <div>
                <dt class="text-slate-500 text-xs">{{ __('exams.transcript.class_section') }}</dt>
                <dd class="font-medium text-slate-900">
                    {{ ($bn ? ($enrollment?->schoolClass?->name_bn ?: $enrollment?->schoolClass?->name) : $enrollment?->schoolClass?->name) ?? '-' }}
                    @if ($enrollment?->section) - {{ $bn ? ($enrollment->section->name_bn ?: $enrollment->section->name) : $enrollment->section->name }} @endif
                </dd>
            </div>
            <div><dt class="text-slate-500 text-xs">{{ __('exams.transcript.roll_no') }}</dt><dd class="font-medium text-slate-900 tabular-nums">{{ $enrollment?->roll_no ?? '-' }}</dd></div>
            <div><dt class="text-slate-500 text-xs">{{ __('exams.transcript.guardian') }}</dt><dd class="font-medium text-slate-900">{{ ($bn ? ($student->primaryGuardian?->name_bn ?: $student->primaryGuardian?->name) : $student->primaryGuardian?->name) ?? '-' }}</dd></div>
        </dl>

        @if (empty($examReports))
            <x-empty-state :title="__('exams.transcript.empty_title')" :description="__('exams.transcript.empty_description')" />
        @else
            @foreach ($examReports as $report)
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                        <h3 class="text-base font-bold text-slate-900">
                            {{ app()->isLocale('bn') ? ($report['exam']->name_bn ?? $report['exam']->name) : $report['exam']->name }}
                        </h3>
                        <div class="flex items-center gap-2 text-xs">
                            <span class="font-semibold text-slate-700">{{ __('exams.transcript.exam_gpa') }}: {{ $report['gpa'] !== null ? \App\Support\Helpers\LocaleFormat::number($report['gpa'], 2) : '-' }}</span>
                            <x-badge :variant="$report['passed'] ? 'success' : 'danger'">
                                {{ $report['grade'] ?? '-' }} | {{ $report['passed'] ? __('exams.transcript.result_pass') : __('exams.transcript.result_fail') }}
                            </x-badge>
                        </div>
                    </div>

                    <x-table :headers="[__('exams.transcript.col_subject'), __('exams.transcript.col_full'), __('exams.transcript.col_pass'), __('exams.transcript.col_obtained'), __('exams.transcript.col_grade'), __('exams.transcript.col_gp')]">
                        @foreach ($report['subjects'] as $sub)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ $sub['name'] }}</td>
                                <td class="px-4 py-2.5 tabular-nums text-slate-600">{{ $sub['full_marks'] }}</td>
                                <td class="px-4 py-2.5 tabular-nums text-slate-600">{{ $sub['pass_marks'] }}</td>
                                <td class="px-4 py-2.5 tabular-nums font-semibold text-slate-900">{{ $sub['obtained'] !== null ? rtrim(rtrim((string) $sub['obtained'], '0'), '.') : '-' }}</td>
                                <td class="px-4 py-2.5 font-semibold">{{ $sub['grade'] ?? '-' }}</td>
                                <td class="px-4 py-2.5 tabular-nums">{{ $sub['gp'] !== null ? \App\Support\Helpers\LocaleFormat::number($sub['gp'], 2) : '-' }}</td>
                            </tr>
                        @endforeach
                    </x-table>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs bg-slate-50 rounded-lg p-3 border border-slate-200/80">
                        <div><span class="text-slate-500">{{ __('exams.transcript.exam_total') }}:</span> <strong class="text-slate-900">{{ $report['total_obtained'] }} / {{ $report['total_full'] }} ({{ $report['percentage'] }}%)</strong></div>
                        <div><span class="text-slate-500">{{ __('exams.transcript.exam_gpa') }}:</span> <strong class="text-slate-900">{{ $report['gpa'] !== null ? \App\Support\Helpers\LocaleFormat::number($report['gpa'], 2) : '-' }}</strong></div>
                        <div><span class="text-slate-500">{{ __('exams.transcript.exam_grade') }}:</span> <strong class="text-slate-900">{{ $report['grade'] ?? '-' }}</strong></div>
                        <div><span class="text-slate-500">{{ __('exams.transcript.exam_rank') }}:</span> <strong class="text-slate-900">{{ $report['rank'] !== null ? '#'.$report['rank'].' / '.$report['class_size'] : '-' }}</strong></div>
                    </div>
                </div>
            @endforeach

            @if ($cumulative['exams_count'] > 1)
                <div class="rounded-xl bg-emerald-50/70 border border-emerald-200 p-4">
                    <h3 class="text-sm font-bold text-emerald-950 mb-2">{{ __('exams.transcript.cumulative_heading') }}</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div><span class="text-emerald-800">{{ __('exams.transcript.exams_included') }}:</span> <strong>{{ $cumulative['exams_count'] }}</strong></div>
                        <div><span class="text-emerald-800">{{ __('exams.transcript.exam_total') }}:</span> <strong>{{ $cumulative['total_obtained'] }} / {{ $cumulative['total_full'] }}</strong></div>
                        <div><span class="text-emerald-800">{{ __('exams.transcript.cumulative_gpa') }}:</span> <strong>{{ $cumulative['gpa'] !== null ? \App\Support\Helpers\LocaleFormat::number($cumulative['gpa'], 2) : '-' }}</strong></div>
                        <div><span class="text-emerald-800">{{ __('exams.transcript.exam_grade') }}:</span> <strong>{{ $cumulative['grade'] ?? '-' }}</strong></div>
                    </div>
                </div>
            @endif

            <p class="text-[11px] text-slate-500 border-t border-slate-200 pt-3">{{ __('exams.transcript.grading_scale') }}</p>

            <div class="grid grid-cols-3 gap-8 pt-10 text-xs text-slate-600">
                <div class="border-t border-slate-400 pt-1.5 text-center">{{ __('exams.transcript.sig_teacher') }}</div>
                <div class="border-t border-slate-400 pt-1.5 text-center">{{ __('exams.transcript.sig_controller') }}</div>
                <div class="border-t border-slate-400 pt-1.5 text-center">{{ __('exams.transcript.sig_principal') }}</div>
            </div>
        @endif
    </div>
</x-app-layout>
