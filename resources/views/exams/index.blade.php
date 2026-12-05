<x-app-layout>
    <x-slot:title>
        {{ __('exams.index.title') }}
    </x-slot:title>

    <x-slot:header>
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900 tracking-tight">{{ __('exams.index.heading') }}</h1>
            <p class="text-xs md:text-sm text-slate-500 mt-1">{{ __('exams.index.subheading') }}</p>
        </div>
    </x-slot:header>

    @can('manage-exams')
        <x-card :title="__('exams.create.title')" class="mb-6">
            <form method="POST" action="{{ route('exams.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                @csrf
                <x-input
                    name="name"
                    :label="__('exams.create.name')"
                    :placeholder="__('exams.create.name_placeholder')"
                    :value="old('name')"
                    required
                />
                <x-input
                    name="name_bn"
                    :label="__('exams.create.name_bn')"
                    :placeholder="__('exams.create.name_bn_placeholder')"
                    :value="old('name_bn')"
                />
                <x-input
                    name="starts_on"
                    type="date"
                    :label="__('exams.create.starts_on')"
                    :value="old('starts_on', now()->toDateString())"
                    required
                />
                <div class="flex gap-2 items-end">
                    <div class="flex-1">
                        <x-input
                            name="ends_on"
                            type="date"
                            :label="__('exams.create.ends_on')"
                            :value="old('ends_on', now()->addDays(7)->toDateString())"
                            required
                        />
                    </div>
                    <x-button type="submit" variant="primary">{{ __('exams.create.submit') }}</x-button>
                </div>
            </form>
        </x-card>
    @endcan

    <x-card>
        @if ($exams->isEmpty())
            <x-empty-state :title="__('exams.index.empty_title')" :description="__('exams.index.empty_description')" />
        @else
            <x-table :headers="[__('exams.index.col_exam'), __('exams.index.col_start'), __('exams.index.col_end'), __('exams.index.col_marks_count'), __('exams.index.col_result'), '']">
                @foreach ($exams as $exam)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 font-semibold text-slate-900">
                            <a href="{{ route('exams.show', $exam) }}" class="hover:text-emerald-700 hover:underline">
                                {{ app()->isLocale('bn') ? ($exam->name_bn ?? $exam->name) : $exam->name }}
                            </a>
                        </td>
                        <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ $exam->starts_on ? \App\Support\Helpers\LocaleFormat::date($exam->starts_on) : '-' }}</td>
                        <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ $exam->ends_on ? \App\Support\Helpers\LocaleFormat::date($exam->ends_on) : '-' }}</td>
                        <td class="px-4 py-3 text-slate-700 tabular-nums">{{ \App\Support\Helpers\LocaleFormat::number((int) ($exam->marks_count ?? 0)) }}</td>
                        <td class="px-4 py-3">
                            @if ($exam->published_at)
                                <x-badge variant="success">{{ __('exams.index.published') }}</x-badge>
                            @else
                                <x-badge variant="warning">{{ __('exams.index.unpublished') }}</x-badge>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                            <a href="{{ route('exams.show', $exam) }}" class="text-emerald-700 font-medium hover:underline text-sm">{{ __('exams.index.view_results') }}</a>
                            @can('enter-marks')
                                @unless ($exam->published_at)
                                    <a href="{{ route('exams.marks.edit', $exam) }}" class="text-slate-700 font-medium hover:underline text-sm">{{ __('exams.index.enter_marks') }}</a>
                                @endunless
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-card>
</x-app-layout>
