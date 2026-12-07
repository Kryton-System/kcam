<x-app-layout>
    <x-slot:title>
        {{ __('settings.title') }} | {{ __('app.name') }}
    </x-slot:title>

    <x-slot:header>
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900 tracking-tight">{{ __('settings.title') }}</h1>
            <p class="text-xs md:text-sm text-slate-500 mt-1">{{ __('settings.subheading') }}</p>
        </div>
    </x-slot:header>

    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="max-w-4xl space-y-6">
        @csrf
        @method('PUT')

        <x-card :title="__('settings.identity')">
            <div class="flex flex-col sm:flex-row gap-6">
                <div class="shrink-0">
                    @if ($school->logo)
                        <img src="{{ route('settings.logo') }}" alt="{{ __('settings.logo') }}" class="w-24 h-24 rounded-2xl object-contain bg-slate-50 ring-1 ring-slate-200">
                    @else
                        <div class="w-24 h-24 rounded-2xl bg-emerald-600 flex items-center justify-center text-white text-3xl font-bold">
                            {{ mb_substr($school->name_bn ?: $school->name, 0, 1) }}
                        </div>
                    @endif
                </div>

                <div class="flex-1 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input name="name" :label="__('settings.name')" :value="old('name', $school->name)" required />
                    <x-input name="name_bn" :label="__('settings.name_bn')" :value="old('name_bn', $school->name_bn)" />
                    <x-input name="eiin" :label="__('settings.eiin')" inputmode="numeric" :value="old('eiin', $school->eiin)" />
                    <x-input name="logo" type="file" accept="image/jpeg,image/png,image/webp" :label="__('settings.logo')" :hint="__('settings.logo_hint')" class="file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium" />
                </div>
            </div>
        </x-card>

        <x-card :title="__('settings.contact')">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="phone" type="tel" :label="__('settings.phone')" :value="old('phone', $school->phone)" />
                <x-input name="email" type="email" :label="__('settings.email')" :value="old('email', $school->email)" />
                <x-textarea name="address" :label="__('settings.address')" rows="3">{{ old('address', $school->address) }}</x-textarea>
                <x-textarea name="address_bn" :label="__('settings.address_bn')" rows="3">{{ old('address_bn', $school->address_bn) }}</x-textarea>
            </div>
        </x-card>

        <x-card :title="__('settings.signing')" :subtitle="__('settings.signing_hint')">
            <div class="flex flex-col sm:flex-row gap-6">
                <div class="shrink-0 w-48 h-24 rounded-xl bg-slate-50 ring-1 ring-slate-200 flex items-center justify-center overflow-hidden">
                    @if ($signature = $school->signatureDataUri())
                        <img src="{{ $signature }}" alt="{{ __('settings.signature') }}" class="max-h-20 max-w-full object-contain">
                    @else
                        <span class="text-xs text-slate-400">{{ __('settings.no_signature') }}</span>
                    @endif
                </div>
                <div class="flex-1 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input name="principal_name" :label="__('settings.principal_name')" :value="old('principal_name', $school->principal_name)" />
                    <x-input name="principal_signature" type="file" accept="image/png,image/jpeg,image/webp" :label="__('settings.signature')" :hint="__('settings.signature_hint')" class="file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium" />
                </div>
            </div>
        </x-card>

        <x-button type="submit">{{ __('settings.save') }}</x-button>
    </form>
</x-app-layout>
