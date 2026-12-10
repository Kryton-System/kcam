<x-app-layout :title="__('certificates.title')">
    @php
        $studentName = app()->isLocale('bn') ? ($student->name_bn ?? $student->name) : $student->name;
        $classModel = $student->currentEnrollment?->schoolClass;
        $className = $classModel
            ? (app()->isLocale('bn') ? ($classModel->name_bn ?? $classModel->name) : $classModel->name)
            : __('certificates.student_page.class_none');
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-3">
            <div>
                <x-button :href="route('students.show', $student)" variant="secondary" size="sm">
                    &larr; {{ __('certificates.student_page.back') }}
                </x-button>
            </div>
            <div class="min-w-0">
                <h1 class="text-2xl font-bold text-slate-900 break-words">{{ $studentName }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ __('certificates.student_page.subheading') }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $student->student_code }} | {{ $className }}</p>
            </div>
        </div>

        @can('create-students')
            <x-card :title="__('certificates.student_page.issue_title')">
                <form method="POST" action="{{ route('certificates.store') }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @csrf
                    <input type="hidden" name="student_id" value="{{ $student->id }}">

                    <x-select name="type" :label="__('certificates.form.type')" required>
                        @foreach ($types as $certType)
                            <option value="{{ $certType->value }}" @selected(old('type', 'bonafide') === $certType->value)>
                                {{ __('certificates.types.'.$certType->value) }}
                            </option>
                        @endforeach
                    </x-select>

                    <x-input
                        name="issued_on"
                        type="date"
                        :label="__('certificates.form.issued_on')"
                        :value="old('issued_on', now()->toDateString())"
                        required
                    />

                    <x-input
                        name="leaving_date"
                        type="date"
                        :label="__('certificates.form.leaving_date')"
                        :value="old('leaving_date')"
                    />

                    <x-input
                        name="conduct"
                        :label="__('certificates.form.conduct')"
                        :placeholder="__('certificates.form.conduct_placeholder')"
                        :value="old('conduct', __('certificates.form.conduct_default'))"
                    />

                    <div class="md:col-span-2 lg:col-span-3">
                        <x-textarea name="remarks" :label="__('certificates.form.remarks')" rows="2">{{ old('remarks') }}</x-textarea>
                    </div>

                    <div class="md:col-span-2 lg:col-span-3 flex justify-end">
                        <x-button type="submit" variant="primary">
                            {{ __('certificates.form.submit') }}
                        </x-button>
                    </div>
                </form>
            </x-card>
        @endcan

        <x-card :title="__('certificates.student_page.list_title')">
            @if ($certificates->isEmpty())
                <x-empty-state
                    :title="__('certificates.list.empty_title')"
                    :description="__('certificates.list.empty_description')"
                />
            @else
                <x-table :headers="[
                    __('certificates.list.col_serial'),
                    __('certificates.list.col_type'),
                    __('certificates.list.col_issued'),
                    __('certificates.list.col_actions'),
                ]">
                    @foreach ($certificates as $certificate)
                        @php
                            $badgeVariant = match ($certificate->type->value) {
                                'transfer' => 'warning',
                                'merit' => 'success',
                                default => 'neutral',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-900">
                                {{ $certificate->serial_no }}
                            </td>
                            <td class="px-4 py-3">
                                <x-badge :variant="$badgeVariant">
                                    {{ __('certificates.types.'.$certificate->type->value) }}
                                </x-badge>
                            </td>
                            <td class="px-4 py-3 text-sm text-slate-700 tabular-nums">
                                {{ $certificate->issued_on ? \App\Support\Helpers\LocaleFormat::date($certificate->issued_on) : '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-button :href="route('certificates.show', $certificate)" variant="secondary" size="sm">
                                        {{ __('certificates.list.view') }}
                                    </x-button>
                                    <x-button :href="route('certificates.pdf', $certificate)" variant="primary" size="sm">
                                        {{ __('certificates.list.pdf') }}
                                    </x-button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>
    </div>
</x-app-layout>
