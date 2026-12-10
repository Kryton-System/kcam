<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'KCAM') }} | {{ __('app.tagline') }}</title>

    <!-- PWA & Mobile Icons -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#16a34a">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="KCAM">

    

    <!-- Fonts: Inter for English, Hind Siliguri for Bangla -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap">
    <!-- Scripts & Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full text-slate-900 font-sans antialiased pb-20 md:pb-0 flex flex-col md:flex-row bg-slate-50">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:bg-white focus:px-3 focus:py-2 focus:rounded-lg focus:ring-2 focus:ring-emerald-600">{{ __('app.skip_to_content') }}</a>

    <!-- Desktop Sidebar -->
    <aside class="hidden md:flex md:w-64 md:flex-col md:fixed md:inset-y-0 bg-white border-r border-slate-200 z-30">
        <div class="flex flex-col flex-grow pt-5 overflow-y-auto">
            <!-- Brand & School Info -->
            <div class="px-5 flex items-center justify-between pb-5 border-b border-slate-100">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-emerald-600" aria-label="{{ __('app.name') }}">
                    @if (auth()->user()?->school?->logo)
                        <img src="{{ route('settings.logo') }}" alt="" class="w-10 h-10 rounded-lg object-contain bg-white ring-1 ring-slate-200">
                    @else
                        <div class="w-10 h-10 rounded-lg bg-emerald-600 flex items-center justify-center text-white font-bold text-lg shadow-xs">
                            K
                        </div>
                    @endif
                    <div>
                        <p class="text-sm font-bold text-slate-900 leading-tight">
                            {{ auth()->user()?->school?->name_bn ?? auth()->user()?->school?->name ?? __('app.name') }}
                        </p>
                        <span class="inline-block text-[11px] text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded font-medium mt-0.5">
                            {{ auth()->user()?->role?->label() ?? __('app.user_fallback') }}
                        </span>
                    </div>
                </a>
            </div>

            <div class="px-5 pt-4">
                <x-language-switcher />
            </div>

            <!-- Navigation Links -->
            <nav class="mt-5 flex-1 px-3 space-y-1">
                @php
                    $role = auth()->user()?->role?->value ?? 'owner';
                @endphp

                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    <x-slot:icon>
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                    </x-slot:icon>
                    {{ __('app.nav.dashboard') }}
                </x-nav-link>

                @if ($role === 'parent' && config('kcam.modules.portal'))
                    <x-nav-link :href="route('portal.index')" :active="request()->routeIs('portal.*')">
                        <x-slot:icon>
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </x-slot:icon>
                        {{ __('app.nav.children') }}
                    </x-nav-link>
                @endif

                @if ($role === 'owner' || $role === 'teacher')
                    @if (config('kcam.modules.attendance'))
                    <x-nav-link :href="route('attendance.index')" :active="request()->routeIs('attendance.*')">
                        <x-slot:icon>
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                        </x-slot:icon>
                        {{ __('app.nav.attendance') }}
                    </x-nav-link>
                    @endif

                    @if (config('kcam.modules.students'))
                    <x-nav-link :href="route('students.index')" :active="request()->routeIs('students.*')">
                        <x-slot:icon>
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </x-slot:icon>
                        {{ __('app.nav.students') }}
                    </x-nav-link>
                    <x-nav-link :href="route('certificates.index')" :active="request()->routeIs('certificates.*')">
                        <x-slot:icon>
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </x-slot:icon>
                        {{ __('app.nav.certificates') }}
                    </x-nav-link>
                    @endif
                @endif

                @if ($role === 'owner' || $role === 'accountant')
                    @if (config('kcam.modules.fees'))
                    <x-nav-link :href="route('fees.index')" :active="request()->routeIs('fees.*')">
                        <x-slot:icon>
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </x-slot:icon>
                        {{ __('app.nav.fees') }}
                    </x-nav-link>
                    @endif
                @endif

                @if ($role === 'owner' || $role === 'teacher')
                    @if (config('kcam.modules.exams'))
                    <x-nav-link :href="route('exams.index')" :active="request()->routeIs('exams.*')">
                        <x-slot:icon>
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </x-slot:icon>
                        {{ __('app.nav.exams') }}
                    </x-nav-link>
                    @endif
                    <x-nav-link :href="route('routines.index')" :active="request()->routeIs('routines.*')">
                        <x-slot:icon>
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </x-slot:icon>
                        {{ __('routines.class.title') }}
                    </x-nav-link>
                @endif

                @if (($role === 'owner' || $role === 'accountant') && config('kcam.modules.accounts'))
                <x-nav-link :href="route('accounts.index')" :active="request()->routeIs('accounts.*')">
                    <x-slot:icon>
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                    </x-slot:icon>
                    {{ __('app.nav.accounts') }}
                </x-nav-link>
                @endif
                @if ($role === 'owner' || $role === 'accountant')
                    @if (config('kcam.modules.inventory'))
                    <x-nav-link :href="route('inventory.index')" :active="request()->routeIs('inventory.*')">
                        <x-slot:icon>
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                        </x-slot:icon>
                        {{ __('app.nav.inventory') }}
                    </x-nav-link>
                    @endif
                @endif
                @if ($role === 'owner' && config('kcam.modules.payroll'))
                <x-nav-link :href="route('staff.index')" :active="request()->routeIs('staff.*')">
                    <x-slot:icon>
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </x-slot:icon>
                    {{ __('app.nav.staff') }}
                </x-nav-link>
                <x-nav-link :href="route('payroll.index')" :active="request()->routeIs('payroll.*')">
                    <x-slot:icon>
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </x-slot:icon>
                    {{ __('app.nav.payroll') }}
                </x-nav-link>
                @endif

                @if (config('kcam.modules.notices'))
                <x-nav-link :href="route('notices.index')" :active="request()->routeIs('notices.*')">
                    <x-slot:icon>
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                        </svg>
                    </x-slot:icon>
                    {{ __('app.nav.notices') }}
                </x-nav-link>
                @endif

                @if (($role === 'owner' || $role === 'teacher') && config('kcam.modules.transport'))
                <x-nav-link :href="route('transport.index')" :active="request()->routeIs('transport.*')">
                    <x-slot:icon>
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 11-4 0 2 2 0 014 0zm12 0a2 2 0 11-4 0 2 2 0 014 0zM3 13V6a1 1 0 011-1h11a1 1 0 011 1v7M16 8h3l2 3v4h-2M3 13h13" />
                        </svg>
                    </x-slot:icon>
                    {{ __('app.nav.transport') }}
                </x-nav-link>
                @endif

                @if (auth()->user()?->can('manage-users') || auth()->user()?->can('manage-school'))
                <div class="pt-4 mt-3 border-t border-slate-100"></div>
                @endif

                @can('manage-users')
                <x-nav-link :href="route('users.index')" :active="request()->routeIs('users.*')">
                    <x-slot:icon>
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                    </x-slot:icon>
                    {{ __('app.nav.users') }}
                </x-nav-link>
                @endcan

                @can('manage-school')
                <x-nav-link :href="route('settings.edit')" :active="request()->routeIs('settings.*')">
                    <x-slot:icon>
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </x-slot:icon>
                    {{ __('app.nav.settings') }}
                </x-nav-link>
                @endcan
            </nav>

            <!-- User Footer -->
            <div class="p-4 border-t border-slate-100 flex items-center justify-between">
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 min-w-0 rounded-lg p-1 -m-1 hover:bg-slate-50 {{ request()->routeIs('profile.*') ? 'bg-emerald-50' : '' }}" title="{{ __('app.nav.profile') }}">
                    <x-avatar :user="auth()->user()" size="xs" />
                    <div class="truncate text-xs">
                        <p class="font-semibold text-slate-900 truncate">{{ auth()->user()?->name ?? __('app.user_fallback') }}</p>
                        <p class="text-slate-500 truncate">{{ __('app.nav.profile') }}</p>
                    </div>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg" title="{{ __('app.logout') }}" aria-label="{{ __('app.logout') }}">
                        <svg class="w-5 h-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Mobile Header -->
    <header class="md:hidden sticky top-0 z-20 bg-white border-b border-slate-200 px-3 py-3 flex items-center justify-between gap-2">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 flex-1 items-center gap-2.5 rounded-lg focus-visible:outline-2 focus-visible:outline-emerald-600" aria-label="{{ __('app.name') }}">
            <div class="w-8 h-8 shrink-0 rounded-lg bg-emerald-600 flex items-center justify-center text-white font-bold text-sm">
                K
            </div>
            <div class="hidden min-[360px]:block min-w-0">
                @php $mobileSchool = auth()->user()?->school; @endphp
                <p class="text-sm font-bold text-slate-900 leading-tight line-clamp-2 break-words">
                    {{ $mobileSchool ? (app()->isLocale('bn') ? ($mobileSchool->name_bn ?: $mobileSchool->name) : $mobileSchool->name) : __('app.name') }}
                </p>
                <span class="text-[10px] text-slate-500 font-medium">
                    {{ auth()->user()?->role?->label() ?? '' }}
                </span>
            </div>
        </a>

        <div class="flex shrink-0 items-center gap-1">
            <x-language-switcher />
            <a href="{{ route('profile.edit') }}" class="touch-target flex items-center justify-center" aria-label="{{ __('app.nav.profile') }}">
                <x-avatar :user="auth()->user()" size="xs" />
            </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="p-2 text-slate-500 hover:text-slate-800 touch-target flex items-center justify-center" aria-label="{{ __('app.logout') }}" title="{{ __('app.logout') }}">
                <svg class="w-5 h-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
            </button>
        </form>
        </div>
    </header>

    <!-- Main Content Area -->
    <main id="main" tabindex="-1" class="focus:outline-none flex-1 min-w-0 md:pl-64 flex flex-col min-h-screen">
        <div class="flex-1 px-4 py-5 sm:px-6 md:px-8 max-w-7xl w-full mx-auto">
            @if (isset($header))
                <div class="mb-6 pb-4 border-b border-slate-200/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    {{ $header }}
                </div>
            @endif

            {{ $slot }}
        </div>
    </main>

    <!-- Mobile Bottom Navigation: four primary tabs plus "More" when a role has more than five -->
    @php
        $mobileNavItems = collect([
            [
                'href' => route('dashboard'),
                'label' => __('app.short.home'),
                'active' => request()->routeIs('dashboard'),
                'show' => true,
                'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
            ],
            [
                'href' => route('portal.index'),
                'label' => __('app.short.children'),
                'active' => request()->routeIs('portal.*'),
                'show' => $role === 'parent' && config('kcam.modules.portal'),
                'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
            ],
            [
                'href' => route('attendance.index'),
                'label' => __('app.short.attendance'),
                'active' => request()->routeIs('attendance.*'),
                'show' => in_array($role, ['owner', 'teacher'], true) && config('kcam.modules.attendance'),
                'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
            ],
            [
                'href' => route('students.index'),
                'label' => __('app.short.students'),
                'active' => request()->routeIs('students.*'),
                'show' => in_array($role, ['owner', 'teacher'], true) && config('kcam.modules.students'),
                'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
            ],
            [
                'href' => route('fees.index'),
                'label' => __('app.short.fees'),
                'active' => request()->routeIs('fees.*'),
                'show' => in_array($role, ['owner', 'accountant'], true) && config('kcam.modules.fees'),
                'icon' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
            ],
            [
                'href' => route('accounts.index'),
                'label' => __('app.short.accounts'),
                'active' => request()->routeIs('accounts.*'),
                'show' => in_array($role, ['owner', 'accountant'], true) && config('kcam.modules.accounts'),
                'icon' => 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z',
            ],
            [
                'href' => route('inventory.index'),
                'label' => __('app.short.stock'),
                'active' => request()->routeIs('inventory.*'),
                'show' => in_array($role, ['owner', 'accountant'], true) && config('kcam.modules.inventory'),
                'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
            ],
            [
                'href' => route('payroll.index'),
                'label' => __('app.short.payroll'),
                'active' => request()->routeIs('payroll.*', 'staff.*'),
                'show' => $role === 'owner' && config('kcam.modules.payroll'),
                'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
            ],
            [
                'href' => route('notices.index'),
                'label' => __('app.short.notices'),
                'active' => request()->routeIs('notices.*'),
                'show' => (bool) config('kcam.modules.notices'),
                'icon' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
            ],
            [
                'href' => route('transport.index'),
                'label' => __('app.short.transport'),
                'active' => request()->routeIs('transport.*'),
                'show' => in_array($role, ['owner', 'teacher'], true) && config('kcam.modules.transport'),
                'icon' => 'M8 17a2 2 0 11-4 0 2 2 0 014 0zm12 0a2 2 0 11-4 0 2 2 0 014 0zM3 13V6a1 1 0 011-1h11a1 1 0 011 1v7M16 8h3l2 3v4h-2M3 13h13',
            ],
        ])->filter(fn (array $item): bool => $item['show'])->values();

        $hasMoreMenu = $mobileNavItems->count() > 5;
        $primaryNavItems = $hasMoreMenu ? $mobileNavItems->take(4) : $mobileNavItems;
        $moreNavItems = $hasMoreMenu ? $mobileNavItems->slice(4)->values() : collect();
        $moreNavActive = $moreNavItems->contains(fn (array $item): bool => $item['active']);
    @endphp

    <div x-data="{ moreOpen: false }" @keydown.escape.window="if (moreOpen) { moreOpen = false; $refs.moreToggle?.focus(); }">
        @if ($hasMoreMenu)
            <div x-show="moreOpen" x-transition.opacity style="display: none" class="md:hidden fixed inset-0 z-30 bg-slate-900/40" @click="moreOpen = false" aria-hidden="true"></div>

            <div id="mobile-more-menu" x-show="moreOpen" x-transition style="display: none" class="md:hidden fixed inset-x-0 bottom-16 z-40 grid grid-cols-4 gap-2 rounded-t-2xl border-t border-slate-200 bg-white px-3 pt-3 pb-4">
                @foreach ($moreNavItems as $item)
                    <a @if ($loop->first) x-ref="moreFirst" @endif href="{{ $item['href'] }}" class="flex min-h-[64px] flex-col items-center justify-center gap-1 rounded-xl px-1 text-center {{ $item['active'] ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}" @if ($item['active']) aria-current="page" @endif>
                        <svg class="h-6 w-6 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}" />
                        </svg>
                        <span class="text-xs leading-tight">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        <nav class="md:hidden fixed bottom-0 inset-x-0 bg-white border-t border-slate-200 z-30 flex items-stretch h-16 px-1 safe-area-bottom">
            @foreach ($primaryNavItems as $item)
                <a href="{{ $item['href'] }}" class="flex min-w-0 flex-1 flex-col items-center justify-center py-1 min-h-[48px] {{ $item['active'] ? 'text-emerald-700 font-bold' : 'text-slate-500' }}" @if ($item['active']) aria-current="page" @endif>
                    <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}" />
                    </svg>
                    <span class="mt-1 max-w-full truncate text-[11px] leading-tight">{{ $item['label'] }}</span>
                </a>
            @endforeach

            @if ($hasMoreMenu)
                <button type="button" class="flex min-w-0 flex-1 flex-col items-center justify-center py-1 min-h-[48px] {{ $moreNavActive ? 'text-emerald-700 font-bold' : 'text-slate-500' }}" x-ref="moreToggle" @click="moreOpen = !moreOpen; $nextTick(() => moreOpen && $refs.moreFirst?.focus())" :aria-expanded="moreOpen ? 'true' : 'false'" aria-controls="mobile-more-menu">
                    <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 12h.01M12 12h.01M19 12h.01" />
                    </svg>
                    <span class="mt-1 max-w-full truncate text-[11px] leading-tight">{{ __('app.short.more') }}</span>
                </button>
            @endif
        </nav>
    </div>

    <!-- Global Toast Component -->
    <x-toast />

    @livewireScripts

    <!-- PWA Service Worker Registration -->
    <script>
        // Phones are shared: drop every cached asset when the user logs out.
        document.querySelectorAll('form[action$="/logout"]').forEach((form) => {
            form.addEventListener('submit', () => {
                if ('caches' in window) {
                    caches.keys().then((names) => names.forEach((name) => caches.delete(name)));
                }
            });
        });

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch((err) => {
                    console.log('SW registration failed:', err);
                });
            });
        }
    </script>
</body>
</html>
