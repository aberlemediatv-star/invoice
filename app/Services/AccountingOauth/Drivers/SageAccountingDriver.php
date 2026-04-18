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

class SageAccountingDriver extends AbstractFormOAuth2AccountingDriver
{
    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::SageAccounting;
    }

    protected function oauthConfigKey(): string
    {
        return 'sage_accounting';
    }

    protected function resolveConnectionContext(string $accessToken, array $tokenResponse, Request $request): array
    {
        $site = $tokenResponse['resource_owner_id']
            ?? $tokenResponse['resourceOwnerId']
            ?? $tokenResponse['resource_owner']
            ?? null;
        if (! $site) {
            throw new RuntimeException('Sage Accounting: token response missing resource_owner_id.');
        }

        return [
            'external_account_id' => (string) $site,
            'metadata' => [],
        ];
    }

    public function pushInvoice(AccountingOauthConnection $connection, Invoice $invoice): string
    {
        $this->ensureValidToken($connection);
        $base = rtrim((string) ($this->cfg()['api_base'] ?? ''), '/');
        $site = $connection->external_account_id;
        $token = $connection->access_token;

        $payload = [
            'purchase_invoice' => [
                'contact_name' => Str::limit((string) ($invoice->supplier_name ?? 'Supplier'), 200, ''),
                'reference' => Str::limit((string) $invoice->invoice_number, 50, ''),
                'date' => $invoice->issued_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'due_date' => $invoice->due_at?->format('Y-m-d') ?? $invoice->issued_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'total_paid' => round((float) ($invoice->amount ?? 0), 2),
                'currency' => $invoice->currency_code ?: 'GBP',
            ],
        ];

        $resp = Http::withToken($token)
            ->withHeaders(['X-Site' => $site, 'Accept' => 'application/json'])
            ->post($base.'/purchase_invoices', $payload);

        if (! $resp->successful()) {
            Log::error('Sage purchase invoice failed', ['body' => Str::limit($resp->body(), 800)]);
            throw new RuntimeException('Sage Accounting purchase invoice failed ('.$resp->status().').');
        }

        $id = $resp->json('id') ?? $resp->json('purchase_invoice.id');
        if (! $id) {
            throw new RuntimeException('Sage Accounting: missing purchase invoice id.');
        }

        return (string) $id;
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'sage_accounting_purchase_invoice_id';
    }
}
