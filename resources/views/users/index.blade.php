@php
    use App\Support\Enums\UserRole;
    use App\Support\Helpers\LocaleFormat;

    $tabs = collect(UserRole::schoolRoles());
    $total = $counts->only($tabs->map(fn (UserRole $r): string => $r->value)->all())->sum();
@endphp

<x-app-layout>
    <x-slot:title>
        {{ __('users.index.title') }} | {{ __('app.name') }}
    </x-slot:title>

    <x-slot:header>
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900 tracking-tight">{{ __('users.index.title') }}</h1>
            <p class="text-xs md:text-sm text-slate-500 mt-1">{{ __('users.index.subheading') }}</p>
        </div>

        <div>
            <x-button :href="route('users.create')">+ {{ __('users.index.add') }}</x-button>
        </div>
    </x-slot:header>

    {{-- Role filter tabs --}}
    <nav class="flex gap-2 overflow-x-auto pb-1 mb-4" aria-label="{{ __('users.index.col_role') }}">
        <a href="{{ route('users.index', array_filter(['search' => $search])) }}"
           class="shrink-0 inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-sm font-medium border {{ $role === null ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-700 border-slate-200 hover:border-emerald-500' }}">
            {{ __('users.index.all') }}
            <span class="text-xs opacity-80">{{ LocaleFormat::number($total) }}</span>
        </a>
        @foreach ($tabs as $tab)
            <a href="{{ route('users.index', array_filter(['role' => $tab->value, 'search' => $search])) }}"
               class="shrink-0 inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-sm font-medium border {{ $role === $tab ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-700 border-slate-200 hover:border-emerald-500' }}">
                {{ $tab->label() }}
                <span class="text-xs opacity-80">{{ LocaleFormat::number((int) ($counts[$tab->value] ?? 0)) }}</span>
            </a>
        @endforeach
    </nav>

    <x-card class="mb-6">
        <form method="GET" action="{{ route('users.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            @if ($role)
                <input type="hidden" name="role" value="{{ $role->value }}">
            @endif
            <div class="sm:col-span-2">
                <x-input name="search" :placeholder="__('users.index.search_placeholder')" :value="$search" />
            </div>
            <x-button type="submit" variant="secondary">{{ __('users.index.search') }}</x-button>
        </form>
    </x-card>

    <x-card class="mb-6">
        @if ($users->isEmpty())
            <x-empty-state :title="__('users.index.empty_title')" :description="__('users.index.empty_description')">
                <x-button :href="route('users.create')">+ {{ __('users.index.add') }}</x-button>
            </x-empty-state>
        @else
            <x-table :headers="[__('users.index.col_name'), __('users.index.col_role'), __('users.index.col_contact'), __('users.index.col_last_login'), __('users.index.col_status'), '']">
                @foreach ($users as $account)
                    @php
                        $isSelf = $account->is(auth()->user());
                        $isManageable = ! $isSelf && $account->role !== UserRole::Owner;
                    @endphp
                    <tr>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <x-avatar :user="$account" size="xs" />
                                <div class="min-w-0">
                                    <div class="font-semibold text-slate-900 truncate">{{ $account->name }}</div>
                                    @if ($isSelf)
                                        <div class="text-[11px] text-emerald-700 font-medium">{{ __('users.index.you') }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3"><x-badge variant="info">{{ $account->role?->label() }}</x-badge></td>
                        <td class="px-4 py-3 text-slate-700 text-sm">
                            <div>{{ $account->email ?? '-' }}</div>
                            @if ($account->mobile)
                                <div class="text-xs text-slate-500">{{ LocaleFormat::mobile($account->mobile) }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-700 text-sm">{{ $account->last_login_at ? LocaleFormat::date($account->last_login_at) : __('users.index.never') }}</td>
                        <td class="px-4 py-3">
                            <x-badge :variant="$account->is_active ? 'success' : 'danger'">{{ $account->is_active ? __('users.index.active') : __('users.index.inactive') }}</x-badge>
                        </td>
                        <td class="px-4 py-3">
                            @if ($isManageable)
                                <div class="flex items-center justify-end gap-3 text-sm">
                                    <a href="{{ route('users.edit', $account) }}" class="text-emerald-700 font-semibold">{{ __('users.index.edit') }}</a>
                                    <form method="POST" action="{{ route('users.toggle', $account) }}"
                                          @if ($account->is_active) x-data x-on:submit="if (! confirm(@js(__('users.index.disable_confirm')))) $event.preventDefault()" @endif>
                                        @csrf
                                        <button type="submit" class="font-semibold {{ $account->is_active ? 'text-red-600' : 'text-slate-700' }}">
                                            {{ $account->is_active ? __('users.index.disable') : __('users.index.enable') }}
                                        </button>
                                    </form>
                                </div>
                            @elseif ($isSelf)
                                <div class="text-right text-sm">
                                    <a href="{{ route('profile.edit') }}" class="text-emerald-700 font-semibold">{{ __('app.nav.profile') }}</a>
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <div class="mt-4">{{ $users->links() }}</div>
        @endif
    </x-card>
</x-app-layout>
