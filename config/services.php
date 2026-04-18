<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'playwright' => [
        'enabled' => (bool) env('PLAYWRIGHT_ENABLED', false),
    ],

    'inbound_email' => [
        'webhook_secret' => env('INBOUND_EMAIL_WEBHOOK_SECRET'),
    ],

    'ocr' => [
        'enabled' => (bool) env('OCR_ENABLED', true),
        'languages' => env('OCR_LANGUAGES', 'deu+eng'),
        'max_pages' => (int) env('OCR_MAX_PAGES', 5),
        'dpi' => (int) env('OCR_DPI', 400),
        'dual_psm' => (bool) env('OCR_DUAL_PSM', true),
        'tesseract_bin' => env('OCR_TESSERACT_BIN', 'tesseract'),
        'pdftoppm_bin' => env('OCR_PDFTOPPM_BIN', 'pdftoppm'),
        /** Seconds to keep queued preview OCR results in cache (for Livewire polling). */
        'preview_cache_ttl' => (int) env('OCR_PREVIEW_CACHE_TTL', 600),
    ],

    /*
    | PDF tools (optional). qpdf is used to split multi-page PDFs into new invoice files.
    | Install: macOS `brew install qpdf`, Debian/Ubuntu `apt install qpdf`
    */
    'pdf' => [
        'qpdf_bin' => env('PDF_QPDF_BIN', 'qpdf'),
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'translation_model' => env('OPENAI_TRANSLATION_MODEL', 'gpt-4o-mini'),
    ],

    'deepl' => [
        'api_key' => env('DEEPL_API_KEY'),
    ],

    'mymemory' => [
        'email' => env('MYMEMORY_EMAIL'),
    ],

    'lingva' => [
        'url' => env('LINGVA_URL', 'https://lingva.ml'),
    ],

];

