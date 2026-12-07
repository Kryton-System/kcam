@php
    use App\Support\Helpers\LocaleFormat;

    $bn = app()->isLocale('bn');
    $examName = $bn ? ($exam->name_bn ?: $exam->name) : $exam->name;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('routines.exam.title') }} | {{ $examName }}</title>
    @include('documents.styles')
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        .sheet { max-width: 186mm; margin: 0 auto; padding: 16px 0; }
        h2 { font-size: 13.5px; margin: 18px 0 6px; padding: 4px 10px; background: var(--brand); color: #fff; border-radius: 4px; display: inline-block; }
        table { width: 100%; border-collapse: collapse; font-size: 11.5px; }
        th, td { border: 1px solid var(--line); padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.04em; }
        .class-block { break-inside: avoid; page-break-inside: avoid; }
        .note { font-size: 10.5px; color: var(--muted); margin-top: 14px; }
    </style>
</head>
<body>
    @include('documents.toolbar')
    <div class="sheet">
        @include('documents.letterhead')
        <div class="doc-title"><span>{{ __('routines.exam.title') }} | {{ $examName }} {{ $exam->academicYear?->name }}</span></div>

        @forelse ($schedulesByClass as $papers)
            @php $class = $papers->first()->schoolClass; @endphp
            <div class="class-block">
                <h2>{{ $bn ? ($class?->name_bn ?: $class?->name) : $class?->name }}</h2>
                <table>
                    <tr><th>{{ __('routines.exam.date') }}</th><th>{{ __('routines.exam.day') }}</th><th>{{ __('routines.exam.subject') }}</th><th>{{ __('routines.exam.time') }}</th><th>{{ __('routines.exam.room') }}</th></tr>
                    @foreach ($papers as $paper)
                        <tr>
                            <td>{{ LocaleFormat::date($paper->exam_date) }}</td>
                            <td>{{ LocaleFormat::dayName($paper->exam_date) }}</td>
                            <td><strong>{{ $bn ? ($paper->subject?->name_bn ?: $paper->subject?->name) : $paper->subject?->name }}</strong></td>
                            <td>{{ \Carbon\Carbon::parse($paper->starts_at)->format('h:i A') }} - {{ \Carbon\Carbon::parse($paper->ends_at)->format('h:i A') }}</td>
                            <td>{{ $paper->room ?? '-' }}</td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @empty
            <p class="note">{{ __('routines.exam.empty') }}</p>
        @endforelse

        <p class="note">{{ __('routines.exam.print_note') }}</p>

        @include('documents.signatures', ['signers' => [
            ['label' => __('routines.exam.controller')],
            ['label' => __('routines.admit.principal'), 'principal' => true],
        ]])
    </div>
</body>
</html>
