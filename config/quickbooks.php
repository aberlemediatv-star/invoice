<?php

$appUrl = rtrim((string) env('APP_URL', 'http://localhost'), '/');

return [

    'client_id' => env('QUICKBOOKS_CLIENT_ID'),
    'client_secret' => env('QUICKBOOKS_CLIENT_SECRET'),
    /** Must match the redirect URI in the Intuit Developer app exactly (scheme, host, path, no trailing slash). */
    'redirect_uri' => env('QUICKBOOKS_REDIRECT_URI') ?: $appUrl.'/integrations/quickbooks/callback',
    'environment' => env('QUICKBOOKS_ENVIRONMENT', 'sandbox'),

];
