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

class BexioDriver extends AbstractFormOAuth2AccountingDriver
{
    private const API = 'https://api.bexio.com';

    public function provider(): AccountingOauthProvider
    {
        return AccountingOauthProvider::Bexio;
    }

    protected function oauthConfigKey(): string
    {
        return 'bexio';
    }

    protected function resolveConnectionContext(string $accessToken, array $tokenResponse, Request $request): array
    {
        $me = Http::withToken($accessToken)->acceptJson()->get(self::API.'/3.0/users/me');
        if (! $me->successful()) {
            throw new RuntimeException('Bexio profile failed ('.$me->status().').');
        }
        $id = $me->json('id') ?? $me->json('userid');
        if (! $id) {
            throw new RuntimeException('Bexio: could not resolve user id.');
        }

        return [
            'external_account_id' => (string) $id,
            'metadata' => [],
        ];
    }

    public function pushInvoice(AccountingOauthConnection $connection, Invoice $invoice): string
    {
        $this->ensureValidToken($connection);
        $token = $connection->access_token;

        $supplierId = $this->bexioResolveSupplierId($token, (string) ($invoice->supplier_name ?? 'Supplier'));
        $taxId = $this->bexioResolveTaxId($token, $connection);
        $bookingAccountId = $this->bexioResolveBookingAccountId($token, $connection);

        $amount = round((float) ($invoice->amount ?? 0), 2);
        $payload = [
            'supplier_id' => $supplierId,
            'vendor_ref' => Str::limit((string) $invoice->invoice_number, 120, ''),
            'title' => Str::limit('Invoice '.$invoice->invoice_number, 200, ''),
            'bill_date' => $invoice->issued_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
            'due_date' => $invoice->due_at?->format('Y-m-d') ?? $invoice->issued_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
            'amount_man' => $amount,
            'amount_calc' => $amount,
            'manual_amount' => true,
            'currency_code' => $invoice->currency_code ?: 'CHF',
            'item_net' => false,
            'split_into_line_items' => true,
            'line_items' => [[
                'position' => 0,
                'title' => Str::limit(($invoice->supplier_name ?? 'Line').' — '.$invoice->invoice_number, 500, ''),
                'tax_id' => $taxId,
                'amount' => $amount,
                'booking_account_id' => $bookingAccountId,
            ]],
        ];

        $resp = Http::withToken($token)->acceptJson()->post(self::API.'/4.0/purchase/bills', $payload);
        if (! $resp->successful()) {
            Log::error('Bexio purchase bill failed', ['body' => Str::limit($resp->body(), 800)]);
            throw new RuntimeException('Bexio purchase bill failed ('.$resp->status().').');
        }

        $id = $resp->json('id');
        if (! $id) {
            throw new RuntimeException('Bexio: missing bill id in response.');
        }

        return (string) $id;
    }

    public function invoiceMetadataPushedKey(): string
    {
        return 'bexio_purchase_bill_id';
    }

    private function bexioResolveSupplierId(string $token, string $supplierName): int
    {
        $resp = Http::withToken($token)->acceptJson()->get(self::API.'/4.0/purchase/suppliers', [
            'limit' => 100,
        ]);
        if (! $resp->successful()) {
            throw new RuntimeException('Bexio suppliers list failed ('.$resp->status().').');
        }
        $rows = $resp->json('data', $resp->json());
        if (! is_array($rows)) {
            $rows = [];
        }
        $needle = Str::lower(Str::ascii($supplierName));
        if ($needle === '') {
            $first = $rows[0] ?? null;

            return is_array($first) && isset($first['id']) ? (int) $first['id'] : throw new RuntimeException('Bexio: no suppliers available.');
        }
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $name = Str::lower(Str::ascii((string) ($row['name'] ?? $row['vendor'] ?? '')));
            $prefix = Str::substr($needle, 0, min(20, Str::length($needle)));
            if ($name !== '' && $prefix !== '' && Str::contains($name, $prefix)) {
                return (int) ($row['id'] ?? $row['supplier_id'] ?? 0) ?: throw new RuntimeException('Bexio: invalid supplier row.');
            }
        }
        $first = $rows[0] ?? null;
        if (is_array($first) && isset($first['id'])) {
            return (int) $first['id'];
        }

        throw new RuntimeException('Bexio: add at least one purchase supplier, or adjust the supplier name to match.');
    }

    private function bexioResolveTaxId(string $token, AccountingOauthConnection $connection): int
    {
        $cached = $connection->metadata['bexio_default_tax_id'] ?? null;
        if ($cached) {
            return (int) $cached;
        }

        $resp = Http::withToken($token)->acceptJson()->get(self::API.'/3.0/taxes');
        if (! $resp->successful()) {
            throw new RuntimeException('Bexio taxes list failed ('.$resp->status().').');
        }
        $list = $this->bexioDecodeList($resp->json());
        $first = $list[0] ?? null;
        $taxId = is_array($first) ? (int) ($first['id'] ?? 0) : 0;
        if (! $taxId) {
            throw new RuntimeException('Bexio: no tax definitions returned.');
        }
        $connection->metadata = array_merge($connection->metadata ?? [], ['bexio_default_tax_id' => $taxId]);
        $connection->save();

        return $taxId;
    }

    private function bexioResolveBookingAccountId(string $token, AccountingOauthConnection $connection): int
    {
        $cached = $connection->metadata['bexio_default_booking_account_id'] ?? null;
        if ($cached) {
            return (int) $cached;
        }

        $candidates = [
            self::API.'/3.0/kb_booking_account',
            self::API.'/3.0/accounts',
        ];
        $list = [];
        foreach ($candidates as $url) {
            $resp = Http::withToken($token)->acceptJson()->get($url);
            if ($resp->successful()) {
                $list = $this->bexioDecodeList($resp->json());
                if ($list !== []) {
                    break;
                }
            }
        }
        $first = $list[0] ?? null;
        $accId = is_array($first) ? (int) ($first['id'] ?? 0) : 0;
        if (! $accId) {
            throw new RuntimeException('Bexio: could not resolve a booking account (kb_booking_account / accounts).');
        }
        $connection->metadata = array_merge($connection->metadata ?? [], ['bexio_default_booking_account_id' => $accId]);
        $connection->save();

        return $accId;
    }

    /**
     * @param  array<string, mixed>|list<mixed>|null  $json
     * @return list<array<string, mixed>>
     */
    private function bexioDecodeList(?array $json): array
    {
        if ($json === null) {
            return [];
        }
        if ($json !== [] && array_keys($json) === range(0, count($json) - 1)) {
            /** @var list<array<string, mixed>> $json */
            return $json;
        }
        if (isset($json['result']) && is_array($json['result'])) {
            /** @var list<array<string, mixed>> */
            return $json['result'];
        }
        if (isset($json['data']) && is_array($json['data'])) {
            /** @var list<array<string, mixed>> */
            return $json['data'];
        }

        return [];
    }
}
