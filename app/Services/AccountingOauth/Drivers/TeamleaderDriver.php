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

class TeamleaderDriver extends AbstractFormOAuth2AccountingDriver
{
    private const API = 'https://api.focus.teamleader.eu';

    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::Teamleader;
    }

    protected function oauthConfigKey(): string
    {
        return 'teamleader';
    }

    protected function resolveConnectionContext(string $accessToken, array $tokenResponse, Request $request): array
    {
        $resp = Http::withToken($accessToken)->acceptJson()->post(self::API.'/users.me', []);
        if (! $resp->successful()) {
            return [
                'external_account_id' => 'user',
                'metadata' => [],
            ];
        }

        $id = $resp->json('data.id') ?? 'user';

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
            'name' => Str::limit((string) ($invoice->supplier_name ?? 'Supplier'), 200, ''),
            'remarks' => Str::limit('Invoice '.$invoice->invoice_number.' — '.round((float) ($invoice->amount ?? 0), 2).' '.$invoice->currency_code, 5000, ''),
        ];

        $resp = Http::withToken($token)->acceptJson()->post(self::API.'/companies.add', $payload);
        if (! $resp->successful()) {
            Log::error('Teamleader companies.add failed', ['body' => Str::limit($resp->body(), 800)]);
            throw new RuntimeException('Teamleader company create failed ('.$resp->status().').');
        }

        $id = $resp->json('data.id');
        if (! $id) {
            throw new RuntimeException('Teamleader: missing company id.');
        }

        return (string) $id;
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'teamleader_company_id';
    }
}
