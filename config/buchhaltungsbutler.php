<?php

return [

    /*
    |--------------------------------------------------------------------------
    | BuchhaltungsButler API
    |--------------------------------------------------------------------------
    |
    | Per-company credentials (API Client, API Secret, customer API Key) are
    | stored in the database. Override the base URL only if BuchhaltungsButler
    | documents a different host for your environment.
    |
    */

    'base_url' => rtrim((string) env('BUCHHALTUNGSBUTLER_BASE_URL', 'https://webapp.buchhaltungsbutler.de/api/v1'), '/'),

];
