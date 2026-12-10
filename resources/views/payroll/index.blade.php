@php
    use App\Support\Money;
@endphp

<x-app-layout>
    <x-slot:title>
        {{ __('payroll.index.title') }} | {{ __('app.name') }}
    </x-slot:title>

    <x-slot:header>
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900 tracking-tight">{{ __('payroll.index.heading') }}</h1>
            <p class="text-xs md:text-sm text-slate-500 mt-1">{{ __('payroll.index.subheading') }}</p>
        </div>

        <div>
            <x-button :href="route('staff.index')" variant="secondary">{{ __('payroll.index.staff') }}</x-button>
        </div>
    </x-slot:header>

    <x-card class="mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <form method="GET" action="{{ route('payroll.index') }}" class="flex gap-2 items-end">
                <x-input name="month" type="month" :label="__('payroll.index.month')" :value="$month" />
                <x-button type="submit" variant="secondary">{{ __('payroll.index.view') }}</x-button>
            </form>

            <form method="POST" action="{{ route('payroll.generate') }}" class="flex gap-2 items-end sm:justify-end">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}">
                <x-button type="submit">{{ __('payroll.index.generate') }}</x-button>
            </form>
        </div>

        <p class="text-sm text-slate-600 mt-4">
            {{ __('payroll.index.total_net') }}: <strong>{{ \App\Support\Helpers\LocaleFormat::taka($totals['net'], true) }}</strong>
            | {{ __('payroll.index.paid_total') }}: <strong>{{ \App\Support\Helpers\LocaleFormat::taka($totals['paid'], true) }}</strong>
        </p>
    </x-card>

    <x-card class="mb-6">
        @if ($payslips->isEmpty())
            <x-empty-state :title="__('payroll.index.empty_title')" :description="__('payroll.index.empty_description')" />
        @else
            <x-table :headers="[__('payroll.index.staff'), __('payroll.index.col_basic'), __('payroll.index.col_deductions'), __('payroll.index.col_advances'), __('payroll.index.col_net'), __('payroll.index.col_status'), __('payroll.index.col_actions')]">
                @foreach ($payslips as $payslip)
                    <tr class="align-top">
                        <td class="px-4 py-3 font-semibold text-slate-900">
                            <div>{{ $payslip->staff->name_bn ?: $payslip->staff->name }}</div>
                            <div class="text-[11px] text-slate-400">{{ $payslip->staff->designation }}</div>
                        </td>
                        <td class="px-4 py-3">{{ \App\Support\Helpers\LocaleFormat::taka($payslip->basic, true) }}</td>
                        @if ($payslip->isPaid())
                            <td class="px-4 py-3">{{ \App\Support\Helpers\LocaleFormat::taka($payslip->deductions, true) }}</td>
                            <td class="px-4 py-3">{{ \App\Support\Helpers\LocaleFormat::taka($payslip->advances, true) }}</td>
                            <td class="px-4 py-3 font-semibold">{{ \App\Support\Helpers\LocaleFormat::taka($payslip->net, true) }}</td>
                            <td class="px-4 py-3 text-emerald-700 font-semibold">{{ __('payroll.index.paid') }}</td>
                            <td class="px-4 py-3"><x-button :href="route('payroll.show', $payslip)" variant="outline" size="sm" aria-label="{{ __('payroll.index.payslip') }}: {{ $payslip->staff->name_bn ?: $payslip->staff->name }}">{{ __('payroll.index.payslip') }}</x-button></td>
                        @else
                            <td class="px-4 py-3" colspan="2" data-label="">
                                <form method="POST" action="{{ route('payroll.update', $payslip) }}" class="flex flex-wrap gap-2 items-end">
                                    @csrf
                                    @method('PUT')
                                    <label class="flex flex-col text-[11px] text-slate-500">{{ __('payroll.index.col_deductions') }}<input type="text" inputmode="decimal" name="deductions" value="{{ Money::toTaka($payslip->deductions) }}" class="w-24 rounded-lg border border-slate-300 px-2 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"></label>
                                    <label class="flex flex-col text-[11px] text-slate-500">{{ __('payroll.index.col_advances') }}<input type="text" inputmode="decimal" name="advances" value="{{ Money::toTaka($payslip->advances) }}" class="w-24 rounded-lg border border-slate-300 px-2 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"></label>
                                    <x-button type="submit" variant="secondary" size="sm">{{ __('payroll.index.update') }}</x-button>
                                </form>
                            </td>
                            <td class="px-4 py-3 font-semibold" data-label="{{ __('payroll.index.col_net') }}">{{ \App\Support\Helpers\LocaleFormat::taka($payslip->net, true) }}</td>
                            <td class="px-4 py-3 text-amber-700 font-semibold" data-label="{{ __('payroll.index.col_status') }}">{{ __('payroll.index.pending') }}</td>
                            <td class="px-4 py-3" data-label="{{ __('payroll.index.col_actions') }}">
                                <div class="flex flex-wrap gap-2 items-center">
                                    <form
                                        method="POST"
                                        action="{{ route('payroll.pay', $payslip) }}"
                                        x-data="{ busy: false }"
                                        x-on:submit="if (! confirm(@js(__('payroll.index.confirm_pay', ['name' => $payslip->staff->name_bn ?: $payslip->staff->name, 'amount' => \App\Support\Helpers\LocaleFormat::taka($payslip->net, true)])))) { $event.preventDefault(); } else { busy = true; }"
                                    >
                                        @csrf
                                        <x-button type="submit" size="sm" x-bind:disabled="busy">{{ __('payroll.index.mark_paid') }}</x-button>
                                    </form>
                                    <x-button :href="route('payroll.show', $payslip)" variant="outline" size="sm" aria-label="{{ __('payroll.index.payslip') }}: {{ $payslip->staff->name_bn ?: $payslip->staff->name }}">{{ __('payroll.index.payslip') }}</x-button>
                                </div>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-card>
</x-app-layout>
