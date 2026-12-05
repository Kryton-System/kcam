{{-- School letterhead: logo, English and Bangla name, address and contact. Expects $school. --}}
@php
    $logo = $school?->logoDataUri();
    $initial = mb_substr($school?->name ?? 'K', 0, 1);
    $contact = collect([
        $school?->eiin ? 'EIIN: '.$school->eiin : null,
        $school?->phone ? 'Phone: '.$school->phone : null,
        $school?->email,
    ])->filter()->implode(' | ');
@endphp
<div class="lh">
    @if ($logo)
        <img src="{{ $logo }}" alt="" class="lh-logo">
    @else
        <div class="lh-mark">{{ $initial }}</div>
    @endif
    <div class="lh-text">
        <p class="lh-name">{{ $school?->name ?? 'KCAM School' }}</p>
        @if ($school?->name_bn)
            <p class="lh-name-bn">{{ $school->name_bn }}</p>
        @endif
        @if ($school?->address)
            <p class="lh-meta">{{ $school->address }}@if ($school->address_bn) | {{ $school->address_bn }}@endif</p>
        @endif
        @if ($contact !== '')
            <p class="lh-meta">{{ $contact }}</p>
        @endif
    </div>
    <div class="lh-spacer"></div>
</div>
