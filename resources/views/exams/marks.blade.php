<x-app-layout>
    @php $bn = app()->isLocale('bn'); @endphp
    <x-slot:title>{{ __('exams.marks.title') }}</x-slot:title>

    <x-slot:header>
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900">{{ __('exams.marks.title') }}</h1>
            <p class="text-xs md:text-sm text-slate-500 mt-1">{{ $bn ? ($exam->name_bn ?: $exam->name) : $exam->name }}</p>
        </div>
        <x-button :href="route('exams.index')" variant="secondary">{{ __('exams.marks.back') }}</x-button>
    </x-slot:header>

    <x-card class="mb-6">
        <form method="GET" class="flex flex-col sm:flex-row gap-3 sm:items-end">
            <div class="flex-1">
                <x-select name="subject_id" :label="__('exams.marks.subject')" :selected="$subject?->id">
                    <option value="">-</option>
                    @foreach ($subjects as $s)
                        <option value="{{ $s->id }}" @selected((string) $subject?->id === (string) $s->id)>{{ $bn ? ($s->schoolClass?->name_bn ?: $s->schoolClass?->name) : $s->schoolClass?->name }} - {{ $bn ? ($s->name_bn ?: $s->name) : $s->name }}</option>
                    @endforeach
                </x-select>
            </div>
            <x-button type="submit" variant="secondary">{{ __('exams.marks.show') }}</x-button>
        </form>
    </x-card>

    @if ($subject)
        <form method="POST" action="{{ route('exams.marks.update', $exam) }}" x-data="{ busy: false }" @submit="busy = true">
            @csrf
            @method('PUT')
            <input type="hidden" name="subject_id" value="{{ $subject->id }}">

            <x-card :title="__('exams.marks.card_title', ['name' => $bn ? ($subject->name_bn ?: $subject->name) : $subject->name, 'full' => $subject->full_marks])">
                @if ($rows->isEmpty())
                    <x-empty-state :title="__('exams.marks.empty_title')" description="" />
                @else
                    <x-table :headers="[__('exams.marks.col_roll'), __('exams.marks.col_name'), __('exams.marks.col_marks')]">
                        @foreach ($rows as $row)
                            <tr>
                                <td class="px-4 py-3">{{ $row->roll_no ?? '-' }}</td>
                                <td class="px-4 py-3 font-medium">{{ $bn ? ($row->student->name_bn ?: $row->student->name) : $row->student->name }}</td>
                                <td class="px-4 py-3">
                                    <input type="text" inputmode="decimal" name="marks[{{ $row->id }}]" id="marks-{{ $row->id }}"
                                           aria-label="{{ __('exams.marks.col_marks') }}: {{ $bn ? ($row->student->name_bn ?: $row->student->name) : $row->student->name }}"
                                           @error('marks.'.$row->id) aria-invalid="true" aria-describedby="marks-{{ $row->id }}-error" @enderror
                                           value="{{ old('marks.'.$row->id, $row->current_marks !== null ? rtrim(rtrim((string) $row->current_marks, '0'), '.') : '') }}"
                                           class="w-24 min-h-[44px] rounded-lg border border-slate-300 px-3 py-2 text-base sm:text-sm @error('marks.'.$row->id) border-red-500 @enderror">
                                    @error('marks.'.$row->id)<p id="marks-{{ $row->id }}-error" class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
                    <div class="flex justify-end mt-4">
                        <x-button type="submit" variant="primary" x-bind:disabled="busy">{{ __('exams.marks.save') }}</x-button>
                    </div>
                @endif
            </x-card>
        </form>
    @endif
</x-app-layout>
