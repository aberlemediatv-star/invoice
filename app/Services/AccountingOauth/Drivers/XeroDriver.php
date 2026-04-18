<?php

namespace App\Services\AccountingOauth\Drivers;

use App\Enums\AccountingOauthProvider;
use App\Enums\InvoiceDirection;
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

class XeroDriver implements AccountingOauthDriver
{
    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::Xero;
    }

    public function sessionKey(): string
    {
        return 'acct_oauth_xero';
    }

    public function appConfigured(): bool
    {
        $c = config('accounting_oauth.xero', []);

        return (bool) ($c['client_id'] ?? null) && (bool) ($c['client_secret'] ?? null);
    }

    public function connectAuthorizationUrl(Company $company): string
    {
        $cfg = config('accounting_oauth.xero');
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
            'scope' => $cfg['scope'],
            'state' => $state,
        ]);
    }

    public function exchangeCode(string $code, Request $request): array
    {
        $cfg = config('accounting_oauth.xero');
        $response = Http::asForm()
            ->withBasicAuth((string) $cfg['client_id'], (string) $cfg['client_secret'])
            ->post($cfg['token_url'], [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $cfg['redirect_uri'],
            ]);

        if (! $response->successful()) {
            Log::error('Xero token exchange failed', ['status' => $response->status(), 'body' => Str::limit($response->body(), 400)]);
            throw new RuntimeException('Xero token exchange failed ('.$response->status().').');
        }

        $data = $response->json();
        $access = $data['access_token'] ?? null;
        if (! $access) {
            throw new RuntimeException('Xero: missing access_token.');
        }

        $conn = Http::withToken($access)->get('https://api.xero.com/connections');
        if (! $conn->successful()) {
            throw new RuntimeException('Xero connections failed ('.$conn->status().').');
        }
        $rows = $conn->json();
        $tenantId = is_array($rows) && isset($rows[0]['tenantId']) ? (string) $rows[0]['tenantId'] : null;
        if (! $tenantId) {
            throw new RuntimeException('Xero: no organisation linked to this app. Approve access in Xero.');
        }

        return [
            'access_token' => $access,
            'refresh_token' => $data['refresh_token'] ?? null,
            'expires_in' => isset($data['expires_in']) ? (int) $data['expires_in'] : null,
            'external_account_id' => $tenantId,
            'metadata' => [
                'connected_at' => now()->toIso8601String(),
            ],
        ];
    }

    public function refreshToken(AccountingOauthConnection $connection): void
    {
        $cfg = config('accounting_oauth.xero');
        if (! $connection->refresh_token) {
            throw new RuntimeException('Xero: reconnect required (no refresh token).');
        }

        $response = Http::asForm()
            ->withBasicAuth((string) $cfg['client_id'], (string) $cfg['client_secret'])
            ->post($cfg['token_url'], [
                'grant_type' => 'refresh_token',
                'refresh_token' => $connection->refresh_token,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Xero token refresh failed ('.$response->status().').');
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
        $tenant = (string) $connection->external_account_id;

        $direction = $invoice->invoice_direction ?? InvoiceDirection::Eingang;
        $type = $direction === InvoiceDirection::Ausgang ? 'ACCREC' : 'ACCPAY';

        $amount = round((float) ($invoice->amount ?? 0), 2);
        $body = [
            'Type' => $type,
            'Contact' => ['Name' => Str::limit($invoice->supplier_name ?? ($type === 'ACCREC' ? 'Customer' : 'Supplier'), 255, '')],
            'Date' => $invoice->issued_at?->format('Y-m-d'),
            'DueDate' => $invoice->due_at?->format('Y-m-d'),
            'LineAmountTypes' => 'Inclusive',
            'InvoiceNumber' => Str::limit((string) $invoice->invoice_number, 50, ''),
            'LineItems' => [[
                'Description' => Str::limit(($invoice->supplier_name ?? '').' — '.$invoice->invoice_number, 4000, ''),
                'Quantity' => 1,
                'UnitAmount' => $amount,
            ]],
            'Status' => 'AUTHORISED',
            'CurrencyCode' => $invoice->currency_code ?: 'EUR',
        ];

        $response = Http::withToken($connection->access_token)
            ->withHeaders([
                'xero-tenant-id' => $tenant,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])
            ->post('https://api.xero.com/api.xro/2.0/Invoices', ['Invoices' => [$body]]);

        if (! $response->successful()) {
            Log::error('Xero push failed', ['status' => $response->status(), 'body' => Str::limit($response->body(), 600)]);
            throw new RuntimeException('Xero API error ('.$response->status().'): '.Str::limit($response->body(), 200));
        }

        $data = $response->json();
        $id = $data['Invoices'][0]['InvoiceID'] ?? null;
        if (! $id) {
            throw new RuntimeException('Xero response missing InvoiceID.');
        }

        return (string) $id;
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'xero_invoice_id';
    }
}
