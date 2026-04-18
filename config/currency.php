<?php

return [

    'frankfurter_url' => env('FRANKFURTER_URL', 'https://api.frankfurter.dev/v1'),

    'default_base' => env('CURRENCY_DEFAULT_BASE', 'EUR'),

    // Supported values: daily, hourly
    'sync_frequency' => env('CURRENCY_SYNC_FREQUENCY', 'daily'),

];
