<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 w-full">
    <div>
        <h1 class="text-xl md:text-2xl font-bold text-slate-900 tracking-tight">
            {{ __('dashboard.welcome', ['name' => auth()->user()->name]) }}
        </h1>
        <p class="text-sm text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-1">
            <span class="font-medium text-slate-700">{{ (app()->isLocale('bn') ? ($school?->name_bn ?: $school?->name) : $school?->name) ?: __('dashboard.fallback_school_name') }}</span>
            @if ($academicYear)
                <span class="hidden sm:inline" aria-hidden="true">|</span>
                <span>{{ __('dashboard.academic_year') }}: {{ \App\Support\Helpers\LocaleFormat::digits($academicYear->name) }}</span>
            @endif
        </p>
    </div>

    <div class="flex items-center gap-2 text-xs text-slate-600 self-start sm:self-auto">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200/80 px-2.5 py-1 font-medium text-emerald-800">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
            {{ \App\Support\Helpers\LocaleFormat::dayName(now()) }}
        </span>
        <span class="rounded-full bg-white border border-slate-200 px-2.5 py-1 font-medium text-slate-700">
            {{ \App\Support\Helpers\LocaleFormat::date(now()) }}
        </span>
    </div>
</div>
