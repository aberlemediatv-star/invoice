@props([
    'icon' => null,
    'alt' => '',
    /** Two-letter fallback when no SVG exists */
    'fallback' => null,
    /** md: card grid (48px), lg: page header next to title */
    'size' => 'md',
])

@php
    $file = match ($icon) {
        'zoho_books' => 'zoho',
        'sage_accounting' => 'sage',
        'buchhaltungsbutler' => 'buchhaltungsbutler',
        'quickbooks' => 'quickbooks',
        'cloud_import' => 'cloud',
        'server_credentials' => 'admin',
        'more_formats' => 'export_more',
        'lexware_office' => 'lexware_office',
        default => $icon,
    };
    $path = $file ? public_path('img/integrations/'.$file.'.svg') : '';
    $url = ($file && $path !== '' && is_file($path)) ? asset('img/integrations/'.$file.'.svg') : null;
    if ($fallback !== null && $fallback !== '') {
        $initials = mb_strtoupper(mb_substr($fallback, 0, 2));
    } elseif ($alt !== '') {
        $words = preg_split('/\s+/u', trim($alt), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $chars = '';
        foreach (array_slice($words, 0, 3) as $w) {
            if ($w === '') {
                continue;
            }
            $chars .= mb_strtoupper(mb_substr($w, 0, 1));
            if (mb_strlen($chars) >= 2) {
                break;
            }
        }
        $initials = mb_strlen($chars) >= 2 ? mb_substr($chars, 0, 2) : mb_strtoupper(mb_substr($alt, 0, 2));
    } else {
        $initials = '—';
    }
    $boxClass = match ($size) {
        'lg' => 'h-14 w-14 rounded-xl',
        default => 'h-12 w-12 rounded-lg',
    };
    $imgClass = match ($size) {
        'lg' => 'h-11 w-11',
        default => 'h-9 w-9',
    };
    $imgPx = $size === 'lg' ? 44 : 36;
    $initialText = $size === 'lg' ? 'text-xs' : 'text-[11px]';
@endphp

<div {{ $attributes->class('flex '.$boxClass.' shrink-0 items-center justify-center overflow-hidden border border-slate-200/80 bg-white shadow-sm') }}>
    @if ($url)
        <img src="{{ $url }}" alt="{{ $alt }}" class="{{ $imgClass }} object-contain p-0.5" loading="lazy" decoding="async" width="{{ $imgPx }}" height="{{ $imgPx }}" />
    @else
        <span class="select-none font-bold tracking-tight text-slate-500 {{ $initialText }}">{{ $initials }}</span>
    @endif
</div>
