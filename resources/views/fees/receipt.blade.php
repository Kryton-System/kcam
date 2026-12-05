@php
    use App\Support\Helpers\AmountInWords;
    use App\Support\Helpers\LocaleFormat;

    $enrollment = $student->currentEnrollment;
    $class = $enrollment?->schoolClass;
    $classLabel = $class ? ($class->name.($enrollment->section ? ' ('.$enrollment->section->name.')' : '')) : '-';
    $isPaid = $balance === 0;
    $monthLabel = $invoice->month && preg_match('/^\d{4}-\d{2}$/', $invoice->month)
        ? LocaleFormat::monthName((int) substr($invoice->month, 5, 2)).' '.LocaleFormat::digits(substr($invoice->month, 0, 4))
        : ($invoice->month ?? '-');
    $paidAt = $payment->paid_at ?? $receipt->created_at;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('documents.receipt.title') }} | {{ $receipt->serial_no }}</title>
    @include('documents.styles')
    <style>
        @page { size: A4 portrait; margin: 8mm; }
        .page { max-width: 194mm; margin: 0 auto; padding: 6mm 0; }
        .copy { position: relative; border: 1.5px solid var(--ink); border-radius: 6px; padding: 12px 16px; height: 136mm; overflow: hidden; }
        .copy + .cut { border-top: 1.5px dashed #94a3b8; margin: 4mm 0; position: relative; }
        .copy-tag { position: absolute; top: 10px; right: 12px; font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: var(--muted); border: 1px solid var(--line); padding: 2px 8px; border-radius: 4px; }
        .copy .lh { padding-bottom: 6px; margin-bottom: 8px; }
        .copy .lh-logo, .copy .lh-mark, .copy .lh-spacer { width: 48px; height: 48px; font-size: 20px; }
        .copy .lh-name { font-size: 17px; }
        .copy .lh-name-bn { font-size: 13px; }
        .copy .doc-title { margin-bottom: 8px; }
        .row2 { display: flex; justify-content: space-between; font-size: 11.5px; font-weight: 600; margin-bottom: 6px; }
        table.info { width: 100%; border-collapse: collapse; font-size: 11px; margin-bottom: 8px; }
        table.info td { padding: 3px 6px; border: 1px solid var(--line); }
        table.info td.k { background: var(--soft); color: var(--muted); width: 17%; font-weight: 600; }
        table.items { width: 100%; border-collapse: collapse; font-size: 11px; }
        table.items th, table.items td { border: 1px solid var(--line); padding: 4px 8px; }
        table.items th { background: #f1f5f9; text-align: left; font-size: 10.5px; }
        table.items .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        table.items tr.strong td { font-weight: 800; background: var(--soft); }
        .words { font-size: 10.5px; margin: 6px 0; font-style: italic; }
        .foot { position: absolute; left: 16px; right: 16px; bottom: 10px; display: flex; justify-content: space-between; align-items: flex-end; font-size: 10.5px; }
        .sig { width: 150px; border-top: 1px solid var(--muted); padding-top: 3px; text-align: center; font-weight: 600; }
        .stamp { position: absolute; top: 46%; left: 50%; transform: translate(-50%, -50%) rotate(-14deg); font-size: 44px; font-weight: 900; letter-spacing: 0.1em; border: 5px solid; border-radius: 10px; padding: 2px 18px; opacity: 0.13; pointer-events: none; }
        .stamp.paid { color: #047857; }
        .stamp.part { color: #b45309; }
    </style>
</head>
<body>
    @include('documents.toolbar')

    <div class="page">
        @foreach (['office_copy', 'guardian_copy'] as $copy)
            <div class="copy">
                <span class="copy-tag">{{ __('documents.receipt.'.$copy) }}</span>
                <div class="stamp {{ $isPaid ? 'paid' : 'part' }}">{{ $isPaid ? __('documents.receipt.paid_stamp') : __('documents.receipt.partial_stamp') }}</div>

                @include('documents.letterhead')
                <div class="doc-title"><span>{{ __('documents.receipt.title') }}</span></div>

                <div class="row2">
                    <span>{{ __('documents.receipt.serial') }}: <span style="font-family: monospace">{{ $receipt->serial_no }}</span></span>
                    <span>{{ __('documents.receipt.date') }}: {{ LocaleFormat::date($paidAt) }} {{ $paidAt?->format('h:i A') }}</span>
                </div>

                <table class="info">
                    <tr>
                        <td class="k">{{ __('documents.receipt.student') }}</td>
                        <td>{{ $student->name }}@if ($student->name_bn) ({{ $student->name_bn }})@endif</td>
                        <td class="k">{{ __('documents.receipt.student_id') }}</td>
                        <td style="font-family: monospace">{{ $student->student_code }}</td>
                    </tr>
                    <tr>
                        <td class="k">{{ __('documents.receipt.class') }}</td>
                        <td>{{ $classLabel }} | {{ __('documents.receipt.roll') }}: {{ $enrollment?->roll_no ?? '-' }}</td>
                        <td class="k">{{ __('documents.receipt.month') }}</td>
                        <td>{{ $monthLabel }}</td>
                    </tr>
                    <tr>
                        <td class="k">{{ __('documents.receipt.guardian') }}</td>
                        <td>{{ $student->primaryGuardian?->name ?? '-' }}@if ($student->primaryGuardian?->mobile) | {{ LocaleFormat::mobile($student->primaryGuardian->mobile) }}@endif</td>
                        <td class="k">{{ __('documents.receipt.method') }}</td>
                        <td>{{ $payment->method?->label() }}@if ($payment->gateway_txn_id) | {{ $payment->gateway_txn_id }}@endif</td>
                    </tr>
                </table>

                <table class="items">
                    <thead>
                        <tr><th>{{ __('documents.receipt.col_head') }}</th><th class="num">{{ __('documents.receipt.col_amount') }}</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($invoice->items as $item)
                            <tr>
                                <td>{{ $item->feeHead?->name }}@if ($item->feeHead?->name_bn) | {{ $item->feeHead->name_bn }}@endif</td>
                                <td class="num">{{ LocaleFormat::taka($item->amount) }}</td>
                            </tr>
                        @endforeach
                        <tr><td>{{ __('documents.receipt.invoice_total') }}</td><td class="num">{{ LocaleFormat::taka($invoice->total) }}</td></tr>
                        @if ($paidBefore > 0)
                            <tr><td>{{ __('documents.receipt.paid_before') }}</td><td class="num">{{ LocaleFormat::taka($paidBefore) }}</td></tr>
                        @endif
                        <tr class="strong"><td>{{ __('documents.receipt.received') }}</td><td class="num">{{ LocaleFormat::taka($payment->amount) }}</td></tr>
                        <tr><td>{{ __('documents.receipt.balance') }}</td><td class="num">{{ LocaleFormat::taka($balance) }}</td></tr>
                    </tbody>
                </table>

                <p class="words">{{ __('documents.receipt.in_words') }}: {{ AmountInWords::taka((int) $payment->amount) }}</p>

                <div class="foot">
                    <div class="sig">{{ __('documents.receipt.sig_guardian') }}</div>
                    <div style="text-align: center; color: var(--muted); font-size: 9.5px;">
                        {{ __('documents.receipt.collected_by') }}: {{ $payment->collector?->name ?? '-' }}
                    </div>
                    <div class="sig">{{ __('documents.receipt.sig_accounts') }}</div>
                </div>
            </div>
            @if ($loop->first)
                <div class="cut"></div>
            @endif
        @endforeach
    </div>
</body>
</html>
