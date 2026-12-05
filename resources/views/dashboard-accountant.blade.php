<x-app-layout>
    <x-slot:title>
        {{ __('dashboard.title') }} | {{ $school?->name_bn ?? $school?->name ?? __('dashboard.fallback_school_name') }}
    </x-slot:title>

    <x-slot:header>
        @include('partials.dashboard-header', ['school' => $school, 'academicYear' => $academicYear])
    </x-slot:header>

    @include('partials.dashboard-quick-actions', ['actions' => [
        ['route' => 'fees.index', 'label' => __('dashboard.quick.fees'), 'icon' => true, 'dot' => 'bg-emerald-600', 'show' => config('kcam.modules.fees') && auth()->user()->can('collect-fees')],
        ['route' => 'accounts.index', 'label' => __('dashboard.accountant.open_accounts'), 'icon' => true, 'dot' => 'bg-blue-600', 'show' => config('kcam.modules.accounts') && auth()->user()->can('view-accounts')],
        ['route' => 'accounts.expenses', 'label' => __('dashboard.accountant.record_expense'), 'icon' => true, 'dot' => 'bg-amber-500', 'show' => config('kcam.modules.accounts') && auth()->user()->can('manage-expenses')],
        ['route' => 'accounts.cash-book', 'label' => __('dashboard.accountant.cash_book'), 'icon' => true, 'dot' => 'bg-slate-600', 'show' => config('kcam.modules.accounts') && auth()->user()->can('view-accounts')],
        ['route' => 'payroll.index', 'label' => __('dashboard.accountant.open_payroll'), 'icon' => true, 'dot' => 'bg-violet-600', 'show' => config('kcam.modules.payroll') && auth()->user()->can('manage-payroll')],
    ]])

    @php
        $netThisMonth = $collectedThisMonth - $expensesThisMonth;
        $collectionRate = $billedThisMonth > 0 ? min(100, round(($collectedThisMonth / $billedThisMonth) * 100, 1)) : null;
    @endphp

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 mb-6">
        <x-dashboard-figure
            :label="__('dashboard.accountant.collected_today')"
            :value="\App\Support\Helpers\LocaleFormat::taka($collectedToday)"
            :note="__('dashboard.accountant.payments_today', ['count' => \App\Support\Helpers\LocaleFormat::number($paymentsToday)])"
            tone="success"
            :href="config('kcam.modules.accounts') && auth()->user()->can('view-accounts') ? route('accounts.cash-book') : null"
        />

        <x-dashboard-figure
            :label="__('dashboard.accountant.collected_month')"
            :value="\App\Support\Helpers\LocaleFormat::taka($collectedThisMonth)"
            :note="$collectionRate !== null ? __('dashboard.owner.of_billed', ['collected' => \App\Support\Helpers\LocaleFormat::taka($collectedThisMonth), 'billed' => \App\Support\Helpers\LocaleFormat::taka($billedThisMonth)]) : __('dashboard.accountant.collected_month_note')"
            :progress="$collectionRate"
            tone="success"
            :href="config('kcam.modules.fees') && auth()->user()->can('collect-fees') ? route('fees.index') : null"
        />

        <x-dashboard-figure
            :label="__('dashboard.accountant.dues')"
            :value="\App\Support\Helpers\LocaleFormat::taka($outstandingDues)"
            :note="__('dashboard.accountant.dues_note')"
            :tone="$outstandingDues > 0 ? 'warning' : 'neutral'"
            :href="config('kcam.modules.fees') && auth()->user()->can('collect-fees') ? route('fees.index') : null"
        />

        <x-dashboard-figure
            :label="__('dashboard.accountant.expenses_month')"
            :value="\App\Support\Helpers\LocaleFormat::taka($expensesThisMonth)"
            :note="__('dashboard.accountant.expenses_month_note')"
            :href="config('kcam.modules.accounts') && auth()->user()->can('view-accounts') ? route('accounts.expenses') : null"
        />
    </div>

    <div class="mb-6 rounded-xl border border-slate-200 bg-white px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-2xs">
        <div>
            <p class="text-xs font-medium text-slate-500">{{ __('dashboard.accountant.net_this_month') }}</p>
            <p class="text-sm text-slate-600 mt-0.5">{{ __('dashboard.accountant.net_sub') }}</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="text-xl font-bold tabular-nums {{ $netThisMonth >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                {{ \App\Support\Helpers\LocaleFormat::taka($netThisMonth) }}
            </span>
            <x-badge :variant="$netThisMonth >= 0 ? 'success' : 'warning'">
                {{ $netThisMonth >= 0 ? __('dashboard.owner.surplus') : __('dashboard.owner.deficit') }}
            </x-badge>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-card :title="__('dashboard.accountant.recent_payments')">
            @if (config('kcam.modules.fees') && auth()->user()->can('collect-fees'))
                <x-slot:action>
                    <a href="{{ route('fees.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">
                        {{ __('dashboard.owner.view_all') }}
                    </a>
                </x-slot:action>
            @endif

            @if ($recentPayments->isEmpty())
                <x-empty-state :title="__('dashboard.payments.empty_title')" :description="__('dashboard.payments.empty_description')" />
            @else
                <x-table :headers="[__('dashboard.payments.student'), __('dashboard.payments.method'), __('dashboard.payments.amount'), __('dashboard.payments.time')]">
                    @foreach ($recentPayments as $payment)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $payment->invoice?->student?->name ?? __('dashboard.na') }}</td>
                            <td class="px-4 py-3"><x-badge variant="neutral">{{ $payment->method?->label() }}</x-badge></td>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900 tabular-nums">{{ \App\Support\Helpers\LocaleFormat::taka($payment->amount) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">{{ \App\Support\Helpers\LocaleFormat::date($payment->paid_at) }}</td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>

        <x-card :title="__('dashboard.accountant.recent_receipts')">
            @if (config('kcam.modules.accounts') && auth()->user()->can('view-accounts'))
                <x-slot:action>
                    <a href="{{ route('accounts.cash-book') }}" class="text-xs font-semibold text-emerald-700 hover:underline">
                        {{ __('dashboard.accountant.cash_book') }}
                    </a>
                </x-slot:action>
            @endif

            @if ($recentReceipts->isEmpty())
                <x-empty-state :title="__('dashboard.accountant.no_receipts')" />
            @else
                <x-table :headers="[__('dashboard.accountant.receipt_no'), __('dashboard.payments.student'), __('dashboard.payments.amount')]">
                    @foreach ($recentReceipts as $receipt)
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-700">{{ $receipt->serial_no }}</td>
                            <td class="px-4 py-3 text-slate-900">{{ $receipt->payment?->invoice?->student?->name ?? __('dashboard.na') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900 tabular-nums">{{ \App\Support\Helpers\LocaleFormat::taka($receipt->payment?->amount ?? 0) }}</td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>

        <x-card :title="__('dashboard.accountant.recent_expenses')" class="lg:col-span-2">
            @if (config('kcam.modules.accounts') && auth()->user()->can('view-accounts'))
                <x-slot:action>
                    <a href="{{ route('accounts.expenses') }}" class="text-xs font-semibold text-emerald-700 hover:underline">
                        {{ __('dashboard.owner.view_all') }}
                    </a>
                </x-slot:action>
            @endif

            @if ($recentExpenses->isEmpty())
                <x-empty-state :title="__('dashboard.accountant.no_expenses')" />
            @else
                <x-table :headers="[__('dashboard.accountant.expense_date'), __('dashboard.accountant.category'), __('dashboard.accountant.payee'), __('dashboard.payments.amount')]">
                    @foreach ($recentExpenses as $expense)
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">{{ \App\Support\Helpers\LocaleFormat::date($expense->spent_on) }}</td>
                            <td class="px-4 py-3 text-slate-900">{{ $expense->category?->label() ?? __('dashboard.na') }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $expense->payee ?: __('dashboard.na') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900 tabular-nums">{{ \App\Support\Helpers\LocaleFormat::taka($expense->amount) }}</td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>
    </div>
</x-app-layout>
