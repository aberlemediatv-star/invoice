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

class MoneybirdDriver implements AccountingOauthDriver
{
    private const API = 'https://moneybird.com/api/v2';

    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::Moneybird;
    }

    public function sessionKey(): string
    {
        return 'acct_oauth_moneybird';
    }

    public function appConfigured(): bool
    {
        $c = config('accounting_oauth.moneybird', []);

        return (bool) ($c['client_id'] ?? null) && (bool) ($c['client_secret'] ?? null);
    }

    public function connectAuthorizationUrl(Company $company): string
    {
        $cfg = config('accounting_oauth.moneybird');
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
        $cfg = config('accounting_oauth.moneybird');
        $response = Http::asForm()->post($cfg['token_url'], [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'redirect_uri' => $cfg['redirect_uri'],
        ]);

        if (! $response->successful()) {
            Log::error('Moneybird token failed', ['status' => $response->status(), 'body' => Str::limit($response->body(), 400)]);
            throw new RuntimeException('Moneybird token exchange failed ('.$response->status().').');
        }

        $data = $response->json();
        $access = $data['access_token'] ?? null;
        if (! $access) {
            throw new RuntimeException('Moneybird: missing access_token.');
        }

        $adm = Http::withToken($access)->acceptJson()->get(self::API.'/administrations.json');
        if (! $adm->successful()) {
            throw new RuntimeException('Moneybird administrations failed ('.$adm->status().').');
        }
        $rows = $adm->json();
        $adminId = is_array($rows) && isset($rows[0]['id']) ? (string) $rows[0]['id'] : null;
        if (! $adminId) {
            throw new RuntimeException('Moneybird: no administration available.');
        }

        return [
            'access_token' => $access,
            'refresh_token' => $data['refresh_token'] ?? null,
            'expires_in' => isset($data['expires_in']) ? (int) $data['expires_in'] : null,
            'external_account_id' => $adminId,
            'metadata' => [
                'connected_at' => now()->toIso8601String(),
            ],
        ];
    }

    public function refreshToken(AccountingOauthConnection $connection): void
    {
        $cfg = config('accounting_oauth.moneybird');
        if (! $connection->refresh_token) {
            throw new RuntimeException('Moneybird: reconnect required.');
        }

        $response = Http::asForm()->post($cfg['token_url'], [
            'grant_type' => 'refresh_token',
            'refresh_token' => $connection->refresh_token,
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'redirect_uri' => $cfg['redirect_uri'],
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Moneybird token refresh failed ('.$response->status().').');
        }

        $data = $response->json();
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
        $adminId = $connection->external_account_id;
        $token = $connection->access_token;

        $supplier = Str::limit((string) ($invoice->supplier_name ?? 'Supplier'), 255, '');
        $contactPayload = [
            'contact' => [
                'company_name' => $supplier,
            ],
        ];
        $contactResp = Http::withToken($token)->acceptJson()
            ->post(self::API.'/'.$adminId.'/contacts.json', $contactPayload);
        if (! $contactResp->successful()) {
            Log::error('Moneybird contact failed', ['body' => Str::limit($contactResp->body(), 500)]);
            throw new RuntimeException('Moneybird contact failed ('.$contactResp->status().').');
        }
        $contactId = $contactResp->json('id');
        if (! $contactId) {
            throw new RuntimeException('Moneybird: missing contact id.');
        }

        $amount = number_format((float) ($invoice->amount ?? 0), 2, '.', '');
        $piPayload = [
            'purchase_invoice' => [
                'contact_id' => $contactId,
                'reference' => Str::limit((string) $invoice->invoice_number, 50, ''),
                'invoice_date' => $invoice->issued_at?->format('Y-m-d'),
                'due_date' => $invoice->due_at?->format('Y-m-d'),
                'details_attributes' => [
                    '0' => [
                        'description' => Str::limit('Invoice '.$invoice->invoice_number, 500, ''),
                        'price' => $amount,
                    ],
                ],
            ],
        ];

        $piResp = Http::withToken($token)->acceptJson()
            ->post(self::API.'/'.$adminId.'/purchase_invoices.json', $piPayload);
        if (! $piResp->successful()) {
            Log::error('Moneybird purchase invoice failed', ['body' => Str::limit($piResp->body(), 600)]);
            throw new RuntimeException('Moneybird purchase invoice failed ('.$piResp->status().').');
        }

        $id = $piResp->json('id');
        if (! $id) {
            throw new RuntimeException('Moneybird: missing purchase invoice id.');
        }

        return (string) $id;
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'moneybird_purchase_invoice_id';
    }
}
