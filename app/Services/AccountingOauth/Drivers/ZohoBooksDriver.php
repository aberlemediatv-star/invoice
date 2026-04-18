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

class ZohoBooksDriver implements AccountingOauthDriver
{
    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::ZohoBooks;
    }

    public function sessionKey(): string
    {
        return 'acct_oauth_zoho_books';
    }

    public function appConfigured(): bool
    {
        $c = config('accounting_oauth.zoho_books', []);

        return (bool) ($c['client_id'] ?? null) && (bool) ($c['client_secret'] ?? null);
    }

    public function connectAuthorizationUrl(Company $company): string
    {
        $cfg = config('accounting_oauth.zoho_books');
        $nonce = Str::random(40);
        Session::put($this->sessionKey(), [
            'nonce' => $nonce,
            'company_id' => $company->id,
        ]);
        $state = $nonce.'|'.$company->id;
        $host = rtrim((string) $cfg['accounts_host'], '/');

        return $host.'/oauth/v2/auth?'.http_build_query([
            'scope' => $cfg['scope'],
            'client_id' => $cfg['client_id'],
            'response_type' => 'code',
            'access_type' => 'offline',
            'redirect_uri' => $cfg['redirect_uri'],
            'state' => $state,
        ]);
    }

    public function exchangeCode(string $code, Request $request): array
    {
        $cfg = config('accounting_oauth.zoho_books');
        $host = rtrim((string) $cfg['accounts_host'], '/');

        $response = Http::asForm()->post($host.'/oauth/v2/token', [
            'code' => $code,
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'redirect_uri' => $cfg['redirect_uri'],
            'grant_type' => 'authorization_code',
        ]);

        if (! $response->successful()) {
            Log::error('Zoho Books token failed', ['status' => $response->status(), 'body' => Str::limit($response->body(), 400)]);
            throw new RuntimeException('Zoho Books token exchange failed ('.$response->status().').');
        }

        $data = $response->json();
        $access = $data['access_token'] ?? null;
        if (! $access) {
            throw new RuntimeException('Zoho Books: missing access_token.');
        }

        $apiDomain = $data['api_domain'] ?? null;
        if (! $apiDomain) {
            throw new RuntimeException('Zoho Books: missing api_domain in token response.');
        }
        $apiBase = 'https://'.$apiDomain;

        $orgResp = Http::withHeaders(['Authorization' => 'Zoho-oauthtoken '.$access])
            ->get($apiBase.'/books/v3/organizations');
        if (! $orgResp->successful()) {
            throw new RuntimeException('Zoho Books organizations failed ('.$orgResp->status().').');
        }
        $orgs = $orgResp->json('organizations', []);
        $orgId = $orgs[0]['organization_id'] ?? null;
        if (! $orgId) {
            throw new RuntimeException('Zoho Books: no organization found.');
        }

        return [
            'access_token' => $access,
            'refresh_token' => $data['refresh_token'] ?? null,
            'expires_in' => isset($data['expires_in']) ? (int) $data['expires_in'] : null,
            'external_account_id' => (string) $orgId,
            'metadata' => [
                'connected_at' => now()->toIso8601String(),
                'api_domain' => $apiDomain,
            ],
        ];
    }

    public function refreshToken(AccountingOauthConnection $connection): void
    {
        $cfg = config('accounting_oauth.zoho_books');
        if (! $connection->refresh_token) {
            throw new RuntimeException('Zoho Books: reconnect required.');
        }
        $host = rtrim((string) $cfg['accounts_host'], '/');

        $response = Http::asForm()->post($host.'/oauth/v2/token', [
            'refresh_token' => $connection->refresh_token,
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'grant_type' => 'refresh_token',
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Zoho Books token refresh failed ('.$response->status().').');
        }

        $data = $response->json();
        $connection->access_token = $data['access_token'] ?? $connection->access_token;
        if (! empty($data['refresh_token'])) {
            $connection->refresh_token = $data['refresh_token'];
        }
        if (! empty($data['api_domain'])) {
            $meta = $connection->metadata ?? [];
            $meta['api_domain'] = $data['api_domain'];
            $connection->metadata = $meta;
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

    private function apiBase(AccountingOauthConnection $connection): string
    {
        $domain = $connection->metadata['api_domain'] ?? null;
        if (! $domain) {
            throw new RuntimeException('Zoho Books: missing api_domain — reconnect.');
        }

        return 'https://'.$domain;
    }

    public function pushInvoice(AccountingOauthConnection $connection, Invoice $invoice): string
    {
        $this->ensureValidToken($connection);
        $orgId = $connection->external_account_id;
        $base = $this->apiBase($connection);
        $token = $connection->access_token;

        $vendorName = Str::limit((string) ($invoice->supplier_name ?? 'Supplier'), 200, '');
        $contactResp = Http::withHeaders(['Authorization' => 'Zoho-oauthtoken '.$token])
            ->post($base.'/books/v3/contacts?organization_id='.$orgId, [
                'contact_name' => $vendorName,
                'contact_type' => 'vendor',
            ]);

        if (! $contactResp->successful()) {
            Log::error('Zoho Books vendor create failed', ['body' => Str::limit($contactResp->body(), 500)]);
            throw new RuntimeException('Zoho Books vendor create failed ('.$contactResp->status().').');
        }

        $vendorId = $contactResp->json('contact.contact_id') ?? $contactResp->json('contact.vendor_id');
        if (! $vendorId) {
            throw new RuntimeException('Zoho Books: could not resolve vendor id.');
        }

        $amount = round((float) ($invoice->amount ?? 0), 2);
        $billPayload = [
            'vendor_id' => $vendorId,
            'bill_number' => Str::limit((string) $invoice->invoice_number, 50, ''),
            'date' => $invoice->issued_at?->format('Y-m-d'),
            'due_date' => $invoice->due_at?->format('Y-m-d'),
            'line_items' => [[
                'name' => Str::limit('Invoice '.$invoice->invoice_number, 200, ''),
                'rate' => $amount,
                'quantity' => 1,
            ]],
        ];

        $billResp = Http::withHeaders(['Authorization' => 'Zoho-oauthtoken '.$token])
            ->post($base.'/books/v3/bills?organization_id='.$orgId, $billPayload);

        if (! $billResp->successful()) {
            Log::error('Zoho Books bill create failed', ['body' => Str::limit($billResp->body(), 600)]);
            throw new RuntimeException('Zoho Books bill create failed ('.$billResp->status().').');
        }

        $billId = $billResp->json('bill.bill_id');
        if (! $billId) {
            throw new RuntimeException('Zoho Books: missing bill_id.');
        }

        return (string) $billId;
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'zoho_books_bill_id';
    }
}
