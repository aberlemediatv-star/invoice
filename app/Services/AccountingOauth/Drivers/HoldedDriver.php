<?php

namespace App\Services\AccountingOauth\Drivers;

use App\Enums\AccountingOauthProvider;
use App\Models\AccountingOauthConnection;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class HoldedDriver extends AbstractJsonTokenOAuth2AccountingDriver
{
    private const API = 'https://api.holded.com';

    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::Holded;
    }

    protected function oauthConfigKey(): string
    {
        return 'holded';
    }

    protected function resolveConnectionContext(string $accessToken, array $tokenResponse, Request $request): array
    {
        return [
            'external_account_id' => 'default',
            'metadata' => [],
        ];
    }

    public function pushInvoice(AccountingOauthConnection $connection, Invoice $invoice): string
    {
        $this->ensureValidToken($connection);
        $token = $connection->access_token;
        $amount = round((float) ($invoice->amount ?? 0), 2);
        $payload = [
            'supplierName' => Str::limit((string) ($invoice->supplier_name ?? 'Supplier'), 200, ''),
            'desc' => Str::limit('Invoice '.$invoice->invoice_number, 500, ''),
            'date' => $invoice->issued_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
            'currency' => $invoice->currency_code ?: 'EUR',
            'products' => [[
                'name' => Str::limit((string) $invoice->invoice_number, 120, ''),
                'units' => 1,
                'subtotal' => $amount,
                'tax' => 0,
            ]],
        ];

        $resp = Http::withToken($token)->acceptJson()->post(self::API.'/api/invoicing/v1/purchases', $payload);
        if (! $resp->successful()) {
            Log::error('Holded purchase failed', ['body' => Str::limit($resp->body(), 800)]);
            throw new RuntimeException('Holded purchase create failed ('.$resp->status().').');
        }

        $id = $resp->json('id') ?? $resp->json('_id');
        if (! $id) {
            throw new RuntimeException('Holded: missing purchase id.');
        }

        return (string) $id;
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'holded_purchase_id';
    }
}
