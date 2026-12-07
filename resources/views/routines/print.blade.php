@php
    $bn = app()->isLocale('bn');
    $days = __('routines.class.days');
    $label = fn ($model) => $model ? ($bn ? ($model->name_bn ?: $model->name) : $model->name) : '';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('routines.class.title') }} | {{ $label($section->schoolClass) }} {{ $label($section) }}</title>
    @include('documents.styles')
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        .sheet { max-width: 277mm; margin: 0 auto; padding: 14px 0; }
        table.grid { width: 100%; border-collapse: collapse; font-size: 11px; table-layout: fixed; }
        table.grid th, table.grid td { border: 1px solid #94a3b8; padding: 6px; vertical-align: top; text-align: center; }
        table.grid thead th { background: #f1f5f9; }
        table.grid th.day { background: #f1f5f9; width: 26mm; text-align: left; }
        .t { display: block; font-weight: 400; font-size: 9.5px; color: var(--muted); }
        .s { display: block; font-weight: 700; }
        .p { display: block; font-size: 9.5px; color: var(--muted); }
        .meta { text-align: center; font-size: 12px; margin-bottom: 10px; }
    </style>
</head>
<body>
    @include('documents.toolbar')
    <div class="sheet">
        @include('documents.letterhead')
        <div class="doc-title"><span>{{ __('routines.class.title') }}</span></div>
        <p class="meta"><strong>{{ $label($section->schoolClass) }} | {{ __('routines.class.section') }} {{ $label($section) }}</strong>@if ($year) | {{ __('routines.exam.year', ['year' => $year->name]) }}@endif</p>

        <table class="grid">
            <thead>
                <tr>
                    <th class="day">{{ __('routines.class.time') }}</th>
                    @foreach ($periods as $n => $time)
                        <th>{{ __('routines.class.period', ['n' => \App\Support\Helpers\LocaleFormat::digits($n)]) }}
                            @if ($time['starts_at'])<span class="t">{{ \Carbon\Carbon::parse($time['starts_at'])->format('h:i') }} - {{ \Carbon\Carbon::parse($time['ends_at'])->format('h:i') }}</span>@endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($days as $day => $dayName)
                    <tr>
                        <th class="day">{{ $dayName }}</th>
                        @foreach ($periods as $n => $time)
                            @php $cell = $cells->get($day)?->get($n); @endphp
                            <td>
                                @if ($cell)
                                    <span class="s">{{ $label($cell->subject) }}</span>
                                    @if ($cell->teacher)<span class="p">{{ $cell->teacher->name }}</span>@endif
                                @else
                                    -
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

        @include('documents.signatures', ['signers' => [
            ['label' => __('routines.class.class_teacher')],
            ['label' => __('routines.class.principal'), 'principal' => true],
        ]])
    </div>
</body>
</html>
