@props(['students', 'name' => 'student_id', 'selected' => null, 'label' => null, 'required' => false])

{{--
    Find a student by ID, name, or class and roll, instead of scrolling one long dropdown.
    Filtering runs in the browser over the students passed in; Bangla digits are accepted.
--}}
@php
    $bn = app()->isLocale('bn');
    $options = $students->map(function ($student) use ($bn): array {
        $enrollment = $student->currentEnrollment;
        $class = $enrollment?->schoolClass;

        return [
            'id' => $student->id,
            'code' => $student->student_code,
            'name' => $bn ? ($student->name_bn ?: $student->name) : $student->name,
            'alt' => $bn ? $student->name : ($student->name_bn ?? ''),
            'class_id' => $class?->id,
            'class' => $class ? ($bn ? ($class->name_bn ?: $class->name) : $class->name) : '-',
            'section' => $enrollment?->section ? ($bn ? ($enrollment->section->name_bn ?: $enrollment->section->name) : $enrollment->section->name) : '',
            'roll' => $enrollment?->roll_no,
        ];
    })->values();
    $classes = $options->filter(fn ($o) => $o['class_id'] !== null)->unique('class_id')->map(fn ($o) => ['id' => $o['class_id'], 'name' => $o['class']])->values();
    $selectedId = (int) old($name, $selected);
@endphp

<div {{ $attributes->merge(['class' => 'space-y-2']) }}
     x-data="{
        all: @js($options),
        q: '', classId: '', roll: '', picked: @js($selectedId ?: null),
        digits(v) { return String(v ?? '').replace(/[০-৯]/g, d => '০১২৩৪৫৬৭৮৯'.indexOf(d)).trim().toLowerCase(); },
        get current() { return this.all.find(s => s.id === this.picked) ?? null; },
        get matches() {
            const q = this.digits(this.q), roll = this.digits(this.roll);
            if (! q && ! this.classId && ! roll) return [];
            return this.all.filter(s =>
                (! this.classId || String(s.class_id) === String(this.classId)) &&
                (! roll || String(s.roll ?? '') === roll) &&
                (! q || s.code.toLowerCase().includes(q) || s.name.toLowerCase().includes(q) || s.alt.toLowerCase().includes(q))
            ).slice(0, 12);
        },
     }">
    @if ($label)
        <span class="block text-sm font-medium text-slate-700">{{ $label }} @if ($required)<span class="text-red-500">*</span>@endif</span>
    @endif

    <input type="hidden" name="{{ $name }}" :value="picked ?? ''">

    <template x-if="current">
        <div class="flex items-center justify-between gap-3 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-2.5">
            <div class="min-w-0">
                <p class="font-semibold text-slate-900 truncate" x-text="current.name"></p>
                <p class="text-xs text-slate-600"><span class="font-mono" x-text="current.code"></span> | <span x-text="current.class"></span><span x-show="current.section" x-text="' (' + current.section + ')'"></span> | {{ __('students.picker.roll') }} <span x-text="current.roll ?? '-'"></span></p>
            </div>
            <button type="button" class="text-sm font-semibold text-emerald-700 hover:underline" x-on:click="picked = null">{{ __('students.picker.change') }}</button>
        </div>
    </template>

    <div x-show="! current" class="space-y-2">
        <div class="grid grid-cols-1 sm:grid-cols-[1fr_auto_auto] gap-2">
            <input type="search" x-model="q" placeholder="{{ __('students.picker.search') }}" autocomplete="off"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-emerald-500">
            <select x-model="classId" class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm" aria-label="{{ __('students.picker.class') }}">
                <option value="">{{ __('students.picker.all_classes') }}</option>
                @foreach ($classes as $class)
                    <option value="{{ $class['id'] }}">{{ $class['name'] }}</option>
                @endforeach
            </select>
            <input type="text" inputmode="numeric" x-model="roll" placeholder="{{ __('students.picker.roll') }}"
                   class="w-full sm:w-24 rounded-lg border border-slate-300 px-3 py-2.5 text-sm" aria-label="{{ __('students.picker.roll') }}">
        </div>

        <ul class="max-h-64 overflow-y-auto rounded-lg border border-slate-200 divide-y divide-slate-100 bg-white" x-show="matches.length">
            <template x-for="s in matches" :key="s.id">
                <li>
                    <button type="button" x-on:click="picked = s.id; q = ''" class="w-full text-left px-3 py-2 hover:bg-emerald-50 focus:bg-emerald-50 focus:outline-none">
                        <span class="font-medium text-slate-900" x-text="s.name"></span>
                        <span class="block text-xs text-slate-500"><span class="font-mono" x-text="s.code"></span> | <span x-text="s.class"></span><span x-show="s.section" x-text="' (' + s.section + ')'"></span> | {{ __('students.picker.roll') }} <span x-text="s.roll ?? '-'"></span></span>
                    </button>
                </li>
            </template>
        </ul>
        <p class="text-xs text-slate-500" x-show="! matches.length && (q || classId || roll)">{{ __('students.picker.none') }}</p>
        <p class="text-xs text-slate-500" x-show="! q && ! classId && ! roll">{{ __('students.picker.hint') }}</p>
    </div>

    @error($name)
        <p class="text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
