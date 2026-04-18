<?php

namespace App\Services\QuickBooks;

use App\Enums\InvoiceDirection;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\QuickbooksConnection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use RuntimeException;

class QuickBooksService
{
    public function configured(): bool
    {
        return (bool) config('quickbooks.client_id') && (bool) config('quickbooks.client_secret');
    }

    public function connectAuthorizationUrl(Company $company): string
    {
        $id = config('quickbooks.client_id');
        if (! $id) {
            throw new RuntimeException('Configure QUICKBOOKS_CLIENT_ID.');
        }

        $nonce = Str::random(40);

        Session::put('qb_oauth', [
            'nonce' => $nonce,
            'company_id' => $company->id,
        ]);

        $state = $nonce.'|'.$company->id;

        return 'https://appcenter.intuit.com/connect/oauth2?'.http_build_query([
            'client_id' => $id,
            'response_type' => 'code',
            'scope' => 'com.intuit.quickbooks.accounting',
            'redirect_uri' => config('quickbooks.redirect_uri'),
            'state' => $state,
        ]);
    }

    /**
     * Exchange the authorization code from Intuit callback for access + refresh tokens.
     *
     * @return array{access_token: string, refresh_token: string|null, expires_in: int|null, realm_id: string}
     */
    public function exchangeCode(string $code, string $realmId): array
    {
        $response = Http::asForm()
            ->withBasicAuth(
                (string) config('quickbooks.client_id'),
                (string) config('quickbooks.client_secret'),
            )
            ->post($this->tokenUrl(), [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => config('quickbooks.redirect_uri'),
            ]);

        if (! $response->successful()) {
            Log::error('QuickBooks token exchange failed', [
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 500),
            ]);
            throw new RuntimeException('QuickBooks token exchange failed: '.$response->status());
        }

        $data = $response->json();
        if (empty($data['access_token'])) {
            throw new RuntimeException('No access_token in QuickBooks token response.');
        }

