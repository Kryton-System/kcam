<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('exams.transcript.heading') }} | {{ $student->name }}</title>
    @include('documents.styles')
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        body { font-family: 'Inter', 'Kalpurush', 'Hind Siliguri', 'DejaVu Sans', sans-serif; color: #0f172a; font-size: 11.5px; margin: 0; }
        .sheet { border: 1.5px solid #0f172a; padding: 18px 20px; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 14px; }
        .header h1 { margin: 0; font-size: 20px; }
        .header p { margin: 3px 0 0; font-size: 11px; color: #475569; }
        .title { margin-top: 8px !important; font-size: 13px !important; font-weight: 700; color: #065f46 !important; text-transform: uppercase; letter-spacing: 0.05em; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; background: #f8fafc; }
        .meta td { border: 1px solid #cbd5e1; padding: 6px 8px; font-size: 11px; }
        .meta strong { color: #334155; }
        .exam-title { font-size: 13px; font-weight: 700; margin: 14px 0 6px; padding-bottom: 4px; border-bottom: 1px solid #cbd5e1; }
        table.marks { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.marks th, table.marks td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        table.marks th { background: #f1f5f9; font-size: 10.5px; font-weight: 700; }
        .num { text-align: right !important; }
        .summary { background: #f8fafc; border: 1px solid #cbd5e1; padding: 7px 10px; font-size: 11px; margin-bottom: 12px; }
        .scale { font-size: 9.5px; color: #475569; border-top: 1px solid #e2e8f0; padding-top: 8px; margin-top: 14px; }
        .signatures { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 44px; font-size: 11px; }
        .sig { width: 150px; border-top: 1px solid #475569; padding-top: 4px; text-align: center; }
    </style>
</head>
<body>
    @if (empty($isPdfExport))
        @include('documents.toolbar')
    @endif
    <div class="sheet">
        @include('documents.letterhead')
        <div class="doc-title"><span>{{ __('exams.transcript.heading') }}</span></div>

        <table class="meta">
            <tr>
                <td><strong>{{ __('exams.transcript.student_name') }}:</strong> {{ app()->isLocale('bn') ? ($student->name_bn ?? $student->name) : $student->name }}</td>
                <td><strong>{{ __('exams.transcript.student_id') }}:</strong> {{ $student->student_code }}</td>
                <td><strong>{{ __('exams.transcript.academic_year') }}:</strong> {{ $academicYear?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td><strong>{{ __('exams.transcript.class_section') }}:</strong> {{ $enrollment?->schoolClass?->name ?? '-' }}@if ($enrollment?->section) - {{ $enrollment->section->name }} @endif</td>
                <td><strong>{{ __('exams.transcript.roll_no') }}:</strong> {{ $enrollment?->roll_no ?? '-' }}</td>
                <td><strong>{{ __('exams.transcript.guardian') }}:</strong> {{ $student->primaryGuardian?->name ?? '-' }}</td>
            </tr>
        </table>

        @foreach ($examReports as $report)
            <div class="exam-title">{{ app()->isLocale('bn') ? ($report['exam']->name_bn ?? $report['exam']->name) : $report['exam']->name }}</div>
            <table class="marks">
                <thead>
                    <tr>
                        <th>{{ __('exams.transcript.col_subject') }}</th>
                        <th class="num">{{ __('exams.transcript.col_full') }}</th>
                        <th class="num">{{ __('exams.transcript.col_pass') }}</th>
                        <th class="num">{{ __('exams.transcript.col_obtained') }}</th>
                        <th>{{ __('exams.transcript.col_grade') }}</th>
                        <th class="num">{{ __('exams.transcript.col_gp') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['subjects'] as $sub)
                        <tr>
                            <td>{{ $sub['name'] }}</td>
                            <td class="num">{{ $sub['full_marks'] }}</td>
                            <td class="num">{{ $sub['pass_marks'] }}</td>
                            <td class="num">{{ $sub['obtained'] !== null ? rtrim(rtrim((string) $sub['obtained'], '0'), '.') : '-' }}</td>
                            <td>{{ $sub['grade'] ?? '-' }}</td>
                            <td class="num">{{ $sub['gp'] !== null ? number_format($sub['gp'], 2) : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="summary">
                <strong>{{ __('exams.transcript.exam_total') }}:</strong> {{ $report['total_obtained'] }} / {{ $report['total_full'] }} ({{ $report['percentage'] }}%) |
                <strong>{{ __('exams.transcript.exam_gpa') }}:</strong> {{ $report['gpa'] !== null ? number_format($report['gpa'], 2) : '-' }} |
                <strong>{{ __('exams.transcript.exam_grade') }}:</strong> {{ $report['grade'] ?? '-' }} |
                <strong>{{ __('exams.transcript.exam_rank') }}:</strong> {{ $report['rank'] !== null ? '#'.$report['rank'].' / '.$report['class_size'] : '-' }}
            </div>
        @endforeach

        @if ($cumulative['exams_count'] > 1)
            <div class="summary">
                <strong>{{ __('exams.transcript.cumulative_heading') }}:</strong>
                {{ $cumulative['total_obtained'] }} / {{ $cumulative['total_full'] }} ({{ $cumulative['percentage'] }}%) |
                <strong>{{ __('exams.transcript.cumulative_gpa') }}:</strong> {{ $cumulative['gpa'] !== null ? number_format($cumulative['gpa'], 2) : '-' }} |
                <strong>{{ __('exams.transcript.exam_grade') }}:</strong> {{ $cumulative['grade'] ?? '-' }}
            </div>
        @endif

        <p class="scale">{{ __('exams.transcript.grading_scale') }}</p>

        <div class="signatures">
            <div class="sig">{{ __('exams.transcript.sig_teacher') }}</div>
            <div class="seal">{{ __('documents.seal') }}</div>
            <div class="sig">{{ __('exams.transcript.sig_controller') }}</div>
            <div class="sig">{{ __('exams.transcript.sig_principal') }}</div>
        </div>
    </div>
</body>
</html>
