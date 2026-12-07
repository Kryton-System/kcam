{{--
    Signature row with the school seal in the middle.
    $signers: list of ['label' => string, 'name' => ?string, 'principal' => bool].
    The principal's uploaded signature image is printed above the line when present.
--}}
@php
    $signatureImage = $school?->signatureDataUri();
    $signers = $signers ?? [];
    $middle = intdiv(count($signers), 2);
@endphp
<div class="sign-row">
    @foreach ($signers as $index => $signer)
        @if ($index === $middle && count($signers) > 1)
            <div class="sign-seal">@include('documents.seal')</div>
        @endif
        <div class="sign-box">
            <div class="sign-ink">
                @if (! empty($signer['principal']) && $signatureImage)
                    <img src="{{ $signatureImage }}" alt="" class="sign-img">
                @endif
            </div>
            <div class="sign-line">
                @if (! empty($signer['name']) || (! empty($signer['principal']) && $school?->principal_name))
                    <span class="sign-name">{{ $signer['name'] ?? $school->principal_name }}</span>
                @endif
                <span class="sign-label">{{ $signer['label'] }}</span>
            </div>
        </div>
    @endforeach
    @if (count($signers) === 1)
        <div class="sign-seal">@include('documents.seal')</div>
    @endif
</div>
