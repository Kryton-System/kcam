@php
    use App\Support\Helpers\AmountInWords;
    use App\Support\Helpers\LocaleFormat;

    $staff = $payslip->staff;
    [$year, $month] = array_map('intval', explode('-', $payslip->month) + [1 => 1]);
    $monthLabel = LocaleFormat::monthName($month).' '.LocaleFormat::digits((string) $year);
    $serial = sprintf('PS-%s-%04d', str_replace('-', '', $payslip->month), $payslip->id);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('payroll.document.title') }} | {{ $staff->name }} | {{ $payslip->month }}</title>
    @include('documents.styles')
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        .sheet { position: relative; max-width: 186mm; margin: 0 auto; padding: 18px 22px; border: 1.5px solid var(--ink); border-radius: 6px; }
        .row2 { display: flex; justify-content: space-between; font-size: 12px; font-weight: 600; margin-bottom: 10px; }
        table.info, table.pay { width: 100%; border-collapse: collapse; font-size: 12px; }
        table.info td { border: 1px solid var(--line); padding: 6px 8px; }
        table.info td.k { background: var(--soft); color: var(--muted); font-weight: 600; width: 20%; }
        table.pay { margin-top: 14px; }
        table.pay th, table.pay td { border: 1px solid var(--line); padding: 7px 10px; }
        table.pay th { background: #f1f5f9; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; }
        table.pay .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        table.pay tr.total td { font-weight: 800; background: var(--soft); }
        .net { margin-top: 12px; display: flex; justify-content: space-between; align-items: center; border: 2px solid var(--brand); border-radius: 8px; padding: 10px 14px; background: #ecfdf5; }
        .net strong { font-size: 18px; }
        .words { font-size: 11px; font-style: italic; margin-top: 6px; }
        .stamp { position: absolute; top: 40%; left: 50%; transform: translate(-50%, -50%) rotate(-14deg); font-size: 52px; font-weight: 900; letter-spacing: 0.1em; border: 6px solid; border-radius: 12px; padding: 2px 22px; opacity: 0.1; pointer-events: none; }
    </style>
</head>
<body>
    @if (empty($isPdfExport))
        @include('documents.toolbar')
    @endif

    <div class="sheet">
        <div class="stamp" style="color: {{ $payslip->isPaid() ? '#047857' : '#b45309' }}">
            {{ $payslip->isPaid() ? __('payroll.show.paid') : __('payroll.show.pending') }}
        </div>

        @include('documents.letterhead')
        <div class="doc-title"><span>{{ __('payroll.document.title') }} | {{ $monthLabel }}</span></div>

        <div class="row2">
            <span>{{ __('payroll.document.serial') }}: <span style="font-family: monospace">{{ $serial }}</span></span>
            <span>{{ __('payroll.document.issued') }}: {{ LocaleFormat::date($payslip->paid_at ?? $payslip->created_at) }}</span>
        </div>

        <table class="info">
            <tr>
                <td class="k">{{ __('payroll.show.name') }}</td>
                <td>{{ $staff->name }}@if ($staff->name_bn) ({{ $staff->name_bn }})@endif</td>
                <td class="k">{{ __('payroll.document.staff_id') }}</td>
                <td style="font-family: monospace">{{ sprintf('EMP-%04d', $staff->id) }}</td>
            </tr>
            <tr>
                <td class="k">{{ __('payroll.show.designation') }}</td>
                <td>{{ $staff->designation }}</td>
                <td class="k">{{ __('payroll.document.joined') }}</td>
                <td>{{ $staff->joined_on ? LocaleFormat::date($staff->joined_on) : '-' }}</td>
            </tr>
            <tr>
                <td class="k">{{ __('payroll.show.mobile') }}</td>
                <td>{{ $staff->phone ? LocaleFormat::mobile($staff->phone) : '-' }}</td>
                <td class="k">{{ __('payroll.show.status') }}</td>
                <td>
                    @if ($payslip->isPaid())
                        {{ __('payroll.show.paid') }} | {{ LocaleFormat::date($payslip->paid_at) }}
                    @else
                        {{ __('payroll.show.pending') }}
                    @endif
                </td>
            </tr>
        </table>

        <table class="pay">
            <thead>
                <tr>
                    <th>{{ __('payroll.document.earnings') }}</th><th class="num">{{ __('payroll.document.amount') }}</th>
                    <th>{{ __('payroll.document.deductions') }}</th><th class="num">{{ __('payroll.document.amount') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ __('payroll.show.basic_salary') }}</td><td class="num">{{ LocaleFormat::taka($payslip->basic) }}</td>
                    <td>{{ __('payroll.show.deductions') }}</td><td class="num">{{ LocaleFormat::taka($payslip->deductions) }}</td>
                </tr>
                <tr>
                    <td></td><td></td>
                    <td>{{ __('payroll.show.advances') }}</td><td class="num">{{ LocaleFormat::taka($payslip->advances) }}</td>
                </tr>
                <tr class="total">
                    <td>{{ __('payroll.document.gross') }}</td><td class="num">{{ LocaleFormat::taka($payslip->basic) }}</td>
                    <td>{{ __('payroll.document.total_deductions') }}</td><td class="num">{{ LocaleFormat::taka($payslip->deductions + $payslip->advances) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="net">
            <span style="font-weight: 700;">{{ __('payroll.show.net_pay') }}</span>
            <strong>{{ LocaleFormat::taka($payslip->net) }}</strong>
        </div>
        <p class="words">{{ __('documents.receipt.in_words') }}: {{ AmountInWords::taka((int) $payslip->net) }}</p>

        @if ($payslip->notes)
            <p style="font-size: 11.5px; margin-top: 8px;">{{ __('payroll.show.notes') }}: {{ $payslip->notes }}</p>
        @endif

        @include('documents.signatures', ['signers' => [
            ['label' => __('payroll.show.receiver_signature'), 'name' => $staff->name],
            ['label' => __('payroll.document.principal'), 'principal' => true],
        ]])

        <p class="verify">{{ __('documents.computer_generated', ['school' => $school?->name ?? 'KCAM', 'serial' => $serial]) }}</p>
    </div>
</body>
</html>
