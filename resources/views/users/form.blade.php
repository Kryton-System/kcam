@php
    use App\Http\Requests\SaveUserRequest;
    use App\Support\Enums\UserRole;

    $isEdit = $account->exists;
    $action = $isEdit ? route('users.update', $account) : route('users.store');
    $heading = $isEdit ? __('users.form.heading_edit') : __('users.form.heading_create');
    $roleOptions = collect(SaveUserRequest::assignableRoles())
        ->mapWithKeys(fn (string $value): array => [$value => UserRole::from($value)->label()])
        ->all();
@endphp

<x-app-layout>
    <x-slot:title>
        {{ $heading }} | {{ __('app.name') }}
    </x-slot:title>

    <x-slot:header>
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900 tracking-tight">{{ $heading }}</h1>
            <p class="text-xs md:text-sm text-slate-500 mt-1">{{ __('users.form.subheading') }}</p>
        </div>

        <div>
            <x-button :href="route('users.index')" variant="secondary">&larr; {{ __('users.form.list') }}</x-button>
        </div>
    </x-slot:header>

    <div class="max-w-3xl space-y-6">
        <form method="POST" action="{{ $action }}">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <x-card class="mb-4">
                @if ($isEdit)
                    <div class="flex items-center gap-3 mb-5 pb-5 border-b border-slate-100">
                        <x-avatar :user="$account" size="sm" />
                        <div>
                            <p class="font-semibold text-slate-900">{{ $account->name }}</p>
                            <p class="text-xs text-slate-500">{{ $account->role?->label() }}</p>
                        </div>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input name="name" :label="__('users.form.name')" :value="old('name', $account->name)" required />
                    <x-select name="role" :label="__('users.form.role')" :options="$roleOptions" :selected="old('role', $isEdit ? $account->role?->value : 'teacher')" required />
                    <x-input name="email" type="email" :label="__('users.form.email')" :value="old('email', $account->email)" autocomplete="off" />
                    <x-input name="mobile" type="tel" :label="__('users.form.mobile')" placeholder="01XXXXXXXXX" :value="old('mobile', $account->mobile)" :hint="__('users.form.mobile_hint')" />
                    <x-input name="password" type="password" :label="$isEdit ? __('users.form.password_edit') : __('users.form.password')" :required="! $isEdit" autocomplete="new-password" />
                    <x-input name="password_confirmation" type="password" :label="__('users.form.password_confirm')" :required="! $isEdit" autocomplete="new-password" />
                </div>
            </x-card>

            <x-button type="submit">{{ __('users.form.save') }}</x-button>
        </form>

        @if ($isEdit)
            <x-card :title="__('users.form.reset_heading')" :subtitle="__('users.form.reset_subheading')">
                <form method="POST" action="{{ route('users.password', $account) }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                    @csrf
                    @method('PUT')
                    <x-input name="password" id="reset_password" type="password" :label="__('users.form.password')" required autocomplete="new-password" />
                    <x-input name="password_confirmation" id="reset_password_confirmation" type="password" :label="__('users.form.password_confirm')" required autocomplete="new-password" />
                    <x-button type="submit" variant="outline">{{ __('users.form.reset') }}</x-button>
                </form>
            </x-card>
        @endif
    </div>
</x-app-layout>
