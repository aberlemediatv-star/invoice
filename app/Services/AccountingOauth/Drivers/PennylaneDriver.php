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

class PennylaneDriver extends AbstractFormOAuth2AccountingDriver
{
    private const API = 'https://app.pennylane.com/api/external/v2';

    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::Pennylane;
    }

    protected function oauthConfigKey(): string
    {
        return 'pennylane';
    }

    protected function resolveConnectionContext(string $accessToken, array $tokenResponse, Request $request): array
    {
        $resp = Http::withToken($accessToken)->acceptJson()->get(self::API.'/companies');
        if (! $resp->successful()) {
            return [
                'external_account_id' => 'default',
                'metadata' => [],
            ];
        }
        $first = $resp->json('0.id')
            ?? $resp->json('companies.0.id')
            ?? $resp->json('data.0.id')
            ?? $resp->json('results.0.id');

        return [
            'external_account_id' => $first ? (string) $first : 'default',
            'metadata' => [],
        ];
    }

    public function pushInvoice(AccountingOauthConnection $connection, Invoice $invoice): string
    {
        $this->ensureValidToken($connection);
        $token = $connection->access_token;

        $body = [
            'name' => Str::limit((string) ($invoice->supplier_name ?? 'Supplier'), 200, ''),
            'reg_no' => null,
            'country_alpha2' => 'FR',
        ];

        $resp = Http::withToken($token)->acceptJson()->post(self::API.'/suppliers', $body);
        if (! $resp->successful()) {
            Log::error('Pennylane supplier create failed', ['body' => Str::limit($resp->body(), 800)]);
            throw new RuntimeException('Pennylane supplier create failed ('.$resp->status().').');
        }

        $id = $resp->json('id') ?? $resp->json('supplier.id');
        if (! $id) {
            throw new RuntimeException('Pennylane: missing supplier id.');
        }

        return (string) $id;
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'pennylane_supplier_id';
    }
}
