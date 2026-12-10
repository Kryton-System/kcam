<x-app-layout>
    <x-slot:title>
        {{ __('dashboard.title') }} | {{ (app()->isLocale('bn') ? ($school?->name_bn ?: $school?->name) : $school?->name) ?: __('dashboard.fallback_school_name') }}
    </x-slot:title>

    <x-slot:header>
        @include('partials.dashboard-header', ['school' => $school, 'academicYear' => $academicYear])
    </x-slot:header>

    @include('partials.dashboard-quick-actions', ['actions' => [
        ['route' => 'attendance.index', 'label' => __('dashboard.quick.attendance'), 'icon' => true, 'dot' => 'bg-emerald-600', 'show' => config('kcam.modules.attendance') && auth()->user()->can('take-attendance')],
        ['route' => 'fees.index', 'label' => __('dashboard.quick.fees'), 'icon' => true, 'dot' => 'bg-blue-600', 'show' => config('kcam.modules.fees') && auth()->user()->can('collect-fees')],
        ['route' => 'students.create', 'label' => __('dashboard.quick.admission'), 'icon' => true, 'dot' => 'bg-violet-600', 'show' => config('kcam.modules.students') && auth()->user()->can('create-students')],
        ['route' => 'notices.index', 'label' => __('dashboard.quick.notices'), 'icon' => true, 'dot' => 'bg-amber-500', 'show' => config('kcam.modules.notices') && auth()->user()->can('view-notices')],
        ['route' => 'users.create', 'label' => __('dashboard.quick.add_user'), 'icon' => true, 'dot' => 'bg-sky-600', 'show' => auth()->user()->can('manage-users')],
        ['route' => 'settings.edit', 'label' => __('dashboard.quick.settings'), 'icon' => true, 'dot' => 'bg-slate-500', 'show' => auth()->user()->can('manage-school')],
    ]])

    @php
        $collectionRate = $billedThisMonth > 0 ? min(100, round(($collectedThisMonth / $billedThisMonth) * 100, 1)) : null;
        $netBalance = $collectedThisMonth - $expensesThisMonth;
        $unmarkedToday = max(0, $activeStudents - $attendance['marked']);
        $attendanceDenom = max(1, $activeStudents > 0 ? $activeStudents : $attendance['marked']);
    @endphp

    {{-- Top KPI Row --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 mb-6">
        <x-dashboard-figure
            :label="__('dashboard.owner.total')"
            :value="\App\Support\Helpers\LocaleFormat::number($totalStudents)"
            :note="__('dashboard.owner.active_inactive', ['active' => \App\Support\Helpers\LocaleFormat::number($activeStudents), 'inactive' => \App\Support\Helpers\LocaleFormat::number($totalStudents - $activeStudents)])"
            :href="config('kcam.modules.students') && auth()->user()->can('view-students') ? route('students.index') : null"
        />

        <x-dashboard-figure
            :label="__('dashboard.owner.attendance_today')"
            :value="\App\Support\Helpers\LocaleFormat::number($attendance['present']).' / '.\App\Support\Helpers\LocaleFormat::number($attendance['marked'])"
            :note="$attendance['marked'] > 0 ? __('dashboard.owner.present_rate', ['rate' => \App\Support\Helpers\LocaleFormat::number($attendance['rate'], 1)]) : __('dashboard.owner.not_marked')"
            :progress="$attendance['marked'] > 0 ? $attendance['rate'] : 0"
            tone="success"
            :href="config('kcam.modules.attendance') && auth()->user()->can('take-attendance') ? route('attendance.index') : null"
        />

        <x-dashboard-figure
            :label="__('dashboard.owner.collected_month')"
            :value="\App\Support\Helpers\LocaleFormat::taka($collectedThisMonth)"
            :note="$collectionRate !== null ? __('dashboard.owner.of_billed', ['collected' => \App\Support\Helpers\LocaleFormat::taka($collectedThisMonth), 'billed' => \App\Support\Helpers\LocaleFormat::taka($billedThisMonth)]) : __('dashboard.owner.collected_note')"
            :progress="$collectionRate"
            tone="success"
            :href="config('kcam.modules.fees') && auth()->user()->can('collect-fees') ? route('fees.index') : null"
        />

        <x-dashboard-figure
            :label="__('dashboard.owner.dues')"
            :value="\App\Support\Helpers\LocaleFormat::taka($outstandingDues)"
            :note="__('dashboard.owner.dues_note')"
            :tone="$outstandingDues > 0 ? 'warning' : 'neutral'"
            :href="config('kcam.modules.fees') && auth()->user()->can('collect-fees') ? route('fees.index') : null"
        />
    </div>

    {{-- Financial Position & Attendance Breakdown --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <x-card
            :title="__('dashboard.owner.cash_flow_title')"
            :subtitle="__('dashboard.owner.cash_flow_sub', ['month' => \App\Support\Helpers\LocaleFormat::monthName((int) now()->format('n'))])"
            class="lg:col-span-2"
        >
            @if (config('kcam.modules.accounts') && auth()->user()->can('view-accounts'))
                <x-slot:action>
                    <a href="{{ route('accounts.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">
                        {{ __('dashboard.owner.view_accounts') }}
                    </a>
                </x-slot:action>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="rounded-lg bg-emerald-50/70 border border-emerald-200/70 px-4 py-3">
                    <p class="text-xs font-medium text-emerald-800">{{ __('dashboard.owner.collected_month') }}</p>
                    <p class="mt-1 text-lg font-bold text-emerald-900 tabular-nums">{{ \App\Support\Helpers\LocaleFormat::taka($collectedThisMonth) }}</p>
                </div>

                <div class="rounded-lg bg-slate-50 border border-slate-200/80 px-4 py-3">
                    <p class="text-xs font-medium text-slate-600">{{ __('dashboard.owner.expenses_month') }}</p>
                    <p class="mt-1 text-lg font-bold text-slate-900 tabular-nums">{{ \App\Support\Helpers\LocaleFormat::taka($expensesThisMonth) }}</p>
                </div>

                <div class="rounded-lg {{ $netBalance >= 0 ? 'bg-slate-900 text-white' : 'bg-rose-50 border border-rose-200 text-rose-900' }} px-4 py-3">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-medium {{ $netBalance >= 0 ? 'text-slate-300' : 'text-rose-700' }}">{{ __('dashboard.owner.net_balance') }}</p>
                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full {{ $netBalance >= 0 ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-200 text-rose-800' }}">
                            {{ $netBalance >= 0 ? __('dashboard.owner.surplus') : __('dashboard.owner.deficit') }}
                        </span>
                    </div>
                    <p class="mt-1 text-lg font-bold tabular-nums">{{ \App\Support\Helpers\LocaleFormat::taka($netBalance) }}</p>
                </div>
            </div>

            @if ($collectionRate !== null)
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="font-medium text-slate-600">{{ __('dashboard.owner.collection_progress') }}</span>
                        <span class="font-semibold text-slate-900 tabular-nums">{{ \App\Support\Helpers\LocaleFormat::number($collectionRate, 1) }}%</span>
                    </div>
                    <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full bg-emerald-600" style="width: {{ $collectionRate }}%"></div>
                    </div>
                </div>
            @endif
        </x-card>

        <x-card :title="__('dashboard.owner.attendance_breakdown')">
            @if (config('kcam.modules.attendance') && auth()->user()->can('take-attendance'))
                <x-slot:action>
                    <a href="{{ route('attendance.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">
                        {{ __('dashboard.quick.attendance') }}
                    </a>
                </x-slot:action>
            @endif

            <div class="h-2.5 w-full rounded-full bg-slate-100 overflow-hidden flex mb-4">
                @if ($attendance['present'] > 0)
                    <div class="bg-emerald-600 h-full" style="width: {{ round(($attendance['present'] / $attendanceDenom) * 100, 1) }}%"></div>
                @endif
                @if ($attendance['late'] > 0)
                    <div class="bg-amber-400 h-full" style="width: {{ round(($attendance['late'] / $attendanceDenom) * 100, 1) }}%"></div>
                @endif
                @if ($attendance['excused'] > 0)
                    <div class="bg-sky-500 h-full" style="width: {{ round(($attendance['excused'] / $attendanceDenom) * 100, 1) }}%"></div>
                @endif
                @if ($attendance['absent'] > 0)
                    <div class="bg-rose-500 h-full" style="width: {{ round(($attendance['absent'] / $attendanceDenom) * 100, 1) }}%"></div>
                @endif
            </div>

            <div class="grid grid-cols-2 gap-2.5 text-xs">
                <div class="flex items-center gap-2 text-slate-700">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-600 shrink-0"></span>
                    <span>{{ __('dashboard.owner.present_count', ['count' => \App\Support\Helpers\LocaleFormat::number($attendance['present'])]) }}</span>
                </div>
                <div class="flex items-center gap-2 text-slate-700">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500 shrink-0"></span>
                    <span>{{ __('dashboard.owner.absent_count', ['count' => \App\Support\Helpers\LocaleFormat::number($attendance['absent'])]) }}</span>
                </div>
                <div class="flex items-center gap-2 text-slate-700">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-400 shrink-0"></span>
                    <span>{{ __('dashboard.owner.late_count', ['count' => \App\Support\Helpers\LocaleFormat::number($attendance['late'])]) }}</span>
                </div>
                <div class="flex items-center gap-2 text-slate-700">
                    <span class="w-2.5 h-2.5 rounded-full bg-sky-500 shrink-0"></span>
                    <span>{{ __('dashboard.owner.excused_count', ['count' => \App\Support\Helpers\LocaleFormat::number($attendance['excused'])]) }}</span>
                </div>
            </div>

            @if ($unmarkedToday > 0)
                <p class="mt-3 pt-3 border-t border-slate-100 text-xs text-slate-500">
                    {{ __('dashboard.owner.unmarked_count', ['count' => \App\Support\Helpers\LocaleFormat::number($unmarkedToday)]) }}
                </p>
            @endif
        </x-card>
    </div>

    @include('partials.dashboard-charts', ['charts' => $charts])

    {{-- Module-Aware Operations Snapshot --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-card :title="__('dashboard.owner.staff')">
            <div class="flex items-baseline justify-between gap-2">
                <p class="text-2xl font-bold text-slate-900 tabular-nums">
                    {{ \App\Support\Helpers\LocaleFormat::number($staffActive) }}
                    <span class="text-sm font-normal text-slate-500">/ {{ \App\Support\Helpers\LocaleFormat::number($staffTotal) }}</span>
                </p>
                @if (config('kcam.modules.payroll') && auth()->user()->can('manage-staff'))
                    <a href="{{ route('staff.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">{{ __('dashboard.owner.manage_staff') }}</a>
                @endif
            </div>
            <p class="text-xs text-slate-500 mt-1">{{ __('dashboard.owner.staff_note') }}</p>
        </x-card>

        @if (config('kcam.modules.payroll') && auth()->user()->can('manage-payroll'))
            <x-card :title="__('dashboard.owner.payroll_pending')">
                <div class="flex items-baseline justify-between gap-2">
                    <p class="text-2xl font-bold text-slate-900 tabular-nums">{{ \App\Support\Helpers\LocaleFormat::number($pendingPayslips) }}</p>
                    <a href="{{ route('payroll.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">{{ __('dashboard.owner.open_payroll') }}</a>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    {{ $pendingPayslips > 0 ? __('dashboard.owner.payroll_pending_note', ['count' => \App\Support\Helpers\LocaleFormat::number($pendingPayslips)]) : __('dashboard.owner.payroll_all_paid') }}
                </p>
            </x-card>
        @endif

        @if (config('kcam.modules.inventory') && auth()->user()->can('manage-inventory'))
            <x-card :title="__('dashboard.owner.inventory_alerts')">
                <div class="flex items-baseline justify-between gap-2">
                    <p class="text-2xl font-bold {{ $lowStockCount > 0 ? 'text-amber-600' : 'text-slate-900' }} tabular-nums">
                        {{ \App\Support\Helpers\LocaleFormat::number($lowStockCount) }}
                    </p>
                    <a href="{{ route('inventory.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">{{ __('dashboard.owner.open_inventory') }}</a>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    {{ $lowStockCount > 0 ? __('dashboard.owner.inventory_low_note', ['count' => \App\Support\Helpers\LocaleFormat::number($lowStockCount)]) : __('dashboard.owner.inventory_healthy') }}
                </p>
            </x-card>
        @endif

        @if (config('kcam.modules.transport') && auth()->user()->can('view-transport'))
            <x-card :title="__('dashboard.owner.transport_title')">
                <div class="flex items-baseline justify-between gap-2">
                    <p class="text-2xl font-bold text-slate-900 tabular-nums">{{ \App\Support\Helpers\LocaleFormat::number($transportRiders) }}</p>
                    <a href="{{ route('transport.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">{{ __('dashboard.owner.open_transport') }}</a>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    {{ __('dashboard.owner.transport_note', ['riders' => \App\Support\Helpers\LocaleFormat::number($transportRiders), 'routes' => \App\Support\Helpers\LocaleFormat::number($transportRoutes)]) }}
                </p>
            </x-card>
        @endif
    </div>

    {{-- Activity & Schedule Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2">
            <x-card :title="__('dashboard.owner.recent_transactions')">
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
                    <x-table :headers="[__('dashboard.payments.student'), __('dashboard.accountant.receipt_no'), __('dashboard.payments.amount'), __('dashboard.payments.method'), __('dashboard.payments.time')]">
                        @foreach ($recentPayments as $payment)
                            @php
                                $student = $payment->invoice?->student;
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-medium text-slate-900">
                                    @if ($student && config('kcam.modules.students') && auth()->user()->can('view-students'))
                                        <a href="{{ route('students.show', $student) }}" class="hover:text-emerald-700 hover:underline">
                                            {{ $student->name }}
                                        </a>
                                    @else
                                        {{ $student?->name ?? __('dashboard.na') }}
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-700">{{ $payment->receipt?->serial_no ?? __('dashboard.na') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900 tabular-nums">{{ \App\Support\Helpers\LocaleFormat::taka($payment->amount) }}</td>
                                <td class="px-4 py-3"><x-badge variant="neutral">{{ $payment->method?->label() }}</x-badge></td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">{{ \App\Support\Helpers\LocaleFormat::date($payment->paid_at) }}</td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </x-card>
        </div>

        <div class="space-y-6">
            <x-card :title="__('dashboard.owner.upcoming_exams')">
                @if (config('kcam.modules.exams') && auth()->user()->can('view-exams'))
                    <x-slot:action>
                        <a href="{{ route('exams.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">
                            {{ __('dashboard.owner.view_exams') }}
                        </a>
                    </x-slot:action>
                @endif

                @if ($upcomingExams->isEmpty())
                    <x-empty-state :title="__('dashboard.owner.no_exams')" />
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($upcomingExams as $exam)
                            <li class="py-2.5 flex items-center justify-between gap-3">
                                <span class="text-sm font-medium text-slate-900">{{ app()->isLocale('bn') ? ($exam->name_bn ?: $exam->name) : $exam->name }}</span>
                                <span class="text-xs text-slate-500 whitespace-nowrap">{{ \App\Support\Helpers\LocaleFormat::date($exam->starts_on) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <x-card :title="__('dashboard.notices.title')">
                @if (config('kcam.modules.notices') && auth()->user()->can('view-notices'))
                    <x-slot:action>
                        <a href="{{ route('notices.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">
                            {{ __('dashboard.owner.view_notices') }}
                        </a>
                    </x-slot:action>
                @endif

                @if ($recentNotices->isEmpty())
                    <x-empty-state :title="__('dashboard.notices.empty_title')" :description="__('dashboard.notices.empty_description')" />
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($recentNotices as $notice)
                            <li class="py-2.5">
                                <p class="text-sm font-medium text-slate-900">{{ app()->isLocale('bn') ? ($notice->title_bn ?: $notice->title) : $notice->title }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $notice->sent_at ? \App\Support\Helpers\LocaleFormat::date($notice->sent_at) : __('dashboard.new') }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>
    </div>
</x-app-layout>
