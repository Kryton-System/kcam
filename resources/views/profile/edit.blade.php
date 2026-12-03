@php
    use App\Support\Helpers\LocaleFormat;

    $roleKey = $user->role?->value ?? 'parent';
@endphp

<x-app-layout>
    <x-slot:title>
        {{ __('profile.title') }} | {{ __('app.name') }}
    </x-slot:title>

    <x-slot:header>
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900 tracking-tight">{{ __('profile.title') }}</h1>
            <p class="text-xs md:text-sm text-slate-500 mt-1">{{ __('profile.subheading') }}</p>
        </div>
    </x-slot:header>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        {{-- Identity and role --}}
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-1 gap-6 content-start">
            <x-card>
                <div class="flex items-center gap-4">
                    <x-avatar :user="$user" size="lg" />
                    <div class="min-w-0">
                        <p class="text-lg font-bold text-slate-900 truncate">{{ $user->name }}</p>
                        <x-badge :variant="$user->is_active ? 'success' : 'danger'" class="mt-1">{{ $user->role?->label() }}</x-badge>
                        <p class="text-xs text-slate-500 mt-1.5">{{ __('profile.member_since', ['date' => LocaleFormat::date($user->created_at)]) }}</p>
                    </div>
                </div>

                <dl class="mt-5 divide-y divide-slate-100 text-sm">
                    <div class="flex justify-between gap-3 py-2.5">
                        <dt class="text-slate-500">{{ __('profile.school') }}</dt>
                        <dd class="font-medium text-slate-900 text-right">{{ $user->school?->name_bn ?: ($user->school?->name ?? '-') }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 py-2.5">
                        <dt class="text-slate-500">{{ __('profile.last_login') }}</dt>
                        <dd class="font-medium text-slate-900 text-right">{{ $user->last_login_at ? LocaleFormat::date($user->last_login_at) : __('profile.never') }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 py-2.5">
                        <dt class="text-slate-500">{{ __('profile.status') }}</dt>
                        <dd class="font-medium text-right {{ $user->is_active ? 'text-emerald-700' : 'text-red-600' }}">{{ $user->is_active ? __('profile.active') : __('profile.inactive') }}</dd>
                    </div>
                </dl>
            </x-card>

            <x-card :title="__('profile.role_heading')">
                <p class="text-sm text-slate-600 leading-relaxed">{{ __('profile.roles.'.$roleKey) }}</p>

                @if ($shortcuts !== [])
                    <h4 class="mt-5 mb-2.5 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('profile.shortcuts_heading') }}</h4>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($shortcuts as $shortcut)
                            <a href="{{ route($shortcut['route']) }}" class="rounded-lg border border-slate-200 px-3 py-2.5 text-sm font-medium text-slate-800 hover:border-emerald-500 hover:bg-emerald-50/50 hover:text-emerald-700 transition-colors min-h-[44px] flex items-center">
                                {{ $shortcut['label'] }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        {{-- Forms --}}
        <div class="xl:col-span-2 space-y-6">
            <x-card :title="__('profile.details.heading')" :subtitle="__('profile.details.subheading')">
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <x-input name="name" :label="__('profile.details.name')" :value="old('name', $user->name)" required autocomplete="name" />
                        </div>
                        <x-input name="email" type="email" :label="__('profile.details.email')" :value="old('email', $user->email)" autocomplete="email" />
                        <x-input
                            name="mobile"
                            type="tel"
                            :label="__('profile.details.mobile')"
                            placeholder="01XXXXXXXXX"
                            :value="old('mobile', $user->mobile)"
                            :hint="$user->isParent() ? __('profile.details.parent_mobile_hint') : null"
                            autocomplete="tel"
                        />
                        <div class="sm:col-span-2">
                            <x-input name="avatar" type="file" accept="image/jpeg,image/png,image/webp" :label="__('profile.details.avatar')" :hint="__('profile.details.avatar_hint')" class="file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium" />
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <x-button type="submit">{{ __('profile.details.save') }}</x-button>
                    </div>
                </form>
            </x-card>

            <x-card :title="__('profile.password.heading')" :subtitle="__('profile.password.subheading')">
                <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2 sm:max-w-sm">
                            <x-input name="current_password" type="password" :label="__('profile.password.current')" required autocomplete="current-password" />
                        </div>
                        <x-input name="password" type="password" :label="__('profile.password.new')" required autocomplete="new-password" />
                        <x-input name="password_confirmation" type="password" :label="__('profile.password.confirm')" required autocomplete="new-password" />
                    </div>

                    <div class="flex justify-end">
                        <x-button type="submit" variant="outline">{{ __('profile.password.save') }}</x-button>
                    </div>
                </form>
            </x-card>
        </div>
    </div>
</x-app-layout>
