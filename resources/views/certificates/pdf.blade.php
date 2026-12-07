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
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('certificates.types.'.$certificate->type->value) }} | {{ $certificate->serial_no }}</title>
    @include('documents.styles')
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        body { font-family: 'Inter', 'Kalpurush', 'Hind Siliguri', 'DejaVu Sans', sans-serif; color: #0f172a; font-size: 13px; margin: 0; }
        .frame { width: 100%; max-width: 190mm; margin: 0 auto; border: 6px double #065f46; outline: 1px solid #065f46; outline-offset: -12px; background: radial-gradient(circle at center, rgba(6,95,70,0.04), transparent 60%); padding: 28px 32px; min-height: 245mm; box-sizing: border-box; position: relative; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 14px; margin-bottom: 18px; }
        .header h1 { margin: 0; font-size: 22px; }
        .header p { margin: 4px 0 0; color: #475569; font-size: 12px; }
        .pill { display: inline-block; margin-top: 12px; padding: 5px 16px; border: 1px solid #0f172a; background: #f1f5f9; border-radius: 999px; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.05em; }
        .meta-row { display: flex; justify-content: space-between; font-weight: 600; font-size: 12px; margin-bottom: 20px; }
        .body-text { line-height: 1.85; font-size: 14px; text-align: justify; margin-bottom: 24px; }
        table.details { width: 100%; border-collapse: collapse; margin-bottom: 28px; }
        table.details td { border: 1px solid #cbd5e1; padding: 7px 10px; font-size: 12px; }
        table.details td.label { background: #f8fafc; color: #475569; width: 22%; font-weight: 600; }
        .signatures { display: flex; justify-content: space-between; margin-top: 64px; font-size: 12px; }
        .sig { width: 190px; border-top: 1px solid #334155; padding-top: 6px; text-align: center; font-weight: 600; }
    </style>
</head>
<body>
    @if (empty($isPdfExport))
        @include('documents.toolbar')
    @endif
    <div class="frame guilloche">
        <div class="watermark">
            @if ($watermark = $school?->logoDataUri())
                <img src="{{ $watermark }}" alt="">
            @else
                <div style="aspect-ratio: 1; border-radius: 50%; background: #065f46;"></div>
            @endif
        </div>
        <div style="position: relative; z-index: 1;">
        @include('documents.letterhead')
        <div class="doc-title" style="margin: 6px 0 18px;"><span style="font-size: 15px; padding: 6px 26px;">{{ __('certificates.types.'.$certificate->type->value) }}</span></div>

        <div class="meta-row">
            <span>{{ __('certificates.show.serial') }}: {{ $certificate->serial_no }}</span>
            <span>{{ __('certificates.show.issued_on') }}: {{ $certificate->issued_on?->format('Y-m-d') ?? '-' }}</span>
        </div>

        <p class="body-text">{{ $bodyText }}</p>

        <table class="details">
            <tr>
                <td class="label">{{ __('certificates.show.student_id') }}</td>
                <td>{{ $student->student_code }}</td>
                <td class="label">{{ __('certificates.show.academic_year') }}</td>
                <td>{{ $yearLabel }}</td>
            </tr>
            <tr>
                <td class="label">{{ __('certificates.show.guardian') }}</td>
                <td>{{ $guardianName }}</td>
                <td class="label">{{ __('certificates.show.class') }}</td>
                <td>{{ $classLabel }}</td>
            </tr>
            <tr>
                <td class="label">{{ __('certificates.show.roll') }}</td>
                <td>{{ $rollNo }}</td>
                <td class="label">{{ __('certificates.show.dob') }}</td>
                <td>{{ $student->dob?->format('Y-m-d') ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">{{ __('certificates.show.conduct') }}</td>
                <td>{{ $conductText }}</td>
                <td class="label">{{ __('certificates.show.leaving_date') }}</td>
                <td>{{ $certificate->leaving_date?->format('Y-m-d') ?? '-' }}</td>
            </tr>
            @if ($certificate->remarks)
                <tr>
                    <td class="label">{{ __('certificates.show.remarks') }}</td>
                    <td colspan="3">{{ $certificate->remarks }}</td>
                </tr>
            @endif
        </table>

        @include('documents.signatures', ['signers' => [
            ['label' => __('certificates.show.prepared_by'), 'name' => $certificate->issuer?->name],
            ['label' => __('certificates.show.principal'), 'principal' => true],
        ]])
        <p class="verify" style="margin-top: 18px;">{{ __('documents.computer_generated', ['school' => $school?->name ?? 'KCAM', 'serial' => $certificate->serial_no]) }}</p>
        </div>
    </div>
</body>
</html>
