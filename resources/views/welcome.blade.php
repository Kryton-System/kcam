<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ __('app.name') }} | {{ __('home.title') }}</title>

    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#16a34a">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 font-sans antialiased selection:bg-emerald-100 selection:text-emerald-900">
    @php
        $registrationOpen = config('kcam.mode') !== 'single' && Route::has('register');
    @endphp

    <!-- Top Navigation -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" aria-label="{{ __('app.name') }}" class="flex items-center gap-3 shrink-0 focus-visible:outline-2 focus-visible:outline-emerald-600 rounded-lg">
                <div class="w-9 h-9 rounded-xl bg-emerald-600 flex items-center justify-center text-white font-extrabold text-lg shadow-xs">
                    K
                </div>
                <div class="leading-tight">
                    <span class="block text-base font-bold tracking-tight text-slate-900">{{ __('app.name') }}</span>
                    <span class="hidden sm:block text-[11px] font-medium text-slate-500">{{ __('app.tagline') }}</span>
                </div>
            </a>

            <nav class="hidden lg:flex items-center gap-7 text-sm font-medium text-slate-600" aria-label="{{ __('home.nav.label') }}">
                <a href="{{ route('features') }}" class="hover:text-emerald-700 transition-colors font-semibold text-emerald-700">{{ __('features.nav') }}</a>
                <a href="#comparison" class="hover:text-emerald-700 transition-colors">{{ __('home.nav.comparison') }}</a>
                <a href="#modules" class="hover:text-emerald-700 transition-colors">{{ __('home.nav.modules') }}</a>
                <a href="#onboarding" class="hover:text-emerald-700 transition-colors">{{ __('home.nav.onboarding') }}</a>
                <a href="#faq" class="hover:text-emerald-700 transition-colors">{{ __('home.nav.faq') }}</a>
            </nav>

            <div class="flex items-center gap-2 sm:gap-3">
                <x-language-switcher />

                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition-colors">
                        {{ __('home.nav.dashboard') }}
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg {{ $registrationOpen ? 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-50' : 'bg-emerald-600 text-white hover:bg-emerald-700' }} text-sm font-semibold transition-colors">
                        {{ __('home.nav.login') }}
                    </a>

                    @if ($registrationOpen)
                        <a href="{{ route('register') }}" class="hidden sm:inline-flex items-center justify-center px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition-colors">
                            {{ __('home.nav.register') }}
                        </a>
                    @endif
                @endauth
            </div>
        </div>
    </header>

    <main>
        <!-- Hero: Value Proposition + Hero Illustration -->
        <section class="relative overflow-hidden bg-gradient-to-b from-white via-white to-slate-50 border-b border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 lg:py-20">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                    <div class="lg:col-span-6 space-y-6">
                        <p class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                            {{ __('home.hero.badge') }}
                        </p>

                        <h1 class="text-3xl sm:text-4xl lg:text-[3.1rem] font-extrabold text-slate-900 tracking-[-0.025em] leading-[1.1] max-w-[19ch]">
                            {{ __('home.hero.heading') }}
                        </h1>

                        <p class="text-base sm:text-lg text-slate-600 leading-relaxed max-w-[56ch]">
                            {{ __('home.hero.subheading') }}
                        </p>

                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            @auth
                                <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition-colors shadow-xs">
                                    {{ __('home.hero.cta_dashboard') }}
                                </a>
                            @elseif ($registrationOpen)
                                <a href="{{ route('register') }}" class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition-colors shadow-xs">
                                    {{ __('home.hero.cta_register') }}
                                </a>
                                <a href="#modules" class="inline-flex items-center justify-center px-6 py-3 rounded-xl border border-slate-300 bg-white text-slate-800 text-sm font-semibold hover:bg-slate-50 transition-colors">
                                    {{ __('home.hero.cta_secondary') }}
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition-colors shadow-xs">
                                    {{ __('home.hero.cta_primary') }}
                                </a>
                                <a href="#modules" class="inline-flex items-center justify-center px-6 py-3 rounded-xl border border-slate-300 bg-white text-slate-800 text-sm font-semibold hover:bg-slate-50 transition-colors">
                                    {{ __('home.hero.cta_secondary') }}
                                </a>
                            @endauth
                        </div>

                        <div class="pt-3 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-medium text-slate-600">
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                {{ __('home.hero.trust_1') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                {{ __('home.hero.trust_2') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                {{ __('home.hero.trust_3') }}
                            </span>
                        </div>
                    </div>

                    <!-- Hero Visual Showcase -->
                    <div class="lg:col-span-6">
                        <div class="relative lg:pr-16 lg:pb-10">
                            <figure class="rounded-2xl border border-slate-200/90 bg-white shadow-xl shadow-slate-300/50 overflow-hidden">
                                <div class="flex items-center gap-1.5 px-4 py-2.5 bg-slate-100 border-b border-slate-200">
                                    <span class="w-2.5 h-2.5 rounded-full bg-red-300"></span><span class="w-2.5 h-2.5 rounded-full bg-amber-300"></span><span class="w-2.5 h-2.5 rounded-full bg-emerald-300"></span>
                                    <span class="ml-3 flex-1 truncate rounded-md bg-white border border-slate-200 px-3 py-0.5 text-[11px] text-slate-500">kcam.app/dashboard</span>
                                </div>
                                <img src="{{ asset('images/features/dashboards.webp') }}" alt="{{ __('home.hero.image_alt') }}" width="1200" height="720" loading="eager" class="w-full h-auto">
                            </figure>
                            <div class="hidden sm:block absolute -bottom-4 -right-2 w-[189px] h-[390px] pointer-events-none">
                                <x-phone-frame :src="asset('images/features/platform.webp')" :alt="__('features.shot_mobile')" class="origin-top-left scale-[0.7]" />
                            </div>
                            <p class="mt-3 text-xs text-slate-500">{{ __('home.hero.image_caption') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Interactive Role Workspace Preview -->
        <section class="py-12 sm:py-16 bg-slate-50 border-b border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-7 shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                        <div>
                            <h2 class="text-lg sm:text-xl font-bold text-slate-900">{{ __('home.preview.title') }}</h2>
                            <p class="text-xs text-slate-500 mt-0.5">{{ __('home.preview.sample_badge') }}</p>
                        </div>

                        <div class="inline-flex rounded-lg bg-slate-100 border border-slate-200 p-1" role="tablist" aria-label="{{ __('home.preview.title') }}">
                            @foreach (['owner', 'teacher', 'accountant'] as $roleKey)
                                <button
                                    type="button"
                                    role="tab"
                                    id="role-tab-{{ $roleKey }}"
                                    aria-controls="role-panel-{{ $roleKey }}"
                                    data-role-tab="{{ $roleKey }}"
                                    aria-selected="{{ $roleKey === 'owner' ? 'true' : 'false' }}"
                                    class="inline-flex items-center min-h-10 px-3.5 py-2 rounded-md text-xs font-semibold transition-colors cursor-pointer {{ $roleKey === 'owner' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900' }}"
                                >
                                    {{ __('home.preview.tabs.'.$roleKey) }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    @foreach (['owner', 'teacher', 'accountant'] as $roleKey)
                        @php
                            $panel = __('home.preview.'.$roleKey);
                        @endphp
                        <div data-role-panel="{{ $roleKey }}" id="role-panel-{{ $roleKey }}" role="tabpanel" aria-labelledby="role-tab-{{ $roleKey }}" tabindex="0" class="{{ $roleKey === 'owner' ? '' : 'hidden' }} space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                @foreach ($panel['kpis'] as $kpi)
                                    @php
                                        $toneBorder = match ($kpi['tone']) {
                                            'emerald' => 'border-l-emerald-600',
                                            'amber' => 'border-l-amber-500',
                                            default => 'border-l-slate-300',
                                        };
                                    @endphp
                                    <div class="bg-slate-50/70 rounded-xl border border-slate-200/90 border-l-4 {{ $toneBorder }} px-4 py-3.5">
                                        <span class="block text-xs font-medium text-slate-500">{{ $kpi['label'] }}</span>
                                        <span class="mt-1 block text-lg font-bold text-slate-900 tabular-nums">{{ $kpi['value'] }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="bg-white rounded-xl border border-slate-200/90 overflow-hidden">
                                <div class="px-4 py-2.5 bg-slate-100/70 border-b border-slate-200/80">
                                    <span class="text-xs font-semibold text-slate-700">{{ $panel['list_title'] }}</span>
                                </div>
                                <div class="divide-y divide-slate-100 text-xs sm:text-sm">
                                    @foreach ($panel['rows'] as $row)
                                        <div class="px-4 py-3 flex items-center justify-between gap-3">
                                            <div>
                                                <p class="font-semibold text-slate-900">{{ $row['primary'] }}</p>
                                                <p class="text-[11px] text-slate-500">{{ $row['meta'] }}</p>
                                            </div>
                                            <span class="font-semibold text-emerald-700 whitespace-nowrap tabular-nums">{{ $row['amount'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            @if (! empty($panel['privacy_note']))
                                <p class="text-xs text-emerald-800 bg-emerald-50 border border-emerald-200/80 rounded-lg px-3.5 py-2.5 font-medium">
                                    {{ $panel['privacy_note'] }}
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- Real Screenshots Gallery -->
        <section id="screens" class="py-16 sm:py-20 bg-white border-b border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto">
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">{{ __('home.screens.heading') }}</h2>
                    <p class="mt-3 text-slate-600">{{ __('home.screens.subheading') }}</p>
                </div>
                <div class="mt-10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach (['fees', 'exams', 'certificates', 'attendance', 'accounts', 'students'] as $screen)
                        <a href="{{ route('features') }}#{{ $screen }}" class="group block rounded-2xl border border-slate-200 bg-slate-50 overflow-hidden hover:border-emerald-400 hover:shadow-lg transition">
                            <div class="aspect-[16/10] overflow-hidden border-b border-slate-200 bg-white">
                                <img src="{{ asset('images/features/'.$screen.'.webp') }}" alt="{{ __('features.groups.'.$screen.'.title') }}" loading="lazy" class="w-full h-full object-cover object-left-top transition-transform duration-300 group-hover:scale-[1.04]">
                            </div>
                            <div class="px-5 py-4">
                                <h3 class="font-bold text-slate-900 group-hover:text-emerald-700">{{ __('features.groups.'.$screen.'.title') }}</h3>
                                <p class="mt-1 text-sm text-slate-600">{{ __('features.groups.'.$screen.'.body') }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
                <div class="mt-10 text-center">
                    <a href="{{ route('features') }}" class="inline-flex items-center px-6 py-3 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">{{ __('home.screens.all') }}</a>
                </div>
            </div>
        </section>

        <!-- Paper Today vs With KCAM Comparison Ledger -->
        <section id="comparison" class="py-16 sm:py-20 bg-white border-b border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl mb-10">
                    <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">{{ __('home.comparison.heading') }}</h2>
                    <p class="mt-3 text-sm sm:text-base text-slate-600 leading-relaxed">{{ __('home.comparison.subheading') }}</p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
                    <div class="hidden md:grid md:grid-cols-12 bg-slate-100/80 border-b border-slate-200 text-xs font-bold text-slate-700">
                        <div class="col-span-3 px-6 py-3.5"></div>
                        <div class="col-span-4 px-6 py-3.5">{{ __('home.comparison.col_paper') }}</div>
                        <div class="col-span-5 px-6 py-3.5 text-emerald-800 bg-emerald-50/70">{{ __('home.comparison.col_kcam') }}</div>
                    </div>

                    <div class="divide-y divide-slate-200/80">
                        @foreach (__('home.comparison.rows') as $row)
                            <div class="grid grid-cols-1 md:grid-cols-12">
                                <div class="md:col-span-3 px-5 sm:px-6 py-4 md:py-5 font-bold text-sm text-slate-900 bg-slate-50/60 md:bg-white">
                                    {{ $row['area'] }}
                                </div>
                                <div class="md:col-span-4 px-5 sm:px-6 py-3 md:py-5 text-sm text-slate-600 leading-relaxed">
                                    <span class="md:hidden block text-[11px] font-semibold text-slate-400 mb-1">{{ __('home.comparison.col_paper') }}</span>
                                    {{ $row['paper'] }}
                                </div>
                                <div class="md:col-span-5 px-5 sm:px-6 py-3 md:py-5 text-sm text-slate-900 font-medium leading-relaxed bg-emerald-50/40 border-t md:border-t-0 border-emerald-100">
                                    <span class="md:hidden block text-[11px] font-semibold text-emerald-700 mb-1">{{ __('home.comparison.col_kcam') }}</span>
                                    {{ $row['kcam'] }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <!-- Grouped Modules -->
        <section id="modules" class="py-16 sm:py-20 bg-slate-50 border-b border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl mb-12">
                    <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">{{ __('home.modules.heading') }}</h2>
                    <p class="mt-3 text-sm sm:text-base text-slate-600 leading-relaxed">{{ __('home.modules.subheading') }}</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-10">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 pb-3 border-b border-slate-200 mb-4">{{ __('home.modules.academic_title') }}</h3>
                        <dl class="divide-y divide-slate-100">
                            @foreach (__('home.modules.academic') as $mod)
                                <div class="py-4">
                                    <dt class="text-sm font-bold text-slate-900">{{ $mod['name'] }}</dt>
                                    <dd class="mt-1 text-sm text-slate-600 leading-relaxed">{{ $mod['desc'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>

                    <div>
                        <h3 class="text-base font-bold text-slate-900 pb-3 border-b border-slate-200 mb-4">{{ __('home.modules.finance_title') }}</h3>
                        <dl class="divide-y divide-slate-100">
                            @foreach (__('home.modules.finance') as $mod)
                                <div class="py-4">
                                    <dt class="text-sm font-bold text-slate-900">{{ $mod['name'] }}</dt>
                                    <dd class="mt-1 text-sm text-slate-600 leading-relaxed">{{ $mod['desc'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTO-Grade Trust & Financial Controls -->
        <section class="py-14 sm:py-16 bg-slate-900 text-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl mb-10">
                    <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">{{ __('home.trust.heading') }}</h2>
                    <p class="mt-3 text-sm sm:text-base text-slate-300 leading-relaxed">{{ __('home.trust.subheading') }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach (__('home.trust.items') as $item)
                        <div class="border-t border-slate-700 pt-4">
                            <h3 class="text-sm font-bold text-emerald-400">{{ $item['title'] }}</h3>
                            <p class="mt-2 text-sm text-slate-300 leading-relaxed">{{ $item['desc'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- 3-Step Onboarding Timeline -->
        <section id="onboarding" class="py-16 sm:py-20 bg-slate-50 border-b border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight mb-10">{{ __('home.onboarding.heading') }}</h2>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    @foreach (__('home.onboarding.steps') as $step)
                        <div class="relative border-t-2 border-emerald-600 pt-5">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-emerald-600 text-white text-xs font-bold mb-3">
                                {{ $step['num'] }}
                            </span>
                            <h3 class="text-base font-bold text-slate-900">{{ $step['title'] }}</h3>
                            <p class="mt-2 text-sm text-slate-600 leading-relaxed">{{ $step['desc'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- Buyer FAQ -->
        <section id="faq" class="py-16 sm:py-20 bg-white border-b border-slate-200/80">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight mb-8">{{ __('home.faq.heading') }}</h2>

                <div class="divide-y divide-slate-200 bg-white rounded-2xl border border-slate-200 px-6">
                    @foreach (__('home.faq.items') as $faq)
                        <details class="py-5 group">
                            <summary class="flex items-center justify-between gap-4 cursor-pointer list-none rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 text-sm sm:text-base font-semibold text-slate-900">
                                <span>{{ $faq['q'] }}</span>
                                <span aria-hidden="true" class="text-slate-400 group-open:rotate-45 transition-transform text-lg leading-none">+</span>
                            </summary>
                            <p class="mt-3 text-sm text-slate-600 leading-relaxed pr-6">{{ $faq['a'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- Final CTA -->
        <section class="py-14 sm:py-16 bg-emerald-700 text-white">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-5">
                <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">{{ __('home.cta.heading') }}</h2>
                <p class="text-sm sm:text-base text-emerald-100 max-w-xl mx-auto leading-relaxed">{{ __('home.cta.subheading') }}</p>
                <div class="pt-2 flex flex-wrap justify-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-white text-emerald-800 text-sm font-bold hover:bg-emerald-50 transition-colors">
                            {{ __('home.hero.cta_dashboard') }}
                        </a>
                    @elseif ($registrationOpen)
                        <a href="{{ route('register') }}" class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-white text-emerald-800 text-sm font-bold hover:bg-emerald-50 transition-colors">
                            {{ __('home.cta.button_register') }}
                        </a>
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center px-6 py-3 rounded-xl border border-emerald-400 text-white text-sm font-semibold hover:bg-emerald-600 transition-colors">
                            {{ __('home.cta.button_login') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-white text-emerald-800 text-sm font-bold hover:bg-emerald-50 transition-colors">
                            {{ __('home.cta.button_login') }}
                        </a>
                    @endauth
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="bg-slate-950 text-slate-300 border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-14">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8 lg:gap-10">
                <div class="md:col-span-5 space-y-4">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-emerald-600 flex items-center justify-center text-white font-extrabold text-lg">
                            K
                        </div>
                        <div class="leading-tight">
                            <span class="block text-base font-bold text-white">{{ __('app.name') }}</span>
                            <span class="block text-xs text-slate-400">{{ __('app.tagline') }}</span>
                        </div>
                    </a>

                    <p class="text-sm text-slate-400 leading-relaxed max-w-md">
                        {{ __('home.footer.description') }}
                    </p>

                    <div class="pt-1 flex items-center gap-2 text-xs">
                        <a href="{{ route('locale.switch', 'en') }}" class="px-2.5 py-1 rounded-md {{ app()->isLocale('en') ? 'bg-emerald-600 text-white font-semibold' : 'bg-slate-900 text-slate-400 hover:text-white border border-slate-800' }}">
                            English
                        </a>
                        <a href="{{ route('locale.switch', 'bn') }}" class="px-2.5 py-1 rounded-md {{ app()->isLocale('bn') ? 'bg-emerald-600 text-white font-semibold' : 'bg-slate-900 text-slate-400 hover:text-white border border-slate-800' }}">
                            বাংলা
                        </a>
                    </div>
                </div>

                <div class="md:col-span-2 space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-white">{{ __('home.footer.col_platform') }}</h3>
                    <ul class="space-y-2 text-sm">
                        <li><a href="{{ route('features') }}" class="text-slate-400 hover:text-white transition-colors">{{ __('features.nav') }}</a></li>
                        <li><a href="#comparison" class="text-slate-400 hover:text-white transition-colors">{{ __('home.nav.comparison') }}</a></li>
                        <li><a href="#modules" class="text-slate-400 hover:text-white transition-colors">{{ __('home.nav.modules') }}</a></li>
                        <li><a href="#onboarding" class="text-slate-400 hover:text-white transition-colors">{{ __('home.nav.onboarding') }}</a></li>
                        <li><a href="#faq" class="text-slate-400 hover:text-white transition-colors">{{ __('home.nav.faq') }}</a></li>
                    </ul>
                </div>

                <div class="md:col-span-2 space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-white">{{ __('home.footer.col_access') }}</h3>
                    <ul class="space-y-2 text-sm">
                        @auth
                            <li><a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-white transition-colors">{{ __('home.nav.dashboard') }}</a></li>
                        @else
                            <li><a href="{{ route('login') }}" class="text-slate-400 hover:text-white transition-colors">{{ __('home.nav.login') }}</a></li>
                            @if ($registrationOpen)
                                <li><a href="{{ route('register') }}" class="text-slate-400 hover:text-white transition-colors">{{ __('home.nav.register') }}</a></li>
                            @endif
                        @endauth
                        <li><a href="{{ route('health') }}" class="text-slate-400 hover:text-white transition-colors">{{ __('home.footer.status') }}</a></li>
                    </ul>
                </div>

                <div class="md:col-span-3 space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-white">{{ __('home.footer.col_standards') }}</h3>
                    <ul class="space-y-2 text-xs text-slate-400">
                        @foreach (__('home.footer.standards') as $standard)
                            <li class="flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                <span>{{ $standard }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="mt-10 pt-6 border-t border-slate-800/80 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
                <span>&copy; {{ date('Y') }} {{ __('app.name') }}. {{ __('home.footer.rights') }}</span>
                <a href="#" class="text-slate-400 hover:text-white transition-colors">{{ __('home.footer.back_to_top') }}</a>
            </div>
        </div>
    </footer>
</body>
</html>
