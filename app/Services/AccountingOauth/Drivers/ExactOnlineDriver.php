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

class ExactOnlineDriver extends AbstractFormOAuth2AccountingDriver
{
    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::ExactOnline;
    }

    protected function oauthConfigKey(): string
    {
        return 'exact_online';
    }

    protected function resolveConnectionContext(string $accessToken, array $tokenResponse, Request $request): array
    {
        $base = rtrim((string) ($this->cfg()['api_host'] ?? ''), '/');
        $me = Http::withToken($accessToken)->acceptJson()->get($base.'/api/v1/current/Me');
        if (! $me->successful()) {
            throw new RuntimeException('Exact Online /current/Me failed ('.$me->status().').');
        }
        $json = $me->json();
        $division = $json['CurrentDivision'] ?? $json['d']['CurrentDivision'] ?? null;
        if (! $division) {
            throw new RuntimeException('Exact Online: CurrentDivision missing.');
        }

        return [
            'external_account_id' => (string) $division,
            'metadata' => [],
        ];
    }

    public function pushInvoice(AccountingOauthConnection $connection, Invoice $invoice): string
    {
        $this->ensureValidToken($connection);
        $base = rtrim((string) ($this->cfg()['api_host'] ?? ''), '/');
        $division = $connection->external_account_id;
        $token = $connection->access_token;

        $supplierName = Str::limit((string) ($invoice->supplier_name ?? 'Supplier'), 100, '');
        $accountResp = Http::withToken($token)->acceptJson()->post(
            $base.'/api/v1/'.$division.'/crm/Accounts',
            [
                'Name' => $supplierName,
            ]
        );
        if (! $accountResp->successful()) {
            Log::error('Exact supplier create failed', ['body' => Str::limit($accountResp->body(), 600)]);
            throw new RuntimeException('Exact Online supplier create failed ('.$accountResp->status().').');
        }
        $supplierId = $accountResp->json('d.ID') ?? $accountResp->json('ID');
        if (! $supplierId) {
            throw new RuntimeException('Exact Online: missing supplier id.');
        }

        $amount = round((float) ($invoice->amount ?? 0), 2);
        $entry = [
            'Supplier' => $supplierId,
            'Journal' => '60',
            'AmountFC' => $amount,
            'Date' => $invoice->issued_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
            'Description' => Str::limit((string) $invoice->invoice_number, 100, ''),
        ];

        $resp = Http::withToken($token)->acceptJson()->post(
            $base.'/api/v1/'.$division.'/purchaseentry/PurchaseEntries',
            $entry
        );
        if (! $resp->successful()) {
            Log::error('Exact purchase entry failed', ['body' => Str::limit($resp->body(), 800)]);
            throw new RuntimeException('Exact Online purchase entry failed ('.$resp->status().').');
        }

        $entryId = $resp->json('d.EntryID') ?? $resp->json('EntryID');
        if (! $entryId) {
            throw new RuntimeException('Exact Online: missing EntryID.');
        }

        return (string) $entryId;
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'exact_online_purchase_entry_id';
    }
}
