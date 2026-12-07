{{-- Round rubber-stamp seal with the school name, drawn as SVG in stamp-ink blue. Expects $school. --}}
@php
    $sealId = 'seal-'.\Illuminate\Support\Str::random(6);
    $sealName = mb_strtoupper($school?->name ?? 'KCAM School');
    $sealSize = $sealSize ?? 104;
@endphp
<svg class="doc-seal" width="{{ $sealSize }}" height="{{ $sealSize }}" viewBox="0 0 120 120" role="img" aria-label="{{ __('documents.seal') }}">
    <defs>
        <path id="{{ $sealId }}" d="M 60,60 m -43,0 a 43,43 0 1,1 86,0 a 43,43 0 1,1 -86,0" />
    </defs>
    <g fill="none" stroke="#1e3a8a" opacity="0.82">
        <circle cx="60" cy="60" r="56" stroke-width="2.6" />
        <circle cx="60" cy="60" r="51" stroke-width="0.9" />
        <circle cx="60" cy="60" r="31" stroke-width="1.2" />
    </g>
    <text fill="#1e3a8a" opacity="0.85" font-size="9.2" font-weight="700" letter-spacing="1.4" font-family="Arial, sans-serif">
        <textPath href="#{{ $sealId }}" startOffset="0">{{ \Illuminate\Support\Str::limit($sealName, 38, '') }} &#9733;</textPath>
    </text>
    <g fill="#1e3a8a" opacity="0.85" font-family="Arial, sans-serif" text-anchor="middle" font-weight="700">
        <text x="60" y="54" font-size="8">{{ $school?->eiin ? 'EIIN '.$school->eiin : 'ESTD' }}</text>
        <text x="60" y="66" font-size="11">&#9733; &#9733; &#9733;</text>
        <text x="60" y="77" font-size="7">{{ mb_strtoupper(__('documents.seal_word')) }}</text>
    </g>
</svg>
