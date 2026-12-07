<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $exam->name }} | {{ $selectedClass->name }}</title>
    @include('documents.styles')
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: 'Inter', 'Kalpurush', 'Hind Siliguri', 'DejaVu Sans', sans-serif; color: #0f172a; font-size: 11px; margin: 0; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { margin: 0; font-size: 18px; }
        .header p { margin: 3px 0 0; color: #475569; font-size: 11px; }
        .meta { display: flex; justify-content: space-between; margin-bottom: 10px; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
        th { background: #f1f5f9; font-weight: 700; font-size: 10px; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .signatures { display: flex; justify-content: space-between; margin-top: 36px; font-size: 11px; }
        .sig { width: 180px; border-top: 1px solid #475569; padding-top: 4px; text-align: center; }
    </style>
</head>
<body>
    @if (empty($isPdfExport))
        @include('documents.toolbar')
    @endif
    @include('documents.letterhead')
    <div class="doc-title"><span>{{ app()->isLocale('bn') ? ($exam->name_bn ?? $exam->name) : $exam->name }} | {{ __('exams.show.title') }}</span></div>

    <div class="meta">
        <span>{{ __('exams.show.class_filter') }}: {{ app()->isLocale('bn') ? ($selectedClass->name_bn ?? $selectedClass->name) : $selectedClass->name }}</span>
        <span>{{ __('exams.transcript.academic_year') }}: {{ $exam->academicYear?->name ?? '-' }}</span>
    </div>

    <table>
        <thead>
            <tr>
                <th>{{ __('exams.show.col_roll') }}</th>
                <th>{{ __('exams.show.col_student') }}</th>
                @foreach ($tabulation['subjects'] as $sub)
                    <th class="num">{{ app()->isLocale('bn') ? ($sub->name_bn ?? $sub->name) : $sub->name }} ({{ $sub->full_marks }})</th>
                @endforeach
                <th class="num">{{ __('exams.show.col_total') }}</th>
                <th class="num">{{ __('exams.show.col_gpa') }}</th>
                <th>{{ __('exams.show.col_grade') }}</th>
                <th class="num">{{ __('exams.show.col_rank') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($tabulation['rows'] as $row)
                @php
                    $enrollment = $row['enrollment'];
                    $student = $enrollment->student;
                @endphp
                <tr>
                    <td>{{ $enrollment->roll_no ?? '-' }}</td>
                    <td>{{ app()->isLocale('bn') ? ($student->name_bn ?? $student->name) : $student->name }}</td>
                    @foreach ($tabulation['subjects'] as $sub)
                        @php $cell = $row['subject_marks'][$sub->id] ?? ['marks' => null, 'grade' => null]; @endphp
                        <td class="num">
                            {{ $cell['marks'] !== null ? rtrim(rtrim((string) $cell['marks'], '0'), '.').' ('.$cell['grade'].')' : '-' }}
                        </td>
                    @endforeach
                    <td class="num">{{ $row['graded_subjects'] > 0 ? $row['total_obtained'].'/'.$row['total_full'] : '-' }}</td>
                    <td class="num">{{ $row['gpa'] !== null ? number_format($row['gpa'], 2) : '-' }}</td>
                    <td>{{ $row['grade'] ?? '-' }}</td>
                    <td class="num">{{ $row['rank'] !== null ? '#'.$row['rank'] : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @include('documents.signatures', ['signers' => [
            ['label' => __('exams.transcript.sig_teacher')],
            ['label' => __('exams.transcript.sig_controller')],
            ['label' => __('exams.transcript.sig_principal'), 'principal' => true],
        ]])
</body>
</html>
