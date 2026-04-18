<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Admin-managed integration keys
    |--------------------------------------------------------------------------
    |
    | Each field maps a Laravel config dot path. Values saved in the database
    | override .env defaults for the current request (see IntegrationConfigHydrator).
    |
    */

    'groups' => [
        'cloud_import' => [
            'label' => 'Cloud import (OAuth)',
            'description' => 'Dropbox, Google Drive, OneDrive, and Box app credentials. Redirect URL pattern: {APP_URL}/cloud-import/oauth/{provider}/callback',
            'fields' => [
                ['key' => 'cloud_import.client_ids.dropbox', 'label' => 'Dropbox client ID', 'secret' => false],
                ['key' => 'cloud_import.client_secrets.dropbox', 'label' => 'Dropbox client secret', 'secret' => true],
                ['key' => 'cloud_import.client_ids.google_drive', 'label' => 'Google Drive client ID', 'secret' => false],
                ['key' => 'cloud_import.client_secrets.google_drive', 'label' => 'Google Drive client secret', 'secret' => true],
                ['key' => 'cloud_import.client_ids.onedrive', 'label' => 'Microsoft OneDrive client ID', 'secret' => false],
                ['key' => 'cloud_import.client_secrets.onedrive', 'label' => 'Microsoft OneDrive client secret', 'secret' => true],
                ['key' => 'cloud_import.client_ids.box', 'label' => 'Box client ID', 'secret' => false],
                ['key' => 'cloud_import.client_secrets.box', 'label' => 'Box client secret', 'secret' => true],
            ],
        ],
        'quickbooks' => [
            'label' => 'QuickBooks Online',
            'description' => 'Intuit OAuth app. Callback: {APP_URL}/integrations/quickbooks/callback',
            'fields' => [
                ['key' => 'quickbooks.client_id', 'label' => 'Client ID', 'secret' => false],
                ['key' => 'quickbooks.client_secret', 'label' => 'Client secret', 'secret' => true],
                ['key' => 'quickbooks.redirect_uri', 'label' => 'Redirect URI', 'secret' => false],
                ['key' => 'quickbooks.environment', 'label' => 'Environment (sandbox or production)', 'secret' => false],
            ],
        ],
        'accounting_oauth_xero' => [
            'label' => 'Xero (OAuth push)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/xero/callback',
            'fields' => [
                ['key' => 'accounting_oauth.xero.client_id', 'label' => 'Xero client ID', 'secret' => false],
                ['key' => 'accounting_oauth.xero.client_secret', 'label' => 'Xero client secret', 'secret' => true],
                ['key' => 'accounting_oauth.xero.redirect_uri', 'label' => 'Xero redirect URI', 'secret' => false],
            ],
        ],
        'accounting_oauth_zoho' => [
            'label' => 'Zoho Books (OAuth push)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/zoho_books/callback — use accounts.zoho.eu for EU data centres.',
            'fields' => [
                ['key' => 'accounting_oauth.zoho_books.client_id', 'label' => 'Zoho client ID', 'secret' => false],
                ['key' => 'accounting_oauth.zoho_books.client_secret', 'label' => 'Zoho client secret', 'secret' => true],
                ['key' => 'accounting_oauth.zoho_books.redirect_uri', 'label' => 'Zoho redirect URI', 'secret' => false],
                ['key' => 'accounting_oauth.zoho_books.accounts_host', 'label' => 'Zoho accounts host (e.g. https://accounts.zoho.com)', 'secret' => false],
            ],
        ],
        'accounting_oauth_freshbooks' => [
            'label' => 'FreshBooks (OAuth push)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/freshbooks/callback',
            'fields' => [
                ['key' => 'accounting_oauth.freshbooks.client_id', 'label' => 'FreshBooks client ID', 'secret' => false],
                ['key' => 'accounting_oauth.freshbooks.client_secret', 'label' => 'FreshBooks client secret', 'secret' => true],
                ['key' => 'accounting_oauth.freshbooks.redirect_uri', 'label' => 'FreshBooks redirect URI', 'secret' => false],
            ],
        ],
        'accounting_oauth_freeagent' => [
            'label' => 'FreeAgent (OAuth push)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/freeagent/callback',
            'fields' => [
                ['key' => 'accounting_oauth.freeagent.client_id', 'label' => 'FreeAgent client ID', 'secret' => false],
                ['key' => 'accounting_oauth.freeagent.client_secret', 'label' => 'FreeAgent client secret', 'secret' => true],
                ['key' => 'accounting_oauth.freeagent.redirect_uri', 'label' => 'FreeAgent redirect URI', 'secret' => false],
            ],
        ],
        'accounting_oauth_moneybird' => [
            'label' => 'Moneybird (OAuth push)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/moneybird/callback',
            'fields' => [
                ['key' => 'accounting_oauth.moneybird.client_id', 'label' => 'Moneybird client ID', 'secret' => false],
                ['key' => 'accounting_oauth.moneybird.client_secret', 'label' => 'Moneybird client secret', 'secret' => true],
                ['key' => 'accounting_oauth.moneybird.redirect_uri', 'label' => 'Moneybird redirect URI', 'secret' => false],
            ],
        ],
        'accounting_oauth_bexio' => [
            'label' => 'Bexio (OAuth push)',
            'description' => 'OpenID: {APP_URL}/integrations/accounting/bexio/callback',
            'fields' => [
                ['key' => 'accounting_oauth.bexio.client_id', 'label' => 'Bexio client ID', 'secret' => false],
                ['key' => 'accounting_oauth.bexio.client_secret', 'label' => 'Bexio client secret', 'secret' => true],
                ['key' => 'accounting_oauth.bexio.redirect_uri', 'label' => 'Bexio redirect URI', 'secret' => false],
            ],
        ],
        'accounting_oauth_wave' => [
            'label' => 'Wave (OAuth push)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/wave/callback',
            'fields' => [
                ['key' => 'accounting_oauth.wave.client_id', 'label' => 'Wave client ID', 'secret' => false],
                ['key' => 'accounting_oauth.wave.client_secret', 'label' => 'Wave client secret', 'secret' => true],
                ['key' => 'accounting_oauth.wave.redirect_uri', 'label' => 'Wave redirect URI', 'secret' => false],
            ],
        ],
        'accounting_oauth_exact_online' => [
            'label' => 'Exact Online (OAuth push)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/exact_online/callback — set API host per region (e.g. start.exactonline.nl, .com, .de).',
            'fields' => [
                ['key' => 'accounting_oauth.exact_online.client_id', 'label' => 'Exact client ID', 'secret' => false],
                ['key' => 'accounting_oauth.exact_online.client_secret', 'label' => 'Exact client secret', 'secret' => true],
                ['key' => 'accounting_oauth.exact_online.redirect_uri', 'label' => 'Exact redirect URI', 'secret' => false],
                ['key' => 'accounting_oauth.exact_online.api_host', 'label' => 'Exact API host (e.g. https://start.exactonline.nl)', 'secret' => false],
            ],
        ],
        'accounting_oauth_holded' => [
            'label' => 'Holded (OAuth push)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/holded/callback',
            'fields' => [
                ['key' => 'accounting_oauth.holded.client_id', 'label' => 'Holded client ID', 'secret' => false],
                ['key' => 'accounting_oauth.holded.client_secret', 'label' => 'Holded client secret', 'secret' => true],
                ['key' => 'accounting_oauth.holded.redirect_uri', 'label' => 'Holded redirect URI', 'secret' => false],
            ],
        ],
        'accounting_oauth_fortnox' => [
            'label' => 'Fortnox (OAuth push)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/fortnox/callback',
            'fields' => [
                ['key' => 'accounting_oauth.fortnox.client_id', 'label' => 'Fortnox client ID', 'secret' => false],
                ['key' => 'accounting_oauth.fortnox.client_secret', 'label' => 'Fortnox client secret', 'secret' => true],
                ['key' => 'accounting_oauth.fortnox.redirect_uri', 'label' => 'Fortnox redirect URI', 'secret' => false],
            ],
        ],
        'accounting_oauth_pennylane' => [
            'label' => 'Pennylane (OAuth push)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/pennylane/callback',
            'fields' => [
                ['key' => 'accounting_oauth.pennylane.client_id', 'label' => 'Pennylane client ID', 'secret' => false],
                ['key' => 'accounting_oauth.pennylane.client_secret', 'label' => 'Pennylane client secret', 'secret' => true],
                ['key' => 'accounting_oauth.pennylane.redirect_uri', 'label' => 'Pennylane redirect URI', 'secret' => false],
            ],
        ],
        'accounting_oauth_visma_eaccounting' => [
            'label' => 'Visma eAccounting (OAuth push)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/visma_eaccounting/callback',
            'fields' => [
                ['key' => 'accounting_oauth.visma_eaccounting.client_id', 'label' => 'Visma client ID', 'secret' => false],
                ['key' => 'accounting_oauth.visma_eaccounting.client_secret', 'label' => 'Visma client secret', 'secret' => true],
                ['key' => 'accounting_oauth.visma_eaccounting.redirect_uri', 'label' => 'Visma redirect URI', 'secret' => false],
            ],
        ],
        'accounting_oauth_sage_accounting' => [
            'label' => 'Sage Accounting (OAuth push)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/sage_accounting/callback — token URL varies by region (GB default).',
            'fields' => [
                ['key' => 'accounting_oauth.sage_accounting.client_id', 'label' => 'Sage client ID', 'secret' => false],
                ['key' => 'accounting_oauth.sage_accounting.client_secret', 'label' => 'Sage client secret', 'secret' => true],
                ['key' => 'accounting_oauth.sage_accounting.redirect_uri', 'label' => 'Sage redirect URI', 'secret' => false],
                ['key' => 'accounting_oauth.sage_accounting.token_url', 'label' => 'Sage token URL', 'secret' => false],
                ['key' => 'accounting_oauth.sage_accounting.api_base', 'label' => 'Sage API base URL', 'secret' => false],
            ],
        ],
        'accounting_oauth_teamleader' => [
            'label' => 'Teamleader Focus (OAuth push)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/teamleader/callback',
            'fields' => [
                ['key' => 'accounting_oauth.teamleader.client_id', 'label' => 'Teamleader client ID', 'secret' => false],
                ['key' => 'accounting_oauth.teamleader.client_secret', 'label' => 'Teamleader client secret', 'secret' => true],
                ['key' => 'accounting_oauth.teamleader.redirect_uri', 'label' => 'Teamleader redirect URI', 'secret' => false],
            ],
        ],
        'accounting_oauth_myob' => [
            'label' => 'MYOB Business (OAuth)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/myob/callback — APAC MYOB Business API.',
            'fields' => [
                ['key' => 'accounting_oauth.myob.client_id', 'label' => 'MYOB client ID', 'secret' => false],
                ['key' => 'accounting_oauth.myob.client_secret', 'label' => 'MYOB client secret', 'secret' => true],
                ['key' => 'accounting_oauth.myob.redirect_uri', 'label' => 'MYOB redirect URI', 'secret' => false],
            ],
        ],
        'accounting_oauth_twinfield' => [
            'label' => 'Twinfield (OAuth)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/twinfield/callback — Wolters Kluwer (EU).',
            'fields' => [
                ['key' => 'accounting_oauth.twinfield.client_id', 'label' => 'Twinfield client ID', 'secret' => false],
                ['key' => 'accounting_oauth.twinfield.client_secret', 'label' => 'Twinfield client secret', 'secret' => true],
                ['key' => 'accounting_oauth.twinfield.redirect_uri', 'label' => 'Twinfield redirect URI', 'secret' => false],
            ],
        ],
        'accounting_oauth_d365_bc' => [
            'label' => 'Dynamics 365 Business Central (OAuth)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/d365_business_central/callback — Azure AD app registration.',
            'fields' => [
                ['key' => 'accounting_oauth.d365_business_central.client_id', 'label' => 'Azure app (client) ID', 'secret' => false],
                ['key' => 'accounting_oauth.d365_business_central.client_secret', 'label' => 'Azure client secret', 'secret' => true],
                ['key' => 'accounting_oauth.d365_business_central.redirect_uri', 'label' => 'Redirect URI', 'secret' => false],
                ['key' => 'accounting_oauth.d365_business_central.azure_tenant', 'label' => 'Azure tenant (organizations or GUID)', 'secret' => false],
            ],
        ],
        'accounting_oauth_fic' => [
            'label' => 'Fatture in Cloud (OAuth)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/fatture_in_cloud/callback — Italian e-invoicing API v2.',
            'fields' => [
                ['key' => 'accounting_oauth.fatture_in_cloud.client_id', 'label' => 'Fatture in Cloud client ID', 'secret' => false],
                ['key' => 'accounting_oauth.fatture_in_cloud.client_secret', 'label' => 'Fatture in Cloud client secret', 'secret' => true],
                ['key' => 'accounting_oauth.fatture_in_cloud.redirect_uri', 'label' => 'Redirect URI', 'secret' => false],
            ],
        ],
        'accounting_oauth_odoo' => [
            'label' => 'Odoo (OAuth)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/odoo/callback — set authorize/token URLs from your Odoo OAuth provider or module.',
            'fields' => [
                ['key' => 'accounting_oauth.odoo.client_id', 'label' => 'Odoo OAuth client ID', 'secret' => false],
                ['key' => 'accounting_oauth.odoo.client_secret', 'label' => 'Odoo OAuth client secret', 'secret' => true],
                ['key' => 'accounting_oauth.odoo.redirect_uri', 'label' => 'Redirect URI', 'secret' => false],
                ['key' => 'accounting_oauth.odoo.authorize_url', 'label' => 'OAuth authorize URL', 'secret' => false],
                ['key' => 'accounting_oauth.odoo.token_url', 'label' => 'OAuth token URL', 'secret' => false],
                ['key' => 'accounting_oauth.odoo.scope', 'label' => 'OAuth scope (optional)', 'secret' => false],
            ],
        ],
        'accounting_oauth_invoiced' => [
            'label' => 'Invoiced (OAuth)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/invoiced/callback — use sandbox.invoiced.com base in sandbox.',
            'fields' => [
                ['key' => 'accounting_oauth.invoiced.client_id', 'label' => 'Invoiced client ID', 'secret' => false],
                ['key' => 'accounting_oauth.invoiced.client_secret', 'label' => 'Invoiced client secret', 'secret' => true],
                ['key' => 'accounting_oauth.invoiced.redirect_uri', 'label' => 'Redirect URI', 'secret' => false],
                ['key' => 'accounting_oauth.invoiced.oauth_base', 'label' => 'OAuth base (e.g. https://invoiced.com)', 'secret' => false],
            ],
        ],
        'accounting_oauth_acumatica' => [
            'label' => 'Acumatica (OAuth)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/acumatica/callback — identity URL from your Acumatica site.',
            'fields' => [
                ['key' => 'accounting_oauth.acumatica.client_id', 'label' => 'Acumatica client ID', 'secret' => false],
                ['key' => 'accounting_oauth.acumatica.client_secret', 'label' => 'Acumatica client secret', 'secret' => true],
                ['key' => 'accounting_oauth.acumatica.redirect_uri', 'label' => 'Redirect URI', 'secret' => false],
                ['key' => 'accounting_oauth.acumatica.identity_base', 'label' => 'Identity / OpenID base URL', 'secret' => false],
            ],
        ],
        'accounting_oauth_quaderno' => [
            'label' => 'Quaderno (OAuth)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/quaderno/callback — tax & invoicing; use sandbox host for testing.',
            'fields' => [
                ['key' => 'accounting_oauth.quaderno.client_id', 'label' => 'Quaderno client ID', 'secret' => false],
                ['key' => 'accounting_oauth.quaderno.client_secret', 'label' => 'Quaderno client secret', 'secret' => true],
                ['key' => 'accounting_oauth.quaderno.redirect_uri', 'label' => 'Redirect URI', 'secret' => false],
                ['key' => 'accounting_oauth.quaderno.oauth_base', 'label' => 'OAuth base (e.g. https://quadernoapp.com)', 'secret' => false],
            ],
        ],
        'accounting_oauth_tipalti' => [
            'label' => 'Tipalti (OAuth)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/tipalti/callback — AP / mass payments.',
            'fields' => [
                ['key' => 'accounting_oauth.tipalti.client_id', 'label' => 'Tipalti client ID', 'secret' => false],
                ['key' => 'accounting_oauth.tipalti.client_secret', 'label' => 'Tipalti client secret', 'secret' => true],
                ['key' => 'accounting_oauth.tipalti.redirect_uri', 'label' => 'Redirect URI', 'secret' => false],
                ['key' => 'accounting_oauth.tipalti.sso_base', 'label' => 'SSO base (e.g. https://sso.tipalti.com)', 'secret' => false],
            ],
        ],
        'accounting_oauth_airwallex' => [
            'label' => 'Airwallex (OAuth)',
            'description' => 'Callback: {APP_URL}/integrations/accounting/airwallex/callback — partner connections; use demo.airwallex.com for sandbox.',
            'fields' => [
                ['key' => 'accounting_oauth.airwallex.client_id', 'label' => 'Airwallex client ID', 'secret' => false],
                ['key' => 'accounting_oauth.airwallex.client_secret', 'label' => 'Airwallex client secret', 'secret' => true],
                ['key' => 'accounting_oauth.airwallex.redirect_uri', 'label' => 'Redirect URI', 'secret' => false],
                ['key' => 'accounting_oauth.airwallex.oauth_base', 'label' => 'OAuth base (e.g. https://www.airwallex.com)', 'secret' => false],
            ],
        ],
        'accounting_oauth_lexware_office' => [
            'label' => 'Lexware Office — Partner API (OAuth)',
            'description' => 'Haufe Lexware Partner API. Sandbox: authorization https://app.lexware-sandbox.de — API https://api.lexware-sandbox.io — Callback: {APP_URL}/integrations/accounting/lexware_office/callback',
            'fields' => [
                ['key' => 'accounting_oauth.lexware_office.client_id', 'label' => 'Lexware client ID', 'secret' => false],
                ['key' => 'accounting_oauth.lexware_office.client_secret', 'label' => 'Lexware client secret', 'secret' => true],
                ['key' => 'accounting_oauth.lexware_office.redirect_uri', 'label' => 'Redirect URI', 'secret' => false],
                ['key' => 'accounting_oauth.lexware_office.authorization_base', 'label' => 'Authorization server base', 'secret' => false],
                ['key' => 'accounting_oauth.lexware_office.api_base', 'label' => 'Resource API base', 'secret' => false],
                ['key' => 'accounting_oauth.lexware_office.scope', 'label' => 'OAuth scopes (space-separated)', 'secret' => false],
            ],
        ],
        'r2' => [
            'label' => 'Cloudflare R2 (S3 disk)',
            'description' => 'Used when FILESYSTEM_DISK=r2. Endpoint: https://<accountid>.r2.cloudflarestorage.com',
            'fields' => [
                ['key' => 'filesystems.disks.r2.key', 'label' => 'Access key ID', 'secret' => false],
                ['key' => 'filesystems.disks.r2.secret', 'label' => 'Secret access key', 'secret' => true],
                ['key' => 'filesystems.disks.r2.region', 'label' => 'Region (often auto)', 'secret' => false],
                ['key' => 'filesystems.disks.r2.bucket', 'label' => 'Bucket', 'secret' => false],
                ['key' => 'filesystems.disks.r2.endpoint', 'label' => 'Endpoint URL', 'secret' => false],
                ['key' => 'filesystems.disks.r2.url', 'label' => 'Public URL (optional)', 'secret' => false],
            ],
        ],
        'scout' => [
            'label' => 'Laravel Scout (search)',
            'description' => 'Driver and credentials for invoice search indexing.',
            'fields' => [
                ['key' => 'scout.driver', 'label' => 'Driver (collection, meilisearch, algolia, …)', 'secret' => false],
                ['key' => 'scout.meilisearch.host', 'label' => 'Meilisearch host', 'secret' => false],
                ['key' => 'scout.meilisearch.key', 'label' => 'Meilisearch API key', 'secret' => true],
                ['key' => 'scout.algolia.id', 'label' => 'Algolia application ID', 'secret' => false],
                ['key' => 'scout.algolia.secret', 'label' => 'Algolia admin API key', 'secret' => true],
            ],
        ],
        'mail' => [
            'label' => 'Outbound email (SMTP)',
            'description' => 'Overrides default mailer SMTP credentials when set.',
            'fields' => [
                ['key' => 'mail.mailers.smtp.host', 'label' => 'SMTP host', 'secret' => false],
                ['key' => 'mail.mailers.smtp.port', 'label' => 'SMTP port', 'secret' => false],
                ['key' => 'mail.mailers.smtp.username', 'label' => 'SMTP username', 'secret' => false],
                ['key' => 'mail.mailers.smtp.password', 'label' => 'SMTP password', 'secret' => true],
                ['key' => 'mail.from.address', 'label' => 'Default From address', 'secret' => false],
                ['key' => 'mail.from.name', 'label' => 'Default From name', 'secret' => false],
            ],
        ],
        'transactional_email' => [
            'label' => 'Transactional APIs',
            'description' => 'Postmark, Resend, or similar (config/services.php).',
            'fields' => [
                ['key' => 'services.postmark.key', 'label' => 'Postmark API token', 'secret' => true],
                ['key' => 'services.resend.key', 'label' => 'Resend API key', 'secret' => true],
            ],
        ],
        'currency' => [
            'label' => 'Currency rates',
            'fields' => [
                ['key' => 'currency.frankfurter_url', 'label' => 'Frankfurter API base URL', 'secret' => false],
                ['key' => 'currency.default_base', 'label' => 'Default base currency code', 'secret' => false],
                ['key' => 'currency.sync_frequency', 'label' => 'Rate sync frequency (daily or hourly)', 'secret' => false],
            ],
        ],
        'playwright' => [
            'label' => 'Playwright (collectors)',
            'fields' => [
                ['key' => 'services.playwright.enabled', 'label' => 'Enabled (true / false)', 'secret' => false],
            ],
        ],
        'sanctum' => [
            'label' => 'Sanctum (SPA API)',
            'description' => 'Comma-separated hostnames for cookie auth with the API.',
            'fields' => [
                ['key' => 'sanctum.stateful', 'label' => 'Stateful domains (comma-separated)', 'secret' => false],
            ],
        ],
    ],

];
