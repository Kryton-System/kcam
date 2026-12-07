@php
@endphp

<x-app-layout>
    <x-slot:title>
        {{ __('payroll.show.title') }} | {{ __('app.name') }}
    </x-slot:title>

    <x-slot:header>
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900 tracking-tight">{{ __('payroll.show.heading') }}</h1>
            <p class="text-xs md:text-sm text-slate-500 mt-1">{{ $payslip->month }}</p>
        </div>

        <div class="flex gap-2 print:hidden">
            <x-button :href="route('payroll.index', ['month' => $payslip->month])" variant="secondary">← {{ __('payroll.show.back') }}</x-button>
            <x-button :href="route('payroll.document', [$payslip, 'print' => 1])" target="_blank">{{ __('payroll.show.print') }}</x-button>
        </div>
    </x-slot:header>

    <div class="mx-auto max-w-[860px] rounded-xl bg-slate-200/70 p-3 sm:p-5 shadow-inner">
        <iframe src="{{ route('payroll.document', [$payslip, 'embed' => 1]) }}" title="{{ __('payroll.document.preview') }}"
                class="block w-full bg-white shadow-xl" style="aspect-ratio: 210 / 230;" loading="lazy"></iframe>
    </div>
</x-app-layout>
