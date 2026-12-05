@php
    $student = $certificate->student;
    $enrollment = $student->currentEnrollment;
    $guardian = $student->primaryGuardian;
    $schoolName = app()->isLocale('bn') ? ($school?->name_bn ?? $school?->name) : ($school?->name ?? 'KCAM School');
    $studentName = app()->isLocale('bn') ? ($student->name_bn ?? $student->name) : $student->name;
    $guardianName = $guardian ? (app()->isLocale('bn') ? ($guardian->name_bn ?? $guardian->name) : $guardian->name) : '-';
    $className = $enrollment?->schoolClass
        ? (app()->isLocale('bn') ? ($enrollment->schoolClass->name_bn ?? $enrollment->schoolClass->name) : $enrollment->schoolClass->name)
        : '-';
    $sectionName = $enrollment?->section
        ? (app()->isLocale('bn') ? ($enrollment->section->name_bn ?? $enrollment->section->name) : $enrollment->section->name)
        : null;
    $classLabel = $sectionName ? $className.' ('.$sectionName.')' : $className;
    $rollNo = (string) ($enrollment?->roll_no ?? '-');
    $yearLabel = $certificate->academicYear?->name ?? '-';
    $conductText = $certificate->conduct ?: 'Good';
    $leavingText = $certificate->leaving_date?->format('Y-m-d') ?? $certificate->issued_on?->format('Y-m-d') ?? '-';

    $bodyText = __('certificates.show.bodies.'.$certificate->type->value, [
        'name' => $studentName,
        'code' => $student->student_code,
        'guardian' => $guardianName,
        'class' => $classLabel,
        'roll' => $rollNo,
        'year' => $yearLabel,
        'leaving' => $leavingText,
        'conduct' => $conductText,
    ]);
@endphp

<x-app-layout :title="__('certificates.types.'.$certificate->type->value).' | '.$certificate->serial_no">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <x-button :href="route('certificates.index')" variant="secondary">
                {{ __('certificates.show.back') }}
            </x-button>

            <div class="flex items-center gap-2">
                <x-button type="button" variant="secondary" onclick="window.print()">
                    {{ __('certificates.show.print') }}
                </x-button>
                <x-button :href="route('certificates.pdf', $certificate)" variant="primary">
                    {{ __('certificates.show.export_pdf') }}
                </x-button>
            </div>
        </div>

        <div class="bg-white border-4 border-double border-slate-800 rounded-xl p-8 md:p-12 shadow-sm max-w-4xl mx-auto">
            <div class="text-center border-b-2 border-slate-900 pb-5 mb-6">
                <h1 class="text-2xl md:text-3xl font-bold tracking-tight text-slate-900">
                    {{ $schoolName }}
                </h1>
                @if ($school?->address)
                    <p class="mt-1 text-sm text-slate-600">{{ $school->address }}</p>
                @endif
                @if ($school?->eiin)
                    <p class="mt-0.5 text-xs font-medium text-slate-500">{{ __('certificates.show.eiin') }}: {{ $school->eiin }}</p>
                @endif
                <div class="mt-4 inline-block border border-slate-800 bg-slate-100 px-5 py-1.5 rounded-full text-sm font-bold uppercase tracking-wider text-slate-900">
                    {{ __('certificates.types.'.$certificate->type->value) }}
                </div>
            </div>

            <div class="flex flex-wrap justify-between gap-2 text-sm font-semibold text-slate-700 mb-6">
                <span>{{ __('certificates.show.serial') }}: <span class="font-mono text-slate-900">{{ $certificate->serial_no }}</span></span>
                <span>{{ __('certificates.show.issued_on') }}: <span class="text-slate-900">{{ $certificate->issued_on?->format('Y-m-d') ?? '-' }}</span></span>
            </div>

            <p class="text-base leading-8 text-slate-800 mb-8 text-justify">
                {{ $bodyText }}
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 border border-slate-200 rounded-lg p-4 text-sm mb-8">
                <div>
                    <span class="text-slate-500">{{ __('certificates.show.student_id') }}:</span>
                    <span class="font-semibold text-slate-900 font-mono">{{ $student->student_code }}</span>
                </div>
                <div>
                    <span class="text-slate-500">{{ __('certificates.show.academic_year') }}:</span>
                    <span class="font-semibold text-slate-900">{{ $yearLabel }}</span>
                </div>
                <div>
                    <span class="text-slate-500">{{ __('certificates.show.guardian') }}:</span>
                    <span class="font-semibold text-slate-900">{{ $guardianName }}</span>
                </div>
                <div>
                    <span class="text-slate-500">{{ __('certificates.show.class') }}:</span>
                    <span class="font-semibold text-slate-900">{{ $classLabel }}</span>
                </div>
                <div>
                    <span class="text-slate-500">{{ __('certificates.show.roll') }}:</span>
                    <span class="font-semibold text-slate-900">{{ $rollNo }}</span>
                </div>
                <div>
                    <span class="text-slate-500">{{ __('certificates.show.dob') }}:</span>
                    <span class="font-semibold text-slate-900">{{ $student->dob?->format('Y-m-d') ?? '-' }}</span>
                </div>
                @if ($certificate->leaving_date)
                    <div>
                        <span class="text-slate-500">{{ __('certificates.show.leaving_date') }}:</span>
                        <span class="font-semibold text-slate-900">{{ $certificate->leaving_date->format('Y-m-d') }}</span>
                    </div>
                @endif
                <div>
                    <span class="text-slate-500">{{ __('certificates.show.conduct') }}:</span>
                    <span class="font-semibold text-slate-900">{{ $conductText }}</span>
                </div>
                @if ($certificate->remarks)
                    <div class="sm:col-span-2">
                        <span class="text-slate-500">{{ __('certificates.show.remarks') }}:</span>
                        <span class="text-slate-900">{{ $certificate->remarks }}</span>
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-2 gap-12 pt-12 text-center text-sm">
                <div>
                    @if ($certificate->issuer)
                        <div class="text-xs text-slate-600 mb-1">{{ $certificate->issuer->name }}</div>
                    @endif
                    <div class="border-t border-slate-700 pt-2 font-semibold text-slate-800">
                        {{ __('certificates.show.prepared_by') }}
                    </div>
                </div>
                <div>
                    <div class="h-5 mb-1"></div>
                    <div class="border-t border-slate-700 pt-2 font-semibold text-slate-800">
                        {{ __('certificates.show.principal') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
