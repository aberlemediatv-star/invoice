<?php

namespace App\Http\Controllers\Integrations;

use App\Models\IntegrationSetting;
use App\Models\Invoice;
use App\Models\QuickbooksConnection;
use App\Services\Integrations\IntegrationConfigHydrator;
use App\Services\QuickBooks\QuickBooksService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Throwable;

class QuickBooksOAuthController extends Controller
{
    public function connect(Request $request, QuickBooksService $qb): RedirectResponse
    {
        $company = $request->user()->currentCompany;
        abort_unless($company, 403);

        if (! $qb->configured()) {
            return redirect()->route('integrations.quickbooks.index')
                ->with('error', __('QuickBooks is not configured yet. Enter Client ID and Secret under :link.', [
                    'link' => __('Admin: API keys'),
                ]));
        }

        return redirect()->away($qb->connectAuthorizationUrl($company));
    }

    public function callback(Request $request, QuickBooksService $qb): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        $rawState = (string) $request->query('state', '');
        $parts = explode('|', $rawState, 2);
        $nonce = $parts[0] ?? '';
        $companyId = (int) ($parts[1] ?? 0);

        $session = $request->session()->pull('qb_oauth');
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
        $realmId = (string) ($request->query('realmId') ?: '');

        if (! $code || ! $realmId) {
            return redirect()->route('integrations.quickbooks.index')
                ->with('error', __('QuickBooks authorization was cancelled or returned an invalid response.'));
        }

        try {
            $tokens = $qb->exchangeCode($code, $realmId);
        } catch (Throwable $e) {
            return redirect()->route('integrations.quickbooks.index')
                ->with('error', __('QuickBooks token exchange failed: :msg', ['msg' => $e->getMessage()]));
        }

        QuickbooksConnection::query()->updateOrCreate(
            [
                'company_id' => $companyId,
                'realm_id' => $tokens['realm_id'],
            ],
            [
                'access_token' => $tokens['access_token'],
                'refresh_token' => $tokens['refresh_token'],
                'token_expires_at' => isset($tokens['expires_in'])
                    ? now()->addSeconds((int) $tokens['expires_in'])
                    : null,
                'metadata' => ['connected_at' => now()->toIso8601String()],
            ]
        );

        return redirect()->route('integrations.quickbooks.index')
            ->with('status', __('QuickBooks connected successfully.'));
    }

    public function disconnect(Request $request): RedirectResponse
    {
        $company = $request->user()->currentCompany;
        abort_unless($company, 403);

        QuickbooksConnection::query()
            ->where('company_id', $company->id)
            ->delete();

        return redirect()->route('integrations.quickbooks.index')
            ->with('status', __('QuickBooks disconnected.'));
    }

    public function pushInvoice(Request $request, QuickBooksService $qb, Invoice $invoice): RedirectResponse
    {
        $company = $request->user()->currentCompany;
        abort_unless($company, 403);
        abort_unless((int) $invoice->company_id === (int) $company->id, 403);

        $connection = QuickbooksConnection::query()
            ->where('company_id', $company->id)
            ->first();

        if (! $connection) {
            return back()->with('error', __('Connect QuickBooks first.'));
        }

        $existingQbId = $invoice->metadata['qb_bill_id'] ?? null;
        if ($existingQbId) {
            return back()->with('error', __('This invoice was already pushed to QuickBooks (ID :id).', ['id' => $existingQbId]));
        }

        try {
            $qbId = $qb->pushInvoice($connection, $invoice);
        } catch (Throwable $e) {
            return back()->with('error', __('QuickBooks push failed: :msg', ['msg' => $e->getMessage()]));
        }

        return back()->with('status', __('Invoice pushed to QuickBooks (ID :id).', ['id' => $qbId]));
    }

    private const QB_CONFIG_KEYS = [
        'quickbooks.client_id',
        'quickbooks.client_secret',
        'quickbooks.redirect_uri',
        'quickbooks.environment',
    ];

    private const SECRET_PLACEHOLDER = '••••••••';

    public function saveSettings(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->hasAnyRole(['admin', 'super-admin']), 403);

        $request->validate([
            'qb_client_id' => ['nullable', 'string', 'max:255'],
            'qb_client_secret' => ['nullable', 'string', 'max:512'],
            'qb_redirect_uri' => ['nullable', 'string', 'max:512', 'url:http,https'],
            'qb_environment' => ['nullable', 'string', 'in:sandbox,production'],
        ]);

        $mapping = [
            'quickbooks.client_id' => trim((string) $request->input('qb_client_id', '')),
            'quickbooks.client_secret' => trim((string) $request->input('qb_client_secret', '')),
            'quickbooks.redirect_uri' => trim((string) $request->input('qb_redirect_uri', '')),
            'quickbooks.environment' => trim((string) $request->input('qb_environment', 'sandbox')),
        ];

        foreach ($mapping as $configKey => $value) {
            if ($configKey === 'quickbooks.client_secret' && $value === self::SECRET_PLACEHOLDER) {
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
            ->withProperties(['context' => 'quickbooks_settings'])
            ->log('quickbooks_settings_saved');

        return redirect()->route('integrations.quickbooks.index')
            ->with('status', __('QuickBooks settings saved.'));
    }

    public function index(Request $request, QuickBooksService $qb): View
    {
        $company = $request->user()->currentCompany;
        abort_unless($company, 403);

        $connection = QuickbooksConnection::query()->where('company_id', $company->id)->first();

        $recentInvoices = $connection
            ? Invoice::query()
                ->where('company_id', $company->id)
                ->orderByDesc('issued_at')
                ->limit(20)
                ->get()
            : collect();

        $stored = IntegrationSetting::query()
            ->whereIn('config_key', self::QB_CONFIG_KEYS)
            ->pluck('value', 'config_key');

        $hasSecret = isset($stored['quickbooks.client_secret'])
            && $stored['quickbooks.client_secret'] !== '';

        $isAdmin = $request->user()?->hasAnyRole(['admin', 'super-admin']);

        return view('integrations.quickbooks', [
            'connection' => $connection,
            'connectConfigured' => $qb->configured(),
            'recentInvoices' => $recentInvoices,
            'isAdmin' => $isAdmin,
            'qbClientId' => (string) ($stored['quickbooks.client_id'] ?? config('quickbooks.client_id') ?? ''),
            'qbClientSecret' => $hasSecret ? self::SECRET_PLACEHOLDER : '',
            'qbRedirectUri' => (string) ($stored['quickbooks.redirect_uri'] ?? config('quickbooks.redirect_uri') ?? ''),
            'qbEnvironment' => (string) ($stored['quickbooks.environment'] ?? config('quickbooks.environment') ?? 'sandbox'),
        ]);
    }
}