        return [
            'access_token' => $data['access_token'],
            'refresh_token' => $data['refresh_token'] ?? null,
            'expires_in' => $data['expires_in'] ?? null,
            'realm_id' => $realmId,
        ];
    }

    /**
     * Refresh access token using the stored refresh token.
     */
    public function refreshAccessToken(QuickbooksConnection $connection): void
    {
        if (! $connection->refresh_token) {
            throw new RuntimeException('No refresh token available — reconnect QuickBooks.');
        }

        $response = Http::asForm()
            ->withBasicAuth(
                (string) config('quickbooks.client_id'),
                (string) config('quickbooks.client_secret'),
            )
            ->post($this->tokenUrl(), [
                'grant_type' => 'refresh_token',
                'refresh_token' => $connection->refresh_token,
            ]);

        if (! $response->successful()) {
            Log::error('QuickBooks token refresh failed', [
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 500),
                'realm_id' => $connection->realm_id,
            ]);
            throw new RuntimeException('QuickBooks token refresh failed ('.$response->status().'). Reconnect may be required.');
        }

        $data = $response->json();
        $connection->access_token = $data['access_token'];
        if (isset($data['refresh_token'])) {
            $connection->refresh_token = $data['refresh_token'];
        }
        $connection->token_expires_at = isset($data['expires_in'])
            ? now()->addSeconds((int) $data['expires_in'])
            : null;
        $connection->save();
    }

    /**
     * Ensure the connection has a valid (non-expired) access token, refreshing if needed.
     */
    public function ensureValidToken(QuickbooksConnection $connection): void
    {
        $expires = $connection->token_expires_at;

        if ($expires && $expires->isAfter(now()->addMinutes(2))) {
            return;
        }

        $this->refreshAccessToken($connection);
    }

    /**
     * Push an Invoice as a Bill (Eingang) or SalesReceipt (Ausgang) to QuickBooks Online.
     * Returns the QBO entity ID on success.
     */
    public function pushInvoice(QuickbooksConnection $connection, Invoice $invoice): string
    {
        $this->ensureValidToken($connection);

        $direction = $invoice->invoice_direction ?? InvoiceDirection::Eingang;
        $endpoint = $direction === InvoiceDirection::Ausgang ? '/invoice' : '/bill';

        $body = $direction === InvoiceDirection::Ausgang
            ? $this->buildQboInvoicePayload($invoice)
            : $this->buildBillPayload($invoice);

        $url = $this->apiBaseUrl($connection->realm_id).$endpoint;

        $response = Http::withToken($connection->access_token)
            ->accept('application/json')
            ->contentType('application/json')
            ->post($url, $body);

        if (! $response->successful()) {
            Log::error('QuickBooks push failed', [
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 800),
                'invoice_id' => $invoice->id,
            ]);
            throw new RuntimeException('QuickBooks API error ('.$response->status().'): '.Str::limit($response->body(), 200));
        }

        $data = $response->json();

        $entityKey = $direction === InvoiceDirection::Ausgang ? 'Invoice' : 'Bill';
        $qbId = $data[$entityKey]['Id'] ?? null;

        if (! $qbId) {
            throw new RuntimeException('QuickBooks response missing entity ID.');
        }

        $invoice->update(['metadata' => array_merge($invoice->metadata ?? [], [
            'qb_bill_id' => $qbId,
            'qb_synced_at' => now()->toIso8601String(),
            'qb_entity_type' => strtolower($entityKey),
        ])]);

        return (string) $qbId;
    }

    /**
     * Query QBO for an existing entity by DocNumber to avoid duplicates.
     */
    public function findByDocNumber(QuickbooksConnection $connection, string $docNumber, string $entityType = 'Bill'): ?array
    {
        $this->ensureValidToken($connection);

        $escaped = str_replace("'", "\\'", $docNumber);
        $query = "SELECT * FROM $entityType WHERE DocNumber = '$escaped'";

        $url = $this->apiBaseUrl($connection->realm_id).'/query?query='.urlencode($query);

        $response = Http::withToken($connection->access_token)
            ->accept('application/json')
            ->get($url);

        if (! $response->successful()) {
            return null;
        }

        $rows = $response->json("QueryResponse.$entityType", []);

        return $rows[0] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildBillPayload(Invoice $invoice): array
    {
        return [
            'VendorRef' => [
                'name' => Str::limit($invoice->supplier_name ?? 'Unknown', 100, ''),
            ],
            'TxnDate' => $invoice->issued_at?->format('Y-m-d'),
            'DueDate' => $invoice->due_at?->format('Y-m-d'),
            'DocNumber' => Str::limit($invoice->invoice_number, 21, ''),
            'CurrencyRef' => ['value' => $invoice->currency_code ?: 'EUR'],
            'Line' => [
                [
                    'Amount' => round((float) ($invoice->amount ?? 0), 2),
                    'DetailType' => 'AccountBasedExpenseLineDetail',
                    'AccountBasedExpenseLineDetail' => [
                        'AccountRef' => ['name' => 'Expenses'],
                    ],
                    'Description' => $invoice->supplier_name
                        ? $invoice->supplier_name.' — '.$invoice->invoice_number
                        : $invoice->invoice_number,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildQboInvoicePayload(Invoice $invoice): array
    {
        return [
            'CustomerRef' => [
                'name' => Str::limit($invoice->supplier_name ?? 'Customer', 100, ''),
            ],
            'TxnDate' => $invoice->issued_at?->format('Y-m-d'),
            'DueDate' => $invoice->due_at?->format('Y-m-d'),
            'DocNumber' => Str::limit($invoice->invoice_number, 21, ''),
            'CurrencyRef' => ['value' => $invoice->currency_code ?: 'EUR'],
            'Line' => [
                [
                    'Amount' => round((float) ($invoice->amount ?? 0), 2),
                    'DetailType' => 'SalesItemLineDetail',
                    'SalesItemLineDetail' => [
                        'ItemRef' => ['name' => 'Services'],
                    ],
                    'Description' => $invoice->supplier_name
                        ? $invoice->supplier_name.' — '.$invoice->invoice_number
                        : $invoice->invoice_number,
                ],
            ],
        ];
    }

    private function tokenUrl(): string
    {
        return 'https://oauth.platform.intuit.com/oauth2/v1/tokens/bearer';
    }

    private function apiBaseUrl(string $realmId): string
    {
        $env = config('quickbooks.environment', 'sandbox');
        $host = $env === 'production'
            ? 'https://quickbooks.api.intuit.com'
            : 'https://sandbox-quickbooks.api.intuit.com';

        return $host.'/v3/company/'.$realmId;
    }
}
