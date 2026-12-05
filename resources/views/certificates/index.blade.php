<x-app-layout :title="__('certificates.title')">
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ __('certificates.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ __('certificates.subheading') }}</p>
            </div>
        </div>

        @can('create-students')
            <x-card :title="__('certificates.form.title')">
                <form method="POST" action="{{ route('certificates.store') }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @csrf

                    <x-select name="student_id" :label="__('certificates.form.student')" required>
                        <option value="">{{ __('certificates.form.select_student') }}</option>
                        @foreach ($students as $student)
                            @php
                                $classLabel = $student->currentEnrollment?->schoolClass
                                    ? (app()->isLocale('bn')
                                        ? ($student->currentEnrollment->schoolClass->name_bn ?? $student->currentEnrollment->schoolClass->name)
                                        : $student->currentEnrollment->schoolClass->name)
                                    : '-';
                                $studentName = app()->isLocale('bn') ? ($student->name_bn ?? $student->name) : $student->name;
                            @endphp
                            <option value="{{ $student->id }}" @selected((int) old('student_id', $selectedStudentId) === $student->id)>
                                {{ $studentName }} ({{ $student->student_code }} | {{ $classLabel }})
                            </option>
                        @endforeach
                    </x-select>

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
                        :value="old('conduct', 'Good')"
                    />

                    <div class="md:col-span-2 lg:col-span-3">
                        <x-textarea
                            name="remarks"
                            :label="__('certificates.form.remarks')"
                            rows="2"
                        >{{ old('remarks') }}</x-textarea>
                    </div>

                    <div class="md:col-span-2 lg:col-span-3 flex justify-end">
                        <x-button type="submit" variant="primary">
                            {{ __('certificates.form.submit') }}
                        </x-button>
                    </div>
                </form>
            </x-card>
        @endcan

        <x-card>
            <form method="GET" action="{{ route('certificates.index') }}" class="flex flex-col sm:flex-row gap-3 mb-5">
                <div class="flex-1">
                    <x-input
                        name="search"
                        :placeholder="__('certificates.filters.search')"
                        :value="$search"
                    />
                </div>
                <div class="w-full sm:w-64">
                    <x-select name="type">
                        <option value="">{{ __('certificates.filters.all_types') }}</option>
                        @foreach ($types as $certType)
                            <option value="{{ $certType->value }}" @selected($selectedType === $certType->value)>
                                {{ __('certificates.types.'.$certType->value) }}
                            </option>
                        @endforeach
                    </x-select>
                </div>
                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="secondary">
                        {{ __('certificates.filters.filter') }}
                    </x-button>
                    @if ($search !== '' || ($selectedType !== null && $selectedType !== ''))
                        <x-button :href="route('certificates.index')" variant="secondary">
                            {{ __('certificates.filters.reset') }}
                        </x-button>
                    @endif
                </div>
            </form>

            @if ($certificates->isEmpty())
                <x-empty-state
                    :title="__('certificates.list.empty_title')"
                    :description="__('certificates.list.empty_description')"
                />
            @else
                <x-table :headers="[
                    __('certificates.list.col_serial'),
                    __('certificates.list.col_student'),
                    __('certificates.list.col_type'),
                    __('certificates.list.col_issued'),
                    __('certificates.list.col_actions'),
                ]">
                    @foreach ($certificates as $certificate)
                        @php
                            $student = $certificate->student;
                            $studentName = app()->isLocale('bn') ? ($student->name_bn ?? $student->name) : $student->name;
                            $classModel = $student->currentEnrollment?->schoolClass;
                            $className = $classModel
                                ? (app()->isLocale('bn') ? ($classModel->name_bn ?? $classModel->name) : $classModel->name)
                                : '-';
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
                                <div class="font-medium text-slate-900">{{ $studentName }}</div>
                                <div class="text-xs text-slate-500">{{ $student->student_code }} | {{ $className }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <x-badge :variant="$badgeVariant">
                                    {{ __('certificates.types.'.$certificate->type->value) }}
                                </x-badge>
                            </td>
                            <td class="px-4 py-3 text-sm text-slate-700 tabular-nums">
                                {{ $certificate->issued_on?->format('Y-m-d') ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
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

                <div class="mt-4">
                    {{ $certificates->links() }}
                </div>
            @endif
        </x-card>
    </div>
</x-app-layout>
