<?php

/**
 * Optional JSON translation modules (backend).
 *
 * Each entry is a subdirectory of `lang/modules/` that may contain `{locale}.json`
 * files (same flat key format as the root `lang/{locale}.json`). These paths are
 * registered after the main `lang/` path so module strings override the base file
 * when keys collide — use modules for feature-scoped overrides or to split large
 * locales over time without changing __() call sites.
 *
 * Example layout:
 *   lang/modules/invoices/en.json
 *   lang/modules/invoices/de.json
 */
return [
    'paths' => [
        'invoices',
        'integrations',
        'settings',
        'reports',
        'customers',
    ],
];
