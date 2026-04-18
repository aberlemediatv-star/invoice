<?php

namespace App\Services\AccountingOauth\Drivers;

use App\Enums\AccountingOauthProvider;
use App\Models\AccountingOauthConnection;
use App\Models\Company;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use RuntimeException;

class FortnoxDriver extends AbstractFormOAuth2AccountingDriver
{
    private const API = 'https://api.fortnox.se/3';

    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::Fortnox;
    }

    protected function oauthConfigKey(): string
    {
        return 'fortnox';
    }

    public function connectAuthorizationUrl(Company $company): string
    {
        $cfg = $this->cfg();
        $nonce = Str::random(40);
        Session::put($this->sessionKey(), [
            'nonce' => $nonce,
            'company_id' => $company->id,
        ]);
        $state = $nonce.'|'.$company->id;

        return $cfg['authorize_url'].'?'.http_build_query([
            'client_id' => $cfg['client_id'],
            'redirect_uri' => $cfg['redirect_uri'],
            'scope' => $cfg['scope'] ?? 'supplierinvoice',
            'state' => $state,
            'access_type' => 'offline',
            'response_type' => 'code',
        ]);
    }

    protected function resolveConnectionContext(string $accessToken, array $tokenResponse, Request $request): array
    {
        $resp = Http::withHeaders([
            'Authorization' => 'Bearer '.$accessToken,
            'Accept' => 'application/json',
        ])->get(self::API.'/companyinformation');

        if (! $resp->successful()) {
            throw new RuntimeException('Fortnox company information failed ('.$resp->status().').');
        }

        $db = $resp->json('CompanyInformation.DatabaseNumber')
            ?? $resp->json('CompanyInformation.OrganizationNumber')
            ?? 'default';

        return [
            'external_account_id' => (string) $db,
            'metadata' => [],
        ];
    }

    public function pushInvoice(AccountingOauthConnection $connection, Invoice $invoice): string
    {
        $this->ensureValidToken($connection);
        $token = $connection->access_token;

        $payload = [
            'SupplierInvoice' => [
                'InvoiceDate' => $invoice->issued_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'DueDate' => $invoice->due_at?->format('Y-m-d') ?? $invoice->issued_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'YourReference' => Str::limit((string) $invoice->invoice_number, 30, ''),
                'Comments' => Str::limit((string) ($invoice->supplier_name ?? ''), 200, ''),
                'Currency' => $invoice->currency_code ?: 'SEK',
                'Total' => round((float) ($invoice->amount ?? 0), 2),
            ],
        ];

        $resp = Http::withHeaders([
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])->post(self::API.'/supplierinvoices', $payload);

        if (! $resp->successful()) {
            Log::error('Fortnox supplier invoice failed', ['body' => Str::limit($resp->body(), 800)]);
            throw new RuntimeException('Fortnox supplier invoice failed ('.$resp->status().').');
        }

        $id = $resp->json('SupplierInvoice.GivenNumber')
            ?? $resp->json('SupplierInvoice.@url')
            ?? $resp->json('SupplierInvoice.DocumentNumber');
        if (! $id) {
            $id = $resp->json('SupplierInvoice.InvoiceNumber');
        }
        if (! $id) {
            throw new RuntimeException('Fortnox: could not read supplier invoice id from response.');
        }

        return (string) $id;
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'fortnox_supplier_invoice_id';
    }
}
