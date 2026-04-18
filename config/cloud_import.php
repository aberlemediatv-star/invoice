<?php

return [

    /*
    |--------------------------------------------------------------------------
    | OAuth clients (set in .env per provider you enable)
    |--------------------------------------------------------------------------
    */

    'providers' => [
        'dropbox' => [
            'label' => 'Dropbox',
            'auth_url' => 'https://www.dropbox.com/oauth2/authorize',
            'token_url' => 'https://api.dropboxapi.com/oauth2/token',
            'revoke_url' => 'https://api.dropboxapi.com/2/auth/token/revoke',
            'scopes' => [
                'files.metadata.read',
                'files.content.read',
                'files.content.write',
            ],
            'uses_pkce' => true,
        ],
        'google_drive' => [
            'label' => 'Google Drive',
            'auth_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token_url' => 'https://oauth2.googleapis.com/token',
            'scopes' => [
                'https://www.googleapis.com/auth/drive',
            ],
            'uses_pkce' => true,
        ],
        'onedrive' => [
            'label' => 'Microsoft OneDrive',
            'auth_url' => 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize',
            'token_url' => 'https://login.microsoftonline.com/common/oauth2/v2.0/token',
            'scopes' => [
                'Files.ReadWrite',
                'offline_access',
            ],
            'uses_pkce' => true,
        ],
        'box' => [
            'label' => 'Box',
            'auth_url' => 'https://account.box.com/api/oauth2/authorize',
            'token_url' => 'https://api.box.com/oauth2/token',
            'scopes' => [],
            'uses_pkce' => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Export folder (created automatically on first export, per connection)
    |--------------------------------------------------------------------------
    */
    'export_folder_name' => 'IMH Invoicer Exports',

    'client_ids' => [
        'dropbox' => env('CLOUD_IMPORT_DROPBOX_CLIENT_ID'),
        'google_drive' => env('CLOUD_IMPORT_GOOGLE_CLIENT_ID'),
        'onedrive' => env('CLOUD_IMPORT_MICROSOFT_CLIENT_ID'),
        'box' => env('CLOUD_IMPORT_BOX_CLIENT_ID'),
    ],

    'client_secrets' => [
        'dropbox' => env('CLOUD_IMPORT_DROPBOX_CLIENT_SECRET'),
        'google_drive' => env('CLOUD_IMPORT_GOOGLE_CLIENT_SECRET'),
        'onedrive' => env('CLOUD_IMPORT_MICROSOFT_CLIENT_SECRET'),
        'box' => env('CLOUD_IMPORT_BOX_CLIENT_SECRET'),
    ],

    /*
    | File extensions to import from cloud folders (lowercase).
    */
    'allowed_extensions' => ['pdf', 'xml', 'png', 'jpg', 'jpeg', 'tiff', 'tif'],

];
