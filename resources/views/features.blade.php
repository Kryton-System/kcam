@php
    $groups = __('features.groups');
    $roles = __('features.roles');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('features.subheading') }}">
    <title>{{ __('features.title') }} | {{ __('app.name') }}</title>
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#16a34a">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 font-sans antialiased selection:bg-emerald-100 selection:text-emerald-900">
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" aria-label="{{ __('app.name') }}" class="flex items-center gap-3 shrink-0 rounded-lg">
                <div class="w-9 h-9 rounded-xl bg-emerald-600 flex items-center justify-center text-white font-extrabold text-lg shadow-xs">K</div>
                <div class="leading-tight">
                    <span class="block text-base font-bold tracking-tight text-slate-900">{{ __('app.name') }}</span>
                    <span class="hidden sm:block text-[11px] font-medium text-slate-500">{{ __('app.tagline') }}</span>
                </div>
            </a>

            <div class="flex items-center gap-2 sm:gap-3">
                <a href="{{ route('home') }}" class="hidden sm:inline text-sm font-medium text-slate-600 hover:text-emerald-700">{{ __('features.cta_home') }}</a>
                <x-language-switcher />
                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">{{ __('home.nav.dashboard') }}</a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">{{ __('home.nav.login') }}</a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        <section class="bg-gradient-to-b from-white to-slate-50 border-b border-slate-200/80">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 text-center">
                <p class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>{{ __('features.badge') }}
                </p>
                <h1 class="mt-5 text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight text-slate-900">{{ __('features.heading') }}</h1>
                <p class="mt-4 text-base sm:text-lg text-slate-600 leading-relaxed max-w-3xl mx-auto">{{ __('features.subheading') }}</p>

                <nav class="mt-8 flex flex-wrap justify-center gap-2" aria-label="{{ __('features.jump') }}">
                    @foreach ($groups as $key => $group)
                        <a href="#{{ $key }}" class="px-3 py-1.5 rounded-full bg-white border border-slate-200 text-xs sm:text-sm font-medium text-slate-700 hover:border-emerald-500 hover:text-emerald-700">{{ $group['title'] }}</a>
                    @endforeach
                </nav>
            </div>
        </section>

        <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 sm:pt-16">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-end">
                <figure class="lg:col-span-2 rounded-2xl overflow-hidden border border-slate-200 shadow-lg bg-white">
                    <div class="flex items-center gap-1.5 px-4 py-2.5 bg-slate-100 border-b border-slate-200">
                        <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span><span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span><span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                        <span class="ml-3 text-[11px] text-slate-500">{{ __('features.shot_dashboard') }}</span>
                    </div>
                    <img src="{{ asset('images/features/dashboards.webp') }}" alt="{{ __('features.shot_dashboard') }}" class="w-full">
                </figure>
                {{-- Phone mockup: titanium frame, side buttons, Dynamic Island and home indicator --}}
                <figure class="hidden lg:block relative mx-auto w-[270px]" aria-label="{{ __('features.shot_mobile') }}">
                    <span class="absolute -left-[3px] top-[96px] h-7 w-[3px] rounded-l bg-slate-500"></span>
                    <span class="absolute -left-[3px] top-[140px] h-12 w-[3px] rounded-l bg-slate-500"></span>
                    <span class="absolute -left-[3px] top-[200px] h-12 w-[3px] rounded-l bg-slate-500"></span>
                    <span class="absolute -right-[3px] top-[160px] h-16 w-[3px] rounded-r bg-slate-500"></span>
                    <div class="rounded-[3.2rem] bg-gradient-to-b from-slate-400 via-slate-300 to-slate-500 p-[3px] shadow-2xl">
                        <div class="rounded-[3rem] bg-black p-[10px]">
                            <div class="relative overflow-hidden rounded-[2.4rem] bg-white aspect-[9/19.5]">
                                <div class="absolute inset-x-0 top-0 z-10 flex h-10 items-center justify-between bg-white px-6 pt-1 text-[11px] font-semibold text-slate-900">
                                    <span>9:41</span>
                                    <span class="flex items-center gap-1">
                                        <svg class="h-2.5 w-4" viewBox="0 0 18 12" fill="currentColor" aria-hidden="true"><rect x="0" y="8" width="3" height="4" rx="1"/><rect x="5" y="5" width="3" height="7" rx="1"/><rect x="10" y="2" width="3" height="10" rx="1"/><rect x="15" y="0" width="3" height="12" rx="1"/></svg>
                                        <span class="inline-block h-2.5 w-5 rounded-[3px] border border-slate-900 p-[1px]"><span class="block h-full w-3/4 rounded-[1px] bg-slate-900"></span></span>
                                    </span>
                                </div>
                                <div class="absolute left-1/2 top-2 z-20 h-[26px] w-[86px] -translate-x-1/2 rounded-full bg-black"></div>
                                <img src="{{ asset('images/features/platform.webp') }}" alt="{{ __('features.shot_mobile') }}" class="absolute inset-x-0 top-10 w-full">
                                <div class="absolute bottom-2 left-1/2 z-20 h-1 w-24 -translate-x-1/2 rounded-full bg-slate-900"></div>
                            </div>
                        </div>
                    </div>
                </figure>
            </div>
            <p class="mt-4 text-center text-xs text-slate-500">{{ __('features.shot_note') }}</p>
        </section>

        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                @foreach ($groups as $key => $group)
                    @php $soon = $group['soon'] ?? []; @endphp
                    @php $shot = file_exists(public_path("images/features/{$key}.webp")) ? asset("images/features/{$key}.webp") : null; @endphp
                    <article id="{{ $key }}" class="scroll-mt-24 rounded-2xl bg-white border border-slate-200 overflow-hidden shadow-xs hover:border-emerald-300 hover:shadow-md transition flex flex-col">
                        @if ($shot)
                            <a href="{{ $shot }}" target="_blank" class="block bg-slate-100 border-b border-slate-200 aspect-[16/10] overflow-hidden group">
                                <img src="{{ $shot }}" alt="{{ __('features.screenshot_of', ['area' => $group['title']]) }}" loading="lazy" class="w-full h-full object-cover object-left-top transition-transform duration-300 group-hover:scale-[1.03]">
                            </a>
                        @endif
                        <div class="p-6">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold">{{ $loop->iteration }}</span>
                            <h2 class="text-lg font-bold text-slate-900">{{ $group['title'] }}</h2>
                        </div>
                        <p class="mt-3 text-sm text-slate-600 leading-relaxed">{{ $group['body'] }}</p>
                        <ul class="mt-4 space-y-2">
                            @foreach ($group['items'] as $index => $item)
                                <li class="flex items-start gap-2.5 text-sm text-slate-800">
                                    @if (in_array($index, $soon, true))
                                        <span class="mt-1.5 w-2 h-2 rounded-full border border-slate-400 shrink-0"></span>
                                        <span class="text-slate-500">{{ $item }} <span class="ml-1 rounded bg-amber-50 border border-amber-200 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">{{ __('features.soon') }}</span></span>
                                    @else
                                        <svg class="mt-0.5 w-4 h-4 text-emerald-600 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                                        <span>{{ $item }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pb-14">
            <h2 class="text-2xl font-bold text-slate-900 text-center">{{ __('features.receipt_heading') }}</h2>
            <p class="mt-2 text-center text-sm text-slate-600">{{ __('features.receipt_body') }}</p>
            <img src="{{ asset('images/features/receipt.webp') }}" alt="{{ __('features.receipt_heading') }}" loading="lazy" class="mt-6 w-full rounded-2xl border border-slate-200 shadow-md">
        </section>

        <section class="bg-white border-y border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-14">
                <h2 class="text-2xl font-bold text-slate-900 text-center">{{ __('features.roles_heading') }}</h2>
                <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ($roles as [$role, $summary])
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-5">
                            <h3 class="font-bold text-emerald-700">{{ $role }}</h3>
                            <p class="mt-2 text-sm text-slate-700 leading-relaxed">{{ $summary }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-14 text-center">
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ __('features.cta_heading') }}</h2>
            <p class="mt-3 text-slate-600">{{ __('features.cta_body') }}</p>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="inline-flex items-center px-6 py-3 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">{{ __('features.cta_login') }}</a>
                <a href="{{ route('home') }}" class="inline-flex items-center px-6 py-3 rounded-xl border border-slate-300 bg-white text-slate-800 text-sm font-semibold hover:bg-slate-50">{{ __('features.cta_home') }}</a>
            </div>
        </section>
    </main>

    <footer class="bg-slate-950 text-slate-400 text-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col sm:flex-row items-center justify-between gap-3">
            <span>&copy; {{ date('Y') }} {{ __('app.name') }}. {{ __('home.footer.rights') }}</span>
            <a href="{{ route('home') }}" class="hover:text-white">{{ __('features.cta_home') }}</a>
        </div>
    </footer>
</body>
</html>
