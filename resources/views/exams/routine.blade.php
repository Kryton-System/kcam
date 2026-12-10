@php
    use App\Support\Helpers\LocaleFormat;

    $bn = app()->isLocale('bn');
    $examName = $bn ? ($exam->name_bn ?: $exam->name) : $exam->name;
    $canManage = auth()->user()->can('manage-exams');
@endphp

<x-app-layout>
    <x-slot:title>{{ __('routines.exam.title') }} | {{ $examName }}</x-slot:title>

    <x-slot:header>
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900 tracking-tight">{{ __('routines.exam.title') }}</h1>
            <p class="text-xs md:text-sm text-slate-500 mt-1">{{ $examName }} | {{ $exam->academicYear?->name }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-button :href="route('exams.show', $exam)" variant="secondary">&larr; {{ __('routines.exam.back') }}</x-button>
            <x-button :href="route('exams.routine.print', [$exam, 'print' => 1])" target="_blank" variant="secondary">{{ __('routines.exam.print_all') }}</x-button>
        </div>
    </x-slot:header>

    <x-card class="mb-6">
        <form method="GET" action="{{ route('exams.routine', $exam) }}" class="flex flex-wrap items-end gap-3">
            <div class="min-w-48">
                <x-select name="class_id" :label="__('routines.exam.class')">
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected($selectedClass?->id === $class->id)>{{ $bn ? ($class->name_bn ?: $class->name) : $class->name }}</option>
                    @endforeach
                </x-select>
            </div>
            <x-button type="submit" variant="secondary">{{ __('routines.exam.show') }}</x-button>
        </form>
    </x-card>

    @if ($selectedClass)
        <x-card class="mb-6" :title="__('routines.exam.papers_for', ['class' => $bn ? ($selectedClass->name_bn ?: $selectedClass->name) : $selectedClass->name])" :subtitle="$canManage ? __('routines.exam.papers_hint') : null">
            @if ($subjects->isEmpty())
                <p class="text-sm text-slate-500">{{ __('routines.exam.no_subjects') }}</p>
            @else
                <form method="POST" action="{{ route('exams.routine.update', $exam) }}" x-data="{ busy: false }" @submit="busy = true">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-slate-500 border-b border-slate-200">
                                    <th class="py-2 pr-3">{{ __('routines.exam.subject') }}</th>
                                    <th class="py-2 pr-3">{{ __('routines.exam.date') }}</th>
                                    <th class="py-2 pr-3">{{ __('routines.exam.starts') }}</th>
                                    <th class="py-2 pr-3">{{ __('routines.exam.ends') }}</th>
                                    <th class="py-2">{{ __('routines.exam.room') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($subjects as $subject)
                                    @php $paper = $papers->get($subject->id); $key = "papers.{$subject->id}"; $subjectName = $bn ? ($subject->name_bn ?: $subject->name) : $subject->name; @endphp
                                    <tr>
                                        <td class="py-2 pr-3 font-medium text-slate-900 whitespace-nowrap">{{ $bn ? ($subject->name_bn ?: $subject->name) : $subject->name }}
                                            <span class="block text-xs text-slate-500">{{ __('routines.exam.full_marks', ['marks' => LocaleFormat::number($subject->full_marks)]) }}</span></td>
                                        <td class="py-2 pr-3"><input type="date" name="papers[{{ $subject->id }}][exam_date]" aria-label="{{ $subjectName }}: {{ __('routines.exam.date') }}" @error("$key.exam_date") aria-invalid="true" aria-describedby="err-{{ $subject->id }}-exam_date" @enderror value="{{ old("$key.exam_date", $paper?->exam_date?->toDateString()) }}" @disabled(! $canManage) class="rounded-lg border {{ $errors->has("$key.exam_date") ? 'border-red-500' : 'border-slate-300' }} px-2 py-2 text-sm"></td>
                                        <td class="py-2 pr-3"><input type="time" name="papers[{{ $subject->id }}][starts_at]" aria-label="{{ $subjectName }}: {{ __('routines.exam.starts') }}" @error("$key.starts_at") aria-invalid="true" aria-describedby="err-{{ $subject->id }}-starts_at" @enderror value="{{ old("$key.starts_at", $paper ? substr($paper->starts_at, 0, 5) : '10:00') }}" @disabled(! $canManage) class="rounded-lg border {{ $errors->has("$key.starts_at") ? 'border-red-500' : 'border-slate-300' }} px-2 py-2 text-sm"></td>
                                        <td class="py-2 pr-3"><input type="time" name="papers[{{ $subject->id }}][ends_at]" aria-label="{{ $subjectName }}: {{ __('routines.exam.ends') }}" @error("$key.ends_at") aria-invalid="true" aria-describedby="err-{{ $subject->id }}-ends_at" @enderror value="{{ old("$key.ends_at", $paper ? substr($paper->ends_at, 0, 5) : '12:00') }}" @disabled(! $canManage) class="rounded-lg border {{ $errors->has("$key.ends_at") ? 'border-red-500' : 'border-slate-300' }} px-2 py-2 text-sm"></td>
                                        <td class="py-2"><input type="text" name="papers[{{ $subject->id }}][room]" aria-label="{{ $subjectName }}: {{ __('routines.exam.room') }}" @error("$key.room") aria-invalid="true" aria-describedby="err-{{ $subject->id }}-room" @enderror value="{{ old("$key.room", $paper?->room) }}" maxlength="50" @disabled(! $canManage) class="w-28 rounded-lg border {{ $errors->has("$key.room") ? 'border-red-500' : 'border-slate-300' }} px-2 py-2 text-sm"></td>
                                    </tr>
                                    @foreach (['exam_date', 'starts_at', 'ends_at', 'room'] as $field)
                                        @error("$key.$field")<tr><td id="err-{{ $subject->id }}-{{ $field }}" colspan="5" class="text-xs text-red-600 pb-2">{{ $message }}</td></tr>@enderror
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @error('papers')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror

                    @if ($canManage)
                        <div class="mt-4 flex justify-end"><x-button type="submit" x-bind:disabled="busy">{{ __('routines.exam.save') }}</x-button></div>
                    @endif
                </form>
            @endif
        </x-card>

        <x-card :title="__('routines.exam.print_heading')" :subtitle="__('routines.exam.print_hint')">
            <div class="flex flex-wrap gap-2">
                <x-button :href="route('exams.routine.print', [$exam, 'class_id' => $selectedClass->id, 'print' => 1])" target="_blank" variant="secondary">{{ __('routines.exam.print_class') }}</x-button>
                @if ($canManage)
                    <x-button :href="route('exams.admit-cards', [$exam, 'class_id' => $selectedClass->id, 'print' => 1])" target="_blank">{{ __('routines.admit.print_class') }}</x-button>
                    @foreach ($sections as $section)
                        <x-button :href="route('exams.admit-cards', [$exam, 'class_id' => $selectedClass->id, 'section_id' => $section->id, 'print' => 1])" target="_blank" variant="secondary">
                            {{ __('routines.admit.print_section', ['section' => $bn ? ($section->name_bn ?: $section->name) : $section->name]) }}
                        </x-button>
                    @endforeach
                @endif
            </div>
        </x-card>
    @endif
</x-app-layout>
