@php $gradId = 'psLogoGrad-'.uniqid(); @endphp
<svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" {{ $attributes }}>
    <defs>
        <linearGradient id="{{ $gradId }}" x1="0" y1="0" x2="100" y2="100" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#f43f5e"/>
            <stop offset="100%" stop-color="#b91c1c"/>
        </linearGradient>
    </defs>

    <rect x="2" y="2" width="96" height="96" rx="24" fill="url(#{{ $gradId }})"/>

    {{-- Speech bubble --}}
    <path d="M40 66 L28 84 L52 66 Z" fill="#ffffff"/>
    <rect x="20" y="24" width="60" height="44" rx="14" fill="#ffffff"/>

    {{-- Text lines --}}
    <rect x="30" y="34" width="34" height="4" rx="2" fill="#dc2626"/>
    <rect x="30" y="42" width="30" height="4" rx="2" fill="#dc2626"/>
    <rect x="30" y="50" width="24" height="4" rx="2" fill="#dc2626"/>

    {{-- Hashtag --}}
    <text x="28" y="64" font-family="Arial, Helvetica, sans-serif" font-weight="800" font-size="20" fill="#dc2626">#</text>

    {{-- Image glyph --}}
    <rect x="52" y="46" width="22" height="18" rx="4" fill="#dc2626"/>
    <circle cx="64" cy="51.5" r="2.2" fill="#ffffff"/>
    <path d="M55 61 L61 52 L67 61 Z" fill="#ffffff"/>
    <path d="M63 61 L69 55 L73 61 Z" fill="#ffffff"/>

    {{-- Sparkles --}}
    <path d="M78 12 C79.5 13.5 86.5 20.5 88 22 C86.5 23.5 79.5 30.5 78 32 C76.5 30.5 69.5 23.5 68 22 C69.5 20.5 76.5 13.5 78 12 Z" fill="#ffffff"/>
    <path d="M87 27 C87.75 27.75 91.25 31.25 92 32 C91.25 32.75 87.75 36.25 87 37 C86.25 36.25 82.75 32.75 82 32 C82.75 31.25 86.25 27.75 87 27 Z" fill="#ffffff"/>
</svg>
