@php
    use App\Support\Enums\PaymentMethod;
@endphp

<x-app-layout>
    <x-slot:title>
        {{ __('fees.index.title') }} | {{ __('app.name') }}
    </x-slot:title>

    <x-slot:header>
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900 tracking-tight">{{ __('fees.index.heading') }}</h1>
            <p class="text-xs md:text-sm text-slate-500 mt-1">{{ __('fees.index.subheading') }}</p>
        </div>
    </x-slot:header>

    @if (session('receipt_url'))
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
            <span>{{ __('fees.index.receipt_ready') }}</span>
            <x-button :href="session('receipt_url')" target="_blank">{{ __('fees.index.print_receipt') }}</x-button>
        </div>
    @endif

    <x-card class="mb-6">
        <form method="GET" action="{{ route('fees.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <x-input name="search" aria-label="{{ __('fees.index.search_label') }}" :placeholder="__('fees.index.search_placeholder')" :value="request('search')" />

            <x-select name="status" aria-label="{{ __('fees.index.status_label') }}" :selected="$status">
                <option value="unpaid" @selected($status === 'unpaid')>{{ __('fees.index.status_unpaid') }}</option>
                <option value="paid" @selected($status === 'paid')>{{ __('fees.index.status_paid') }}</option>
                <option value="all" @selected($status === 'all')>{{ __('fees.index.status_all') }}</option>
            </x-select>

            <x-button type="submit" variant="secondary">{{ __('fees.index.filter') }}</x-button>
        </form>
    </x-card>

    <x-card class="mb-6">
        @if ($invoices->isEmpty())
            <x-empty-state :title="__('fees.index.empty_title')" :description="__('fees.index.empty_description')" />
        @else
            <x-table :headers="[__('fees.index.col_student'), __('fees.index.col_month'), __('fees.index.col_total'), __('fees.index.col_paid'), __('fees.index.col_due'), __('fees.index.col_collect')]">
                @foreach ($invoices as $invoice)
                    <tr class="align-top">
                        <td class="px-4 py-3 font-semibold text-slate-900">
                            <div>{{ $invoice->student->name_bn ?? $invoice->student->name }}</div>
                            <div class="text-[11px] text-slate-400 font-mono">{{ $invoice->student->student_code }}</div>
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $invoice->month }}</td>
                        <td class="px-4 py-3">{{ \App\Support\Helpers\LocaleFormat::taka($invoice->total, true) }}</td>
                        <td class="px-4 py-3">{{ \App\Support\Helpers\LocaleFormat::taka($invoice->paid, true) }}</td>
                        <td class="px-4 py-3 font-semibold text-red-700">{{ \App\Support\Helpers\LocaleFormat::taka($invoice->due, true) }}</td>
                        <td class="px-4 py-3">
                            @if ($invoice->due > 0 && $invoice->status !== 'cancelled')
                                @php($isFailedRow = (string) old('invoice_id') === (string) $invoice->id)
                                <form method="POST" action="{{ route('fees.collect', $invoice) }}" class="flex flex-wrap gap-2 items-center" x-data="{ busy: false }" @submit="busy = true">
                                    @csrf
                                    <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
                                    <input type="hidden" name="client_uuid" value="{{ \Illuminate\Support\Str::uuid() }}">
                                    <input
                                        type="text"
                                        inputmode="decimal"
                                        name="amount"
                                        value="{{ $isFailedRow ? old('amount') : \App\Support\Money::toTaka($invoice->due) }}"
                                        class="w-28 min-h-[40px] rounded-lg border border-slate-300 px-2 py-2 text-base sm:text-sm focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500"
                                        aria-label="{{ __('fees.index.amount') }}"
                                        @if ($isFailedRow && $errors->has('amount')) aria-invalid="true" aria-describedby="amount-error-{{ $invoice->id }}" @endif
                                    >
                                    <select
                                        name="method"
                                        class="min-h-[40px] rounded-lg border border-slate-300 bg-white px-2 py-2 text-base sm:text-sm focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500"
                                        aria-label="{{ __('fees.index.method') }}"
                                        @if ($isFailedRow && $errors->has('method')) aria-invalid="true" aria-describedby="method-error-{{ $invoice->id }}" @endif
                                    >
                                        @foreach (PaymentMethod::cases() as $method)
                                            <option value="{{ $method->value }}" @selected($isFailedRow && old('method') === $method->value)>{{ $method->label() }}</option>
                                        @endforeach
                                    </select>
                                    <x-button type="submit" variant="primary" size="sm" x-bind:disabled="busy">{{ __('fees.index.collect') }}</x-button>
                                    @if ($isFailedRow)
                                        @error('amount')
                                            <p id="amount-error-{{ $invoice->id }}" class="w-full text-sm text-red-600">{{ $message }}</p>
                                        @enderror
                                        @error('method')
                                            <p id="method-error-{{ $invoice->id }}" class="w-full text-sm text-red-600">{{ $message }}</p>
                                        @enderror
                                    @endif
                                </form>
                            @else
                                <x-badge variant="success">{{ __('fees.index.paid_badge') }}</x-badge>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>

            @if (! old('invoice_id'))
                @error('amount')
                    <p class="text-sm text-red-600 mt-3">{{ $message }}</p>
                @enderror
                @error('method')
                    <p class="text-sm text-red-600 mt-3">{{ $message }}</p>
                @enderror
            @endif

            <div class="mt-4">{{ $invoices->links() }}</div>
        @endif
    </x-card>

    <x-card :title="__('fees.index.recent_receipts')">
        @forelse ($recentReceipts as $receipt)
            <div class="py-2 flex items-start gap-3 text-sm border-b border-slate-100 last:border-0">
                <a href="{{ route('fees.receipts.show', $receipt) }}" target="_blank" class="shrink-0 font-mono text-emerald-700 font-semibold hover:underline">{{ $receipt->serial_no }}</a>
                <span class="min-w-0 flex-1 break-words">{{ $receipt->payment->invoice->student->name_bn ?? $receipt->payment->invoice->student->name }}</span>
                <span class="shrink-0 whitespace-nowrap font-semibold">{{ \App\Support\Helpers\LocaleFormat::taka($receipt->payment->amount, true) }}</span>
            </div>
        @empty
            <p class="text-sm text-slate-500">{{ __('fees.index.no_receipts') }}</p>
        @endforelse
    </x-card>
</x-app-layout>
