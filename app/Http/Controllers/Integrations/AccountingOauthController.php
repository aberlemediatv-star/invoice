<?php

namespace App\Http\Controllers\Integrations;

use App\Enums\AccountingOauthProvider;
use App\Models\AccountingOauthConnection;
use App\Models\IntegrationSetting;
use App\Models\Invoice;
use App\Services\AccountingOauth\AccountingOauthDriverResolver;
use App\Services\Integrations\IntegrationConfigHydrator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class AccountingOauthController extends Controller
{
    private const CONNECTIONS_TABLE = 'accounting_oauth_connections';

    private const SECRET_PLACEHOLDER = '••••••••';

    public function index(Request $request, string $provider, AccountingOauthDriverResolver $resolver): View|RedirectResponse
    {
        $providerEnum = AccountingOauthProvider::tryFrom($provider) ?? abort(404);
        $driver = $resolver->resolve($providerEnum);

        $company = $request->user()->currentCompany;
        abort_unless($company, 403);

        if (! Schema::hasTable(self::CONNECTIONS_TABLE)) {
            return redirect()->route('integrations.index')
                ->with('error', __('Run :command to enable accounting OAuth integrations.', ['command' => 'php artisan migrate']));
        }

        $connection = AccountingOauthConnection::query()
            ->where('company_id', $company->id)
            ->where('provider', $providerEnum)
            ->first();

        $recentInvoices = $connection
            ? Invoice::query()
                ->where('company_id', $company->id)
                ->orderByDesc('issued_at')
                ->limit(20)
                ->get()
            : collect();

        $isAdmin = $request->user()?->hasAnyRole(['admin', 'super-admin']);
        $stored = IntegrationSetting::query()
            ->whereIn('config_key', self::settingsKeys($providerEnum))
            ->pluck('value', 'config_key');

        $hasSecret = false;
        foreach (self::secretKeys($providerEnum) as $sk) {
            if (! empty($stored[$sk])) {
                $hasSecret = true;
                break;
            }
        }

        $settingsFields = [];
        foreach (self::settingsKeys($providerEnum) as $configKey) {
            $settingsFields[] = [
                'config_key' => $configKey,
                'field' => str_replace('.', '_', $configKey),
                'label' => self::fieldLabel($configKey),
            ];
        }

        return view('integrations.accounting-oauth', [
            'provider' => $providerEnum,
            'driver' => $driver,
            'connection' => $connection,
            'recentInvoices' => $recentInvoices,
            'isAdmin' => $isAdmin,
            'stored' => $stored,
            'hasClientSecret' => $hasSecret,
            'secretPlaceholder' => self::SECRET_PLACEHOLDER,
            'settingsFields' => $settingsFields,
        ]);
    }

    public function connect(Request $request, string $provider, AccountingOauthDriverResolver $resolver): RedirectResponse
    {
        $providerEnum = AccountingOauthProvider::tryFrom($provider) ?? abort(404);
        $driver = $resolver->resolve($providerEnum);

        $company = $request->user()->currentCompany;
        abort_unless($company, 403);

        if (! Schema::hasTable(self::CONNECTIONS_TABLE)) {
            return redirect()->route('integrations.index')
                ->with('error', __('Run :command first.', ['command' => 'php artisan migrate']));
        }

        if (! $driver->appConfigured()) {
            return redirect()->route('integrations.accounting.index', ['provider' => $providerEnum->value])
                ->with('error', __(':platform is not configured yet. Enter OAuth app credentials under :link.', [
                    'platform' => $providerEnum->label(),
                    'link' => __('Server & OAuth credentials'),
                ]));
        }

        return redirect()->away($driver->connectAuthorizationUrl($company));
    }

    public function callback(Request $request, string $provider, AccountingOauthDriverResolver $resolver): RedirectResponse
    {
        $providerEnum = AccountingOauthProvider::tryFrom($provider) ?? abort(404);
        $driver = $resolver->resolve($providerEnum);

        $user = $request->user();
        abort_unless($user, 401);

        $rawState = (string) $request->query('state', '');
        $parts = explode('|', $rawState, 2);
        $nonce = $parts[0] ?? '';
        $companyId = (int) ($parts[1] ?? 0);

        $session = $request->session()->pull($driver->sessionKey());
        abort_unless(
            $session
            && hash_equals((string) ($session['nonce'] ?? ''), $nonce)
            && (int) ($session['company_id'] ?? 0) === $companyId,
            403,
            'Invalid OAuth state.'
        );

        abort_unless(
            $companyId && $user->companies()->where('companies.id', $companyId)->exists(),
            403
        );

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect()->route('integrations.accounting.index', ['provider' => $providerEnum->value])
                ->with('error', __(':platform authorization was cancelled or returned an invalid response.', [
                    'platform' => $providerEnum->label(),
                ]));
        }

        try {
            $tokens = $driver->exchangeCode($code, $request);
        } catch (Throwable $e) {
            return redirect()->route('integrations.accounting.index', ['provider' => $providerEnum->value])
                ->with('error', __(':platform token exchange failed: :msg', [
                    'platform' => $providerEnum->label(),
                    'msg' => $e->getMessage(),
                ]));
        }

        AccountingOauthConnection::query()->updateOrCreate(
            [
                'company_id' => $companyId,
                'provider' => $providerEnum,
            ],
            [
                'external_account_id' => $tokens['external_account_id'],
                'access_token' => $tokens['access_token'],
                'refresh_token' => $tokens['refresh_token'],
                'token_expires_at' => isset($tokens['expires_in'])
                    ? now()->addSeconds((int) $tokens['expires_in'])
                    : null,
                'metadata' => $tokens['metadata'] ?? [],
            ]
        );

        return redirect()->route('integrations.accounting.index', ['provider' => $providerEnum->value])
            ->with('status', __(':platform connected successfully.', ['platform' => $providerEnum->label()]));
    }

    public function disconnect(Request $request, string $provider): RedirectResponse
    {
        $providerEnum = AccountingOauthProvider::tryFrom($provider) ?? abort(404);

        $company = $request->user()->currentCompany;
        abort_unless($company, 403);

        AccountingOauthConnection::query()
            ->where('company_id', $company->id)
            ->where('provider', $providerEnum)
            ->delete();

        return redirect()->route('integrations.accounting.index', ['provider' => $providerEnum->value])
            ->with('status', __(':platform disconnected.', ['platform' => $providerEnum->label()]));
    }

    public function pushInvoice(Request $request, string $provider, AccountingOauthDriverResolver $resolver, Invoice $invoice): RedirectResponse
    {
        $providerEnum = AccountingOauthProvider::tryFrom($provider) ?? abort(404);
        $driver = $resolver->resolve($providerEnum);

        $company = $request->user()->currentCompany;
        abort_unless($company, 403);
        abort_unless((int) $invoice->company_id === (int) $company->id, 403);

        $connection = AccountingOauthConnection::query()
            ->where('company_id', $company->id)
            ->where('provider', $providerEnum)
            ->first();

        if (! $connection) {
            return back()->with('error', __('Connect :platform first.', ['platform' => $providerEnum->label()]));
        }

        $metaKey = $driver->invoiceMetadataPushedKey();
        if (! empty($invoice->metadata[$metaKey])) {
            return back()->with('error', __('This invoice was already pushed to :platform (ID :id).', [
                'platform' => $providerEnum->label(),
                'id' => $invoice->metadata[$metaKey],
            ]));
        }

        try {
            $remoteId = $driver->pushInvoice($connection, $invoice);
        } catch (Throwable $e) {
            return back()->with('error', __(':platform push failed: :msg', [
                'platform' => $providerEnum->label(),
                'msg' => $e->getMessage(),
            ]));
        }

        $invoice->update([
            'metadata' => array_merge($invoice->metadata ?? [], [
                $metaKey => $remoteId,
                $metaKey.'_synced_at' => now()->toIso8601String(),
            ]),
        ]);

        return back()->with('status', __('Invoice pushed to :platform (ID :id).', [
            'platform' => $providerEnum->label(),
            'id' => $remoteId,
        ]));
    }

    public function saveSettings(Request $request, string $provider): RedirectResponse
    {
        abort_unless($request->user()?->hasAnyRole(['admin', 'super-admin']), 403);

        $providerEnum = AccountingOauthProvider::tryFrom($provider) ?? abort(404);

        $keys = self::settingsKeys($providerEnum);
        $rules = [];
        foreach ($keys as $k) {
            $field = str_replace('.', '_', $k);
            $rules[$field] = str_contains($k, 'redirect_uri')
                || str_contains($k, 'accounts_host')
                || str_contains($k, 'authorize_url')
                || str_contains($k, 'token_url')
                || str_contains($k, 'api_base')
                || str_contains($k, 'api_host')
                || str_contains($k, 'oauth_base')
                || str_contains($k, 'identity_base')
                || str_contains($k, 'sso_base')
                || str_contains($k, 'authorization_base')
                || str_contains($k, 'api_base')
                ? ['nullable', 'string', 'max:1024', 'url:http,https']
                : ['nullable', 'string', 'max:1024'];
        }
        $request->validate($rules);

        foreach ($keys as $configKey) {
            $field = str_replace('.', '_', $configKey);
            $value = trim((string) $request->input($field, ''));
            if (str_contains($configKey, 'client_secret') && $value === self::SECRET_PLACEHOLDER) {
                continue;
            }
            if ($value === '') {
                IntegrationSetting::query()->where('config_key', $configKey)->delete();
            } else {
                IntegrationSetting::query()->updateOrCreate(
                    ['config_key' => $configKey],
                    ['value' => $value]
                );
            }
        }

        IntegrationConfigHydrator::clearCache();
        app(IntegrationConfigHydrator::class)->hydrate();

        activity()
            ->causedBy($request->user())
            ->withProperties(['context' => 'accounting_oauth_settings', 'provider' => $providerEnum->value])
            ->log('accounting_oauth_settings_saved');

        return redirect()->route('integrations.accounting.index', ['provider' => $providerEnum->value])
            ->with('status', __(':platform settings saved.', ['platform' => $providerEnum->label()]));
    }

    /**
     * @return list<string>
     */
    private static function settingsKeys(AccountingOauthProvider $provider): array
    {
        return match ($provider) {
            AccountingOauthProvider::Xero => [
                'accounting_oauth.xero.client_id',
                'accounting_oauth.xero.client_secret',
                'accounting_oauth.xero.redirect_uri',
            ],
            AccountingOauthProvider::ZohoBooks => [
                'accounting_oauth.zoho_books.client_id',
                'accounting_oauth.zoho_books.client_secret',
                'accounting_oauth.zoho_books.redirect_uri',
                'accounting_oauth.zoho_books.accounts_host',
            ],
            AccountingOauthProvider::FreshBooks => [
                'accounting_oauth.freshbooks.client_id',
                'accounting_oauth.freshbooks.client_secret',
                'accounting_oauth.freshbooks.redirect_uri',
            ],
            AccountingOauthProvider::FreeAgent => [
                'accounting_oauth.freeagent.client_id',
                'accounting_oauth.freeagent.client_secret',
                'accounting_oauth.freeagent.redirect_uri',
            ],
            AccountingOauthProvider::Moneybird => [
                'accounting_oauth.moneybird.client_id',
                'accounting_oauth.moneybird.client_secret',
                'accounting_oauth.moneybird.redirect_uri',
            ],
            AccountingOauthProvider::Bexio => [
                'accounting_oauth.bexio.client_id',
                'accounting_oauth.bexio.client_secret',
                'accounting_oauth.bexio.redirect_uri',
            ],
            AccountingOauthProvider::Wave => [
                'accounting_oauth.wave.client_id',
                'accounting_oauth.wave.client_secret',
                'accounting_oauth.wave.redirect_uri',
            ],
            AccountingOauthProvider::ExactOnline => [
                'accounting_oauth.exact_online.client_id',
                'accounting_oauth.exact_online.client_secret',
                'accounting_oauth.exact_online.redirect_uri',
                'accounting_oauth.exact_online.api_host',
            ],
            AccountingOauthProvider::Holded => [
                'accounting_oauth.holded.client_id',
                'accounting_oauth.holded.client_secret',
                'accounting_oauth.holded.redirect_uri',
            ],
            AccountingOauthProvider::Fortnox => [
                'accounting_oauth.fortnox.client_id',
                'accounting_oauth.fortnox.client_secret',
                'accounting_oauth.fortnox.redirect_uri',
            ],
            AccountingOauthProvider::Pennylane => [
                'accounting_oauth.pennylane.client_id',
                'accounting_oauth.pennylane.client_secret',
                'accounting_oauth.pennylane.redirect_uri',
            ],
            AccountingOauthProvider::VismaEaccounting => [
                'accounting_oauth.visma_eaccounting.client_id',
                'accounting_oauth.visma_eaccounting.client_secret',
                'accounting_oauth.visma_eaccounting.redirect_uri',
            ],
            AccountingOauthProvider::SageAccounting => [
                'accounting_oauth.sage_accounting.client_id',
                'accounting_oauth.sage_accounting.client_secret',
                'accounting_oauth.sage_accounting.redirect_uri',
                'accounting_oauth.sage_accounting.token_url',
                'accounting_oauth.sage_accounting.api_base',
            ],
            AccountingOauthProvider::Teamleader => [
                'accounting_oauth.teamleader.client_id',
                'accounting_oauth.teamleader.client_secret',
                'accounting_oauth.teamleader.redirect_uri',
            ],
            AccountingOauthProvider::Myob => [
                'accounting_oauth.myob.client_id',
                'accounting_oauth.myob.client_secret',
                'accounting_oauth.myob.redirect_uri',
            ],
            AccountingOauthProvider::Twinfield => [
                'accounting_oauth.twinfield.client_id',
                'accounting_oauth.twinfield.client_secret',
                'accounting_oauth.twinfield.redirect_uri',
            ],
            AccountingOauthProvider::D365BusinessCentral => [
                'accounting_oauth.d365_business_central.client_id',
                'accounting_oauth.d365_business_central.client_secret',
                'accounting_oauth.d365_business_central.redirect_uri',
                'accounting_oauth.d365_business_central.azure_tenant',
            ],
            AccountingOauthProvider::FattureInCloud => [
                'accounting_oauth.fatture_in_cloud.client_id',
                'accounting_oauth.fatture_in_cloud.client_secret',
                'accounting_oauth.fatture_in_cloud.redirect_uri',
            ],
            AccountingOauthProvider::Odoo => [
                'accounting_oauth.odoo.client_id',
                'accounting_oauth.odoo.client_secret',
                'accounting_oauth.odoo.redirect_uri',
                'accounting_oauth.odoo.authorize_url',
                'accounting_oauth.odoo.token_url',
                'accounting_oauth.odoo.scope',
            ],
            AccountingOauthProvider::Invoiced => [
                'accounting_oauth.invoiced.client_id',
                'accounting_oauth.invoiced.client_secret',
                'accounting_oauth.invoiced.redirect_uri',
                'accounting_oauth.invoiced.oauth_base',
            ],
            AccountingOauthProvider::Acumatica => [
                'accounting_oauth.acumatica.client_id',
                'accounting_oauth.acumatica.client_secret',
                'accounting_oauth.acumatica.redirect_uri',
                'accounting_oauth.acumatica.identity_base',
            ],
            AccountingOauthProvider::Quaderno => [
                'accounting_oauth.quaderno.client_id',
                'accounting_oauth.quaderno.client_secret',
                'accounting_oauth.quaderno.redirect_uri',
                'accounting_oauth.quaderno.oauth_base',
            ],
            AccountingOauthProvider::Tipalti => [
                'accounting_oauth.tipalti.client_id',
                'accounting_oauth.tipalti.client_secret',
                'accounting_oauth.tipalti.redirect_uri',
                'accounting_oauth.tipalti.sso_base',
            ],
            AccountingOauthProvider::Airwallex => [
                'accounting_oauth.airwallex.client_id',
                'accounting_oauth.airwallex.client_secret',
                'accounting_oauth.airwallex.redirect_uri',
                'accounting_oauth.airwallex.oauth_base',
            ],
            AccountingOauthProvider::LexwareOffice => [
                'accounting_oauth.lexware_office.client_id',
                'accounting_oauth.lexware_office.client_secret',
                'accounting_oauth.lexware_office.redirect_uri',
                'accounting_oauth.lexware_office.authorization_base',
                'accounting_oauth.lexware_office.api_base',
                'accounting_oauth.lexware_office.scope',
            ],
        };
    }

    /**
     * @return list<string>
     */
    private static function secretKeys(AccountingOauthProvider $provider): array
    {
        return array_values(array_filter(
            self::settingsKeys($provider),
            fn (string $k) => str_contains($k, 'secret')
        ));
    }

    private static function fieldLabel(string $configKey): string
    {
        if (str_ends_with($configKey, '.client_id')) {
            return __('Client ID');
        }
        if (str_ends_with($configKey, '.client_secret')) {
            return __('Client Secret');
        }
        if (str_ends_with($configKey, '.redirect_uri')) {
            return __('Redirect URI');
        }
        if (str_ends_with($configKey, '.accounts_host')) {
            return __('Zoho accounts host');
        }
        if (str_ends_with($configKey, '.api_host')) {
            return __('Exact Online API host');
        }
        if (str_ends_with($configKey, '.token_url')) {
            return __('OAuth token URL');
        }
        if (str_ends_with($configKey, '.api_base')) {
            return __('REST API base URL');
        }
        if (str_ends_with($configKey, '.azure_tenant')) {
            return __('Azure AD tenant (e.g. organizations or your tenant GUID)');
        }
        if (str_ends_with($configKey, '.oauth_base')) {
            return __('OAuth base URL (scheme + host, no trailing slash)');
        }
        if (str_ends_with($configKey, '.identity_base')) {
            return __('Acumatica identity / OpenID base URL');
        }
        if (str_ends_with($configKey, '.sso_base')) {
            return __('Tipalti SSO base URL');
        }
        if (str_ends_with($configKey, '.authorize_url')) {
            return __('OAuth authorize URL');
        }
        if (str_ends_with($configKey, '.token_url')) {
            return __('OAuth token URL');
        }
        if (str_ends_with($configKey, '.authorization_base')) {
            return __('Lexware authorization server base (e.g. https://app.lexoffice.de)');
        }
        if (str_ends_with($configKey, '.api_base')) {
            return __('Lexware resource API base (e.g. https://api.lexware.io)');
        }
        if (str_ends_with($configKey, '.scope') && str_contains($configKey, 'lexware_office')) {
            return __('OAuth scopes (space-separated)');
        }

        return $configKey;
    }
}
