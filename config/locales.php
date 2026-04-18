<?php

use App\Services\Invoices\CountryInvoiceConfig;

/**
 * UI labels and regional grouping for the locale switcher and company default locale.
 * Labels default to invoice language names; override here when the UI should read differently.
 *
 * Union of groups' locales must equal config('app.supported_locales') (same set of codes).
 */
$invoiceLabels = CountryInvoiceConfig::languages();

return [
    'labels' => $invoiceLabels,

    /*
    |--------------------------------------------------------------------------
    | Optgroups for long locale lists (mobile-friendly scanning).
    | Union of all "locales" must equal supported_locales (order within groups is preserved).
    |--------------------------------------------------------------------------
    */
    'groups' => [
        [
            'label' => 'Europe & Americas',
            'locales' => ['en', 'de', 'fr', 'es', 'pt', 'it', 'nl', 'pl', 'ru', 'uk', 'sv', 'no', 'da', 'fi', 'tr'],
        ],
        [
            'label' => 'Africa',
            'locales' => ['af', 'sw'],
        ],
        [
            'label' => 'Middle East & South Asia',
            'locales' => ['ar', 'hi', 'ur', 'bn', 'pa', 'te'],
        ],
        [
            'label' => 'Asia–Pacific',
            'locales' => ['th', 'my', 'lo', 'zh', 'zh_TW', 'ja', 'ko', 'fil', 'id', 'ms', 'vi'],
        ],
    ],
];
