@props([
    'user',
    'size' => 'md',
])

@php
    $sizeClasses = match ($size) {
        'xs' => 'w-8 h-8 text-xs rounded-lg',
        'sm' => 'w-10 h-10 text-sm rounded-lg',
        'lg' => 'w-20 h-20 text-2xl rounded-2xl',
        default => 'w-12 h-12 text-base rounded-xl',
    };

    $palette = match ($user?->role?->value) {
        'owner' => 'bg-emerald-100 text-emerald-800',
        'teacher' => 'bg-sky-100 text-sky-800',
        'accountant' => 'bg-amber-100 text-amber-800',
        'parent' => 'bg-violet-100 text-violet-800',
        default => 'bg-slate-200 text-slate-700',
    };

    $url = $user?->avatarUrl();
@endphp

@if ($url)
    <img src="{{ $url }}" alt="{{ $user->name }}" {{ $attributes->merge(['class' => "{$sizeClasses} object-cover shrink-0 ring-1 ring-slate-200"]) }}>
@else
    <span aria-hidden="true" {{ $attributes->merge(['class' => "{$sizeClasses} {$palette} inline-flex items-center justify-center font-bold shrink-0"]) }}>
        {{ $user?->initials() ?? 'U' }}
    </span>
@endif
