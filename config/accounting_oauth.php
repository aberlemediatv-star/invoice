<?php

$appUrl = rtrim((string) env('APP_URL', 'http://localhost'), '/');
$exactHost = rtrim((string) env('EXACT_ONLINE_API_HOST', 'https://start.exactonline.nl'), '/');

return [

    'xero' => [
        'client_id' => env('XERO_CLIENT_ID'),
        'client_secret' => env('XERO_CLIENT_SECRET'),
        'redirect_uri' => env('XERO_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/xero/callback',
        'authorize_url' => 'https://login.xero.com/identity/connect/authorize',
        'token_url' => 'https://identity.xero.com/connect/token',
        'scope' => 'openid profile email accounting.transactions accounting.contacts offline_access',
    ],

    'zoho_books' => [
        'client_id' => env('ZOHO_BOOKS_CLIENT_ID'),
        'client_secret' => env('ZOHO_BOOKS_CLIENT_SECRET'),
        'redirect_uri' => env('ZOHO_BOOKS_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/zoho_books/callback',
        'accounts_host' => env('ZOHO_BOOKS_ACCOUNTS_HOST', 'https://accounts.zoho.com'),
        'scope' => 'ZohoBooks.fullaccess.all',
    ],

    'freshbooks' => [
        'client_id' => env('FRESHBOOKS_CLIENT_ID'),
        'client_secret' => env('FRESHBOOKS_CLIENT_SECRET'),
        'redirect_uri' => env('FRESHBOOKS_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/freshbooks/callback',
        'authorize_url' => 'https://auth.freshbooks.com/oauth/authorize',
        'token_url' => 'https://api.freshbooks.com/auth/oauth/token',
    ],

    'freeagent' => [
        'client_id' => env('FREEAGENT_CLIENT_ID'),
        'client_secret' => env('FREEAGENT_CLIENT_SECRET'),
        'redirect_uri' => env('FREEAGENT_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/freeagent/callback',
        'authorize_url' => 'https://api.freeagent.com/v2/approve_app',
        'token_url' => 'https://api.freeagent.com/v2/token_endpoint',
    ],

    'moneybird' => [
        'client_id' => env('MONEYBIRD_CLIENT_ID'),
        'client_secret' => env('MONEYBIRD_CLIENT_SECRET'),
        'redirect_uri' => env('MONEYBIRD_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/moneybird/callback',
        'authorize_url' => 'https://moneybird.com/oauth/authorize',
        'token_url' => 'https://moneybird.com/oauth/token',
    ],

    'bexio' => [
        'client_id' => env('BEXIO_CLIENT_ID'),
        'client_secret' => env('BEXIO_CLIENT_SECRET'),
        'redirect_uri' => env('BEXIO_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/bexio/callback',
        'authorize_url' => 'https://auth.bexio.com/realms/bexio/protocol/openid-connect/auth',
        'token_url' => 'https://auth.bexio.com/realms/bexio/protocol/openid-connect/token',
        'scope' => 'openid profile email offline_access',
    ],

    'wave' => [
        'client_id' => env('WAVE_CLIENT_ID'),
        'client_secret' => env('WAVE_CLIENT_SECRET'),
        'redirect_uri' => env('WAVE_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/wave/callback',
        'authorize_url' => 'https://api.waveapps.com/oauth2/authorize',
        'token_url' => 'https://api.waveapps.com/oauth2/token',
    ],

    'exact_online' => [
        'client_id' => env('EXACT_ONLINE_CLIENT_ID'),
        'client_secret' => env('EXACT_ONLINE_CLIENT_SECRET'),
        'redirect_uri' => env('EXACT_ONLINE_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/exact_online/callback',
        'api_host' => $exactHost,
        'authorize_url' => $exactHost.'/api/oauth2/auth',
        'token_url' => $exactHost.'/api/oauth2/token',
        'scope' => env('EXACT_ONLINE_SCOPE', 'read write'),
    ],

    'holded' => [
        'client_id' => env('HOLDED_CLIENT_ID'),
        'client_secret' => env('HOLDED_CLIENT_SECRET'),
        'redirect_uri' => env('HOLDED_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/holded/callback',
        'authorize_url' => 'https://app.holded.com/oauth/authorize',
        'token_url' => 'https://api.holded.com/oauth/token',
        'scope' => env('HOLDED_SCOPE', 'invoicing.read invoicing.write offline'),
    ],

    'fortnox' => [
        'client_id' => env('FORTNOX_CLIENT_ID'),
        'client_secret' => env('FORTNOX_CLIENT_SECRET'),
        'redirect_uri' => env('FORTNOX_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/fortnox/callback',
        'authorize_url' => 'https://apps.fortnox.se/oauth-v1/auth',
        'token_url' => 'https://apps.fortnox.se/oauth-v1/token',
        'scope' => env('FORTNOX_SCOPE', 'supplierinvoice companyinformation'),
    ],

    'pennylane' => [
        'client_id' => env('PENNYLANE_CLIENT_ID'),
        'client_secret' => env('PENNYLANE_CLIENT_SECRET'),
        'redirect_uri' => env('PENNYLANE_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/pennylane/callback',
        'authorize_url' => 'https://app.pennylane.com/oauth/authorize',
        'token_url' => 'https://app.pennylane.com/oauth/token',
        'scope' => env('PENNYLANE_SCOPE', 'read write'),
    ],

    'visma_eaccounting' => [
        'client_id' => env('VISMA_EACCOUNTING_CLIENT_ID'),
        'client_secret' => env('VISMA_EACCOUNTING_CLIENT_SECRET'),
        'redirect_uri' => env('VISMA_EACCOUNTING_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/visma_eaccounting/callback',
        'authorize_url' => 'https://identity.vismaonline.com/connect/authorize',
        'token_url' => 'https://identity.vismaonline.com/connect/token',
        'scope' => env('VISMA_EACCOUNTING_SCOPE', 'ea:api offline_access openid profile ea:purchase'),
    ],

    'sage_accounting' => [
        'client_id' => env('SAGE_ACCOUNTING_CLIENT_ID'),
        'client_secret' => env('SAGE_ACCOUNTING_CLIENT_SECRET'),
        'redirect_uri' => env('SAGE_ACCOUNTING_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/sage_accounting/callback',
        'authorize_url' => 'https://www.sageone.com/oauth2/auth/central',
        'token_url' => env('SAGE_ACCOUNTING_TOKEN_URL', 'https://app.sageone.com/oauth2/token'),
        'api_base' => rtrim((string) env('SAGE_ACCOUNTING_API_BASE', 'https://api.accounting.sage.com/v3.1'), '/'),
        'scope' => env('SAGE_ACCOUNTING_SCOPE', 'full_access'),
    ],

    'teamleader' => [
        'client_id' => env('TEAMLEADER_CLIENT_ID'),
        'client_secret' => env('TEAMLEADER_CLIENT_SECRET'),
        'redirect_uri' => env('TEAMLEADER_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/teamleader/callback',
        'authorize_url' => 'https://focus.teamleader.eu/oauth2/authorize',
        'token_url' => 'https://focus.teamleader.eu/oauth2/access_token',
        'scope' => env('TEAMLEADER_SCOPE', 'companies'),
    ],

    'myob' => [
        'client_id' => env('MYOB_CLIENT_ID'),
        'client_secret' => env('MYOB_CLIENT_SECRET'),
        'redirect_uri' => env('MYOB_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/myob/callback',
        'authorize_url' => 'https://secure.myob.com/oauth2/account/authorize',
        'token_url' => 'https://secure.myob.com/oauth2/v1/authorize',
        'scope' => env('MYOB_SCOPE', 'sme-purchases sme-company-settings'),
    ],

    'twinfield' => [
        'client_id' => env('TWINFIELD_CLIENT_ID'),
        'client_secret' => env('TWINFIELD_CLIENT_SECRET'),
        'redirect_uri' => env('TWINFIELD_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/twinfield/callback',
        'authorize_url' => 'https://login.twinfield.com/auth/authentication/connect/authorize',
        'token_url' => 'https://login.twinfield.com/auth/authentication/connect/token',
        'scope' => env('TWINFIELD_SCOPE', 'openid offline_access twinfield-api'),
    ],

    'd365_business_central' => [
        'client_id' => env('D365_BUSINESS_CENTRAL_CLIENT_ID'),
        'client_secret' => env('D365_BUSINESS_CENTRAL_CLIENT_SECRET'),
        'redirect_uri' => env('D365_BUSINESS_CENTRAL_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/d365_business_central/callback',
        'azure_tenant' => env('D365_BUSINESS_CENTRAL_AZURE_TENANT', 'organizations'),
        'scope' => env('D365_BUSINESS_CENTRAL_SCOPE', 'https://api.businesscentral.dynamics.com/.default offline_access'),
    ],

    'fatture_in_cloud' => [
        'client_id' => env('FATTURE_IN_CLOUD_CLIENT_ID'),
        'client_secret' => env('FATTURE_IN_CLOUD_CLIENT_SECRET'),
        'redirect_uri' => env('FATTURE_IN_CLOUD_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/fatture_in_cloud/callback',
        'authorize_url' => 'https://api-v2.fattureincloud.it/oauth/authorize',
        'token_url' => 'https://api-v2.fattureincloud.it/oauth/token',
        'scope' => env('FATTURE_IN_CLOUD_SCOPE', 'issued_documents.invoices:r issued_documents.invoices:w'),
    ],

    'odoo' => [
        'client_id' => env('ODOO_CLIENT_ID'),
        'client_secret' => env('ODOO_CLIENT_SECRET'),
        'redirect_uri' => env('ODOO_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/odoo/callback',
        'authorize_url' => env('ODOO_OAUTH_AUTHORIZE_URL', ''),
        'token_url' => env('ODOO_OAUTH_TOKEN_URL', ''),
        'scope' => env('ODOO_OAUTH_SCOPE'),
    ],

    'invoiced' => [
        'client_id' => env('INVOICED_CLIENT_ID'),
        'client_secret' => env('INVOICED_CLIENT_SECRET'),
        'redirect_uri' => env('INVOICED_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/invoiced/callback',
        'oauth_base' => rtrim((string) env('INVOICED_OAUTH_BASE', 'https://invoiced.com'), '/'),
        'scope' => env('INVOICED_SCOPE', 'read_write'),
    ],

    'acumatica' => [
        'client_id' => env('ACUMATICA_CLIENT_ID'),
        'client_secret' => env('ACUMATICA_CLIENT_SECRET'),
        'redirect_uri' => env('ACUMATICA_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/acumatica/callback',
        'identity_base' => rtrim((string) env('ACUMATICA_IDENTITY_BASE', ''), '/'),
        'scope' => env('ACUMATICA_SCOPE', 'api offline_access'),
    ],

    'quaderno' => [
        'client_id' => env('QUADERNO_CLIENT_ID'),
        'client_secret' => env('QUADERNO_CLIENT_SECRET'),
        'redirect_uri' => env('QUADERNO_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/quaderno/callback',
        'oauth_base' => rtrim((string) env('QUADERNO_OAUTH_BASE', 'https://quadernoapp.com'), '/'),
        'scope' => env('QUADERNO_SCOPE', 'read_write'),
    ],

    'tipalti' => [
        'client_id' => env('TIPALTI_CLIENT_ID'),
        'client_secret' => env('TIPALTI_CLIENT_SECRET'),
        'redirect_uri' => env('TIPALTI_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/tipalti/callback',
        'sso_base' => rtrim((string) env('TIPALTI_SSO_BASE', 'https://sso.tipalti.com'), '/'),
        'scope' => env('TIPALTI_SCOPE', 'openid offline_access'),
    ],

    'airwallex' => [
        'client_id' => env('AIRWALLEX_CLIENT_ID'),
        'client_secret' => env('AIRWALLEX_CLIENT_SECRET'),
        'redirect_uri' => env('AIRWALLEX_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/airwallex/callback',
        'oauth_base' => rtrim((string) env('AIRWALLEX_OAUTH_BASE', 'https://www.airwallex.com'), '/'),
        'scope' => env('AIRWALLEX_SCOPE', 'w:awx_action:partner.read w:awx_action:partner.write'),
    ],

    /*
     * Haufe Lexware Partner API — authorization server + resource API are separate hosts.
     * Sandbox: LEXWARE_AUTHORIZATION_BASE=https://app.lexware-sandbox.de LEXWARE_API_BASE=https://api.lexware-sandbox.io
     */
    'lexware_office' => [
        'client_id' => env('LEXWARE_OFFICE_CLIENT_ID'),
        'client_secret' => env('LEXWARE_OFFICE_CLIENT_SECRET'),
        'redirect_uri' => env('LEXWARE_OFFICE_REDIRECT_URI') ?: $appUrl.'/integrations/accounting/lexware_office/callback',
        'authorization_base' => rtrim((string) env('LEXWARE_AUTHORIZATION_BASE', 'https://app.lexoffice.de'), '/'),
        'api_base' => rtrim((string) env('LEXWARE_API_BASE', 'https://api.lexware.io'), '/'),
        'scope' => env('LEXWARE_OFFICE_SCOPE', 'vouchers.read vouchers.write'),
    ],


];
