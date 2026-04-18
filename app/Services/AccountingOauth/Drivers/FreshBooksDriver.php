<?php

namespace App\Services\AccountingOauth\Drivers;

use App\Enums\AccountingOauthProvider;
use App\Models\AccountingOauthConnection;
use App\Models\Company;
use App\Models\Invoice;
use App\Services\AccountingOauth\Contracts\AccountingOauthDriver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use RuntimeException;

class FreshBooksDriver implements AccountingOauthDriver
{
    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::FreshBooks;
    }

    public function sessionKey(): string
    {
        return 'acct_oauth_freshbooks';
    }

    public function appConfigured(): bool
    {
        $c = config('accounting_oauth.freshbooks', []);

        return (bool) ($c['client_id'] ?? null) && (bool) ($c['client_secret'] ?? null);
    }

    public function connectAuthorizationUrl(Company $company): string
    {
        $cfg = config('accounting_oauth.freshbooks');
        $nonce = Str::random(40);
        Session::put($this->sessionKey(), [
            'nonce' => $nonce,
            'company_id' => $company->id,
        ]);
        $state = $nonce.'|'.$company->id;

        return $cfg['authorize_url'].'?'.http_build_query([
            'response_type' => 'code',
            'client_id' => $cfg['client_id'],
            'redirect_uri' => $cfg['redirect_uri'],
            'state' => $state,
        ]);
    }

    public function exchangeCode(string $code, Request $request): array
    {
        $cfg = config('accounting_oauth.freshbooks');
        $response = Http::asJson()->post($cfg['token_url'], [
            'grant_type' => 'authorization_code',
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'code' => $code,
            'redirect_uri' => $cfg['redirect_uri'],
        ]);

        if (! $response->successful()) {
            Log::error('FreshBooks token failed', ['status' => $response->status(), 'body' => Str::limit($response->body(), 400)]);
            throw new RuntimeException('FreshBooks token exchange failed ('.$response->status().').');
        }

        $data = $response->json('response', $response->json());
        $access = $data['access_token'] ?? $response->json('access_token');
        if (! $access) {
            throw new RuntimeException('FreshBooks: missing access_token.');
        }

        $me = Http::withToken($access)->get('https://api.freshbooks.com/auth/api/v1/users/me');
        if (! $me->successful()) {
            throw new RuntimeException('FreshBooks profile failed ('.$me->status().').');
        }

        $accountId = $me->json('response.business_memberships.0.business.account_id');
        if (! $accountId) {
            throw new RuntimeException('FreshBooks: no business account linked.');
        }

        return [
            'access_token' => $access,
            'refresh_token' => $data['refresh_token'] ?? $response->json('refresh_token'),
            'expires_in' => isset($data['expires_in']) ? (int) $data['expires_in'] : null,
            'external_account_id' => (string) $accountId,
            'metadata' => [
                'connected_at' => now()->toIso8601String(),
            ],
        ];
    }

    public function refreshToken(AccountingOauthConnection $connection): void
    {
        $cfg = config('accounting_oauth.freshbooks');
        if (! $connection->refresh_token) {
            throw new RuntimeException('FreshBooks: reconnect required.');
        }

        $response = Http::asJson()->post($cfg['token_url'], [
            'grant_type' => 'refresh_token',
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'refresh_token' => $connection->refresh_token,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('FreshBooks token refresh failed ('.$response->status().').');
        }

        $data = $response->json('response', $response->json());
        $connection->access_token = $data['access_token'] ?? $connection->access_token;
        if (! empty($data['refresh_token'])) {
            $connection->refresh_token = $data['refresh_token'];
        }
        $connection->token_expires_at = isset($data['expires_in'])
            ? now()->addSeconds((int) $data['expires_in'])
            : null;
        $connection->save();
    }

    public function ensureValidToken(AccountingOauthConnection $connection): void
    {
        $expires = $connection->token_expires_at;
        if ($expires && $expires->isAfter(now()->addMinutes(2))) {
            return;
        }

        $this->refreshToken($connection);
    }

    public function pushInvoice(AccountingOauthConnection $connection, Invoice $invoice): string
    {
        $this->ensureValidToken($connection);
        $accountId = $connection->external_account_id;
        $amount = round((float) ($invoice->amount ?? 0), 2);

        $payload = [
            'expense' => [
                'amount' => [
                    'amount' => (string) $amount,
                    'code' => $invoice->currency_code ?: 'EUR',
                ],
                'date' => $invoice->issued_at?->format('Y-m-d'),
                'vendor' => Str::limit((string) ($invoice->supplier_name ?? 'Supplier'), 200, ''),
                'description' => Str::limit('Invoice '.$invoice->invoice_number, 500, ''),
            ],
        ];

        $url = 'https://api.freshbooks.com/accounting/account/'.$accountId.'/expenses/expenses';
        $response = Http::withToken($connection->access_token)
            ->acceptJson()
            ->post($url, $payload);

        if (! $response->successful()) {
            Log::error('FreshBooks expense failed', ['body' => Str::limit($response->body(), 600)]);
            throw new RuntimeException('FreshBooks API error ('.$response->status().').');
        }

        $id = $response->json('response.result.expense.id');
        if (! $id) {
            $id = $response->json('response.expense.id');
        }
        if (! $id) {
            throw new RuntimeException('FreshBooks: missing expense id.');
        }

        return (string) $id;
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'freshbooks_expense_id';
    }
}
