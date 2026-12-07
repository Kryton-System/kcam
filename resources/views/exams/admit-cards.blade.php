@php
    use App\Support\Helpers\LocaleFormat;

    $bn = app()->isLocale('bn');
    $examName = $bn ? ($exam->name_bn ?: $exam->name) : $exam->name;
    $className = $bn ? ($schoolClass->name_bn ?: $schoolClass->name) : $schoolClass->name;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('routines.admit.title') }} | {{ $examName }} | {{ $className }}</title>
    @include('documents.styles')
    <style>
        @page { size: A4 portrait; margin: 8mm; }
        .page { max-width: 194mm; margin: 0 auto; padding: 4mm 0; }
        .card { position: relative; height: 136mm; border: 2px solid var(--brand); border-radius: 8px; padding: 10px 14px; overflow: hidden; break-inside: avoid; page-break-inside: avoid; }
        .card::before { content: ''; position: absolute; inset: 4px; border: 1px solid var(--brand); border-radius: 5px; pointer-events: none; }
        .card + .card { margin-top: 6mm; }
        .card:nth-of-type(2n) { page-break-after: always; break-after: page; }
        .card .lh { padding-bottom: 5px; margin-bottom: 6px; gap: 10px; }
        .card .lh-logo, .card .lh-mark, .card .lh-spacer { width: 44px; height: 44px; font-size: 18px; }
        .card .lh-name { font-size: 16px; }
        .card .lh-name-bn { font-size: 12.5px; }
        .card .lh-meta { font-size: 9.5px; }
        .banner { display: flex; justify-content: center; align-items: center; gap: 10px; margin-bottom: 7px; }
        .banner .doc-title { margin: 0; }
        .banner .doc-title span { background: var(--brand); color: #fff; border-color: var(--brand); font-size: 12px; }
        .exam-name { text-align: center; font-size: 11.5px; font-weight: 700; margin-bottom: 7px; }
        .body { display: flex; gap: 12px; }
        .photo { width: 27mm; height: 33mm; border: 1px solid var(--line); border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 9px; color: #94a3b8; flex-shrink: 0; overflow: hidden; background: var(--soft); }
        .photo img { width: 100%; height: 100%; object-fit: cover; }
        table.info { flex: 1; border-collapse: collapse; font-size: 11px; align-self: flex-start; }
        table.info td { border: 1px solid var(--line); padding: 3.5px 7px; }
        table.info td.k { background: var(--soft); color: var(--muted); font-weight: 600; width: 23%; white-space: nowrap; }
        table.papers { width: 100%; border-collapse: collapse; font-size: 10px; margin-top: 7px; }
        table.papers th, table.papers td { border: 1px solid var(--line); padding: 2.5px 6px; text-align: left; }
        table.papers th { background: #f1f5f9; }
        .rules { margin: 5px 0 0; padding-left: 14px; font-size: 9px; color: var(--muted); }
        .card .sign-row { position: absolute; left: 14px; right: 14px; bottom: 8px; margin: 0; }
        .card .sign-ink { height: 30px; }
        .card .sign-img { max-height: 30px; }
        .card .sign-box { flex-basis: 150px; }
        .empty { max-width: 600px; margin: 60px auto; text-align: center; font-family: sans-serif; color: var(--muted); }
    </style>
</head>
<body>
    @include('documents.toolbar')

    @if ($enrollments->isEmpty())
        <p class="empty">{{ __('routines.admit.none') }}</p>
    @endif

    <div class="page">
        @foreach ($enrollments as $enrollment)
            @php
                $student = $enrollment->student;
                $photo = $student->photoDataUri();
                $section = $enrollment->section;
            @endphp
            <div class="card">
                @include('documents.letterhead')
                <div class="banner"><div class="doc-title"><span>{{ __('routines.admit.title') }}</span></div></div>
                <p class="exam-name">{{ $examName }} | {{ __('routines.exam.year', ['year' => $exam->academicYear?->name]) }}</p>

                <div class="body">
                    <div class="photo">
                        @if ($photo)
                            <img src="{{ $photo }}" alt="">
                        @else
                            {{ __('routines.admit.photo') }}
                        @endif
                    </div>
                    <table class="info">
                        <tr><td class="k">{{ __('routines.admit.name') }}</td><td colspan="3"><strong>{{ $student->name }}</strong>@if ($student->name_bn) ({{ $student->name_bn }})@endif</td></tr>
                        <tr>
                            <td class="k">{{ __('routines.admit.student_id') }}</td><td style="font-family: monospace">{{ $student->student_code }}</td>
                            <td class="k">{{ __('routines.admit.roll') }}</td><td><strong style="font-size: 13px;">{{ LocaleFormat::digits((string) ($enrollment->roll_no ?? '-')) }}</strong></td>
                        </tr>
                        <tr>
                            <td class="k">{{ __('routines.admit.class') }}</td><td>{{ $className }}</td>
                            <td class="k">{{ __('routines.admit.section') }}</td><td>{{ $section ? ($bn ? ($section->name_bn ?: $section->name) : $section->name) : '-' }}</td>
                        </tr>
                        <tr><td class="k">{{ __('routines.admit.guardian') }}</td><td colspan="3">{{ $student->primaryGuardian?->name ?? '-' }}@if ($student->primaryGuardian?->mobile) | {{ LocaleFormat::mobile($student->primaryGuardian->mobile) }}@endif</td></tr>
                    </table>
                </div>

                @if ($papers->isNotEmpty())
                    <table class="papers">
                        <tr><th>{{ __('routines.exam.date') }}</th><th>{{ __('routines.exam.day') }}</th><th>{{ __('routines.exam.subject') }}</th><th>{{ __('routines.exam.time') }}</th></tr>
                        @foreach ($papers->take(8) as $paper)
                            <tr>
                                <td>{{ LocaleFormat::date($paper->exam_date) }}</td>
                                <td>{{ LocaleFormat::dayName($paper->exam_date) }}</td>
                                <td>{{ $bn ? ($paper->subject?->name_bn ?: $paper->subject?->name) : $paper->subject?->name }}</td>
                                <td>{{ \Carbon\Carbon::parse($paper->starts_at)->format('h:i A') }} - {{ \Carbon\Carbon::parse($paper->ends_at)->format('h:i A') }}</td>
                            </tr>
                        @endforeach
                    </table>
                @else
                    <ol class="rules">
                        @foreach (__('routines.admit.rules') as $rule)
                            <li>{{ $rule }}</li>
                        @endforeach
                    </ol>
                @endif

                @include('documents.signatures', ['sealSize' => 62, 'signers' => [
                    ['label' => __('routines.admit.class_teacher')],
                    ['label' => __('routines.admit.principal'), 'principal' => true],
                ]])
            </div>
        @endforeach
    </div>
</body>
</html>
