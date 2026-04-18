<svg viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg" {{ $attributes }}>
    <defs>
        <linearGradient id="logoGrad" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#818cf8"/>
            <stop offset="50%" stop-color="#6366f1"/>
            <stop offset="100%" stop-color="#4338ca"/>
        </linearGradient>
    </defs>
    <rect x="1" y="1" width="38" height="38" rx="10" fill="url(#logoGrad)"/>
    <rect x="2" y="2" width="36" height="36" rx="9" fill="none" stroke="white" stroke-opacity="0.12" stroke-width="0.5"/>
    {{-- Document with folded corner --}}
    <path d="M12 8h10l6 6v18a2 2 0 01-2 2H14a2 2 0 01-2-2V10a2 2 0 012-2z" fill="white" fill-opacity="0.95"/>
    <path d="M22 8v6h6" fill="none" stroke="#6366f1" stroke-width="0.8" stroke-opacity="0.4"/>
    <path d="M22 8l6 6h-4a2 2 0 01-2-2V8z" fill="white" fill-opacity="0.7"/>
    {{-- Text lines --}}
    <rect x="15.5" y="17" width="9" height="1.4" rx="0.7" fill="#6366f1" fill-opacity="0.5"/>
    <rect x="15.5" y="20.5" width="7" height="1.4" rx="0.7" fill="#6366f1" fill-opacity="0.35"/>
    <rect x="15.5" y="24" width="5" height="1.4" rx="0.7" fill="#6366f1" fill-opacity="0.25"/>
    {{-- Checkmark badge --}}
    <circle cx="27" cy="28" r="5.5" fill="#4338ca"/>
    <circle cx="27" cy="28" r="5" fill="white" fill-opacity="0.15"/>
    <path d="M24.2 28l1.8 1.8 3.5-3.6" fill="none" stroke="white" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
