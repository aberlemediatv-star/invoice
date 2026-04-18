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

class VismaEaccountingDriver extends AbstractFormOAuth2AccountingDriver
{
    private const API = 'https://eaccountingapi.vismaonline.com/v2';

    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::VismaEaccounting;
    }

    protected function oauthConfigKey(): string
    {
        return 'visma_eaccounting';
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
            'response_type' => 'code',
            'scope' => $cfg['scope'] ?? 'ea:api offline_access',
            'state' => $state,
            'nonce' => Str::random(16),
        ]);
    }

    protected function tokenExchangeFormExtras(string $grantType): array
    {
        if ($grantType === 'refresh_token') {
            return [];
        }

        $scope = $this->cfg()['scope'] ?? 'ea:api offline_access';

        return [
            'scope' => $scope,
        ];
    }

    protected function resolveConnectionContext(string $accessToken, array $tokenResponse, Request $request): array
    {
        $resp = Http::withToken($accessToken)->acceptJson()->get(self::API.'/companysettings');
        if (! $resp->successful()) {
            return [
                'external_account_id' => 'default',
                'metadata' => [],
            ];
        }

        $id = $resp->json('CompanyId') ?? $resp->json('Id') ?? 'default';

        return [
            'external_account_id' => (string) $id,
            'metadata' => [],
        ];
    }

    public function pushInvoice(AccountingOauthConnection $connection, Invoice $invoice): string
    {
        $this->ensureValidToken($connection);
        $token = $connection->access_token;

        $payload = [
            'SupplierName' => Str::limit((string) ($invoice->supplier_name ?? 'Supplier'), 200, ''),
            'InvoiceDate' => $invoice->issued_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
            'DueDate' => $invoice->due_at?->format('Y-m-d') ?? $invoice->issued_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
            'CurrencyCode' => $invoice->currency_code ?: 'SEK',
            'TotalAmount' => round((float) ($invoice->amount ?? 0), 2),
            'SupplierInvoiceNumber' => Str::limit((string) $invoice->invoice_number, 50, ''),
        ];

        $resp = Http::withToken($token)->acceptJson()->post(self::API.'/supplierinvoices', $payload);
        if (! $resp->successful()) {
            Log::error('Visma supplier invoice failed', ['body' => Str::limit($resp->body(), 800)]);
            throw new RuntimeException('Visma eAccounting supplier invoice failed ('.$resp->status().').');
        }

        $id = $resp->json('Id') ?? $resp->json('id');
        if (! $id) {
            throw new RuntimeException('Visma: missing supplier invoice id.');
        }

        return (string) $id;
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'visma_eaccounting_supplier_invoice_id';
    }
}
