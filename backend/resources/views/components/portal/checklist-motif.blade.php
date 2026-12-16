{{-- Decorative "room ready" checklist rows (Worker sign-in). Ornamental only — no data. --}}
<svg class="mm-drift absolute left-1/2 top-1/2 hidden h-[44rem] w-[96rem] max-w-none -translate-x-1/2 -translate-y-1/2 text-fg-3 opacity-[0.28] md:block" viewBox="0 0 1536 704" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" style="-webkit-mask-image: radial-gradient(52% 60% at 50% 50%, transparent 38%, #000 80%); mask-image: radial-gradient(52% 60% at 50% 50%, transparent 38%, #000 80%);">
    {{-- Left stack of checklist rows --}}
    <g>
        @foreach ([64, 160, 256, 352, 448, 544] as $y)
            <rect x="40" y="{{ $y }}" width="420" height="48" rx="10" />
            <path d="M68 {{ $y + 24 }}l12 12 22-26" />
            <path d="M128 {{ $y + 24 }}h300" />
        @endforeach
    </g>
    {{-- Right stack, mirrored --}}
    <g transform="translate(1536 0) scale(-1 1)">
        @foreach ([64, 160, 256, 352, 448, 544] as $y)
            <rect x="40" y="{{ $y }}" width="420" height="48" rx="10" />
            <path d="M68 {{ $y + 24 }}l12 12 22-26" />
            <path d="M128 {{ $y + 24 }}h300" />
        @endforeach
    </g>
</svg>
