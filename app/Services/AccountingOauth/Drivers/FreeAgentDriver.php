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

class FreeAgentDriver implements AccountingOauthDriver
{
    private const API = 'https://api.freeagent.com/v2';

    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::FreeAgent;
    }

    public function sessionKey(): string
    {
        return 'acct_oauth_freeagent';
    }

    public function appConfigured(): bool
    {
        $c = config('accounting_oauth.freeagent', []);

        return (bool) ($c['client_id'] ?? null) && (bool) ($c['client_secret'] ?? null);
    }

    public function connectAuthorizationUrl(Company $company): string
    {
        $cfg = config('accounting_oauth.freeagent');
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
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function exchangeCode(string $code, Request $request): array
    {
        $cfg = config('accounting_oauth.freeagent');
        $response = Http::asForm()->post($cfg['token_url'], [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'redirect_uri' => $cfg['redirect_uri'],
        ]);

        if (! $response->successful()) {
            Log::error('FreeAgent token failed', ['status' => $response->status(), 'body' => Str::limit($response->body(), 400)]);
            throw new RuntimeException('FreeAgent token exchange failed ('.$response->status().').');
        }

        $data = $response->json();
        $access = $data['access_token'] ?? null;
        if (! $access) {
            throw new RuntimeException('FreeAgent: missing access_token.');
        }

        $companyResp = Http::withToken($access)->acceptJson()->get(self::API.'/company');
        if (! $companyResp->successful()) {
            throw new RuntimeException('FreeAgent company fetch failed ('.$companyResp->status().').');
        }

        $companyUrl = $companyResp->json('company.url') ?? '';
        if (! preg_match('/\/company\/(\d+)/', (string) $companyUrl, $m)) {
            throw new RuntimeException('FreeAgent: could not parse company id.');
        }

        return [
            'access_token' => $access,
            'refresh_token' => $data['refresh_token'] ?? null,
            'expires_in' => isset($data['expires_in']) ? (int) $data['expires_in'] : null,
            'external_account_id' => $m[1],
            'metadata' => [
                'connected_at' => now()->toIso8601String(),
            ],
        ];
    }

    public function refreshToken(AccountingOauthConnection $connection): void
    {
        $cfg = config('accounting_oauth.freeagent');
        if (! $connection->refresh_token) {
            throw new RuntimeException('FreeAgent: reconnect required.');
        }

        $response = Http::asForm()->post($cfg['token_url'], [
            'grant_type' => 'refresh_token',
            'refresh_token' => $connection->refresh_token,
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('FreeAgent token refresh failed ('.$response->status().').');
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
        $token = $connection->access_token;

        $cats = Http::withToken($token)->acceptJson()->get(self::API.'/categories');
        if (! $cats->successful()) {
            throw new RuntimeException('FreeAgent categories failed ('.$cats->status().').');
        }
        $list = $cats->json('categories', []);
        $categoryUrl = $list[0]['url'] ?? null;
        if (! $categoryUrl) {
            throw new RuntimeException('FreeAgent: no expense category available.');
        }

        $supplier = Str::limit((string) ($invoice->supplier_name ?? 'Supplier'), 200, '');
        $contactResp = Http::withToken($token)->acceptJson()->post(self::API.'/contacts', [
            'contact' => [
                'organisation_name' => $supplier,
            ],
        ]);
        if (! $contactResp->successful()) {
            Log::error('FreeAgent contact failed', ['body' => Str::limit($contactResp->body(), 500)]);
            throw new RuntimeException('FreeAgent contact create failed ('.$contactResp->status().').');
        }
        $contactUrl = $contactResp->json('contact.url');
        if (! $contactUrl) {
            throw new RuntimeException('FreeAgent: missing contact url.');
        }

        $amount = number_format((float) ($invoice->amount ?? 0), 2, '.', '');
        $billPayload = [
            'bill' => [
                'contact' => $contactUrl,
                'dated_on' => $invoice->issued_at?->format('Y-m-d'),
                'due_on' => $invoice->due_at?->format('Y-m-d'),
                'reference' => Str::limit((string) $invoice->invoice_number, 50, ''),
                'comments' => Str::limit('Imported invoice '.$invoice->invoice_number, 500, ''),
                'total_value' => $amount,
                'category' => $categoryUrl,
            ],
        ];

        $billResp = Http::withToken($token)->acceptJson()->post(self::API.'/bills', $billPayload);
        if (! $billResp->successful()) {
            Log::error('FreeAgent bill failed', ['body' => Str::limit($billResp->body(), 600)]);
            throw new RuntimeException('FreeAgent bill create failed ('.$billResp->status().').');
        }

        $billUrl = $billResp->json('bill.url');
        if (! $billUrl || ! preg_match('/\/bills\/(\d+)/', $billUrl, $bm)) {
            throw new RuntimeException('FreeAgent: missing bill id.');
        }

        return $bm[1];
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'freeagent_bill_id';
    }
}
