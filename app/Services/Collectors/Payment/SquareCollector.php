<?php

namespace App\Services\Collectors\Payment;

use App\Data\CollectedInvoice;
use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Models\Portal;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\UnimplementedCollectorException;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Square Invoices API — PDF when {@see invoice_pdf_url} is present on the invoice.
 */
class SquareCollector extends BaseCollector
{
    private const BASE = 'https://connect.squareup.com/v2';

    private const SQUARE_VERSION = '2024-10-17';

    public function key(): string
    {
        return 'square';
    }

    public function name(): string
    {
        return 'Square (Invoices)';
    }

    public function country(): Country
    {
        return Country::US;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Payment;
    }

    public function requiredCredentialKeys(): array
    {
        return ['access_token'];
    }

    /**
     * @return Collection<int, CollectedInvoice>
     */
    public function collect(Portal $portal, Carbon $since): Collection
    {
        $token = $this->credentials($portal)['access_token'] ?? '';
        if ($token === '') {
            throw UnimplementedCollectorException::missingCredentials('access_token');
        }

        $results = collect();
        $cursor = null;
        $sinceTs = $since->getTimestamp();

        do {
            $query = ['limit' => 100];
            if ($cursor) {
                $query['cursor'] = $cursor;
            }

            $list = $this->fetchSquareJson($token, self::BASE.'/invoices', $query);
            if ($list === null) {
                throw UnimplementedCollectorException::apiFailure('Square invoices list failed');
            }

            $invoices = $list['invoices'] ?? [];
            foreach ($invoices as $summary) {
                $invoiceId = $summary['id'] ?? '';
                if ($invoiceId === '') {
                    continue;
                }

                $detail = $this->fetchSquareJson($token, self::BASE.'/invoices/'.$invoiceId);
                if ($detail === null) {
                    continue;
                }

                $inv = $detail['invoice'] ?? [];
                $createdAt = $inv['created_at'] ?? null;
                $issued = $createdAt ? CarbonImmutable::parse($createdAt) : CarbonImmutable::now();
                if ($issued->getTimestamp() < $sinceTs) {
                    continue;
                }

                $pdfUrl = $inv['invoice_pdf_url'] ?? null;
                if (! $pdfUrl) {
                    continue;
                }

                $pdf = $this->downloadPdfOrFail(
                    $pdfUrl,
                    ['Authorization' => 'Bearer '.$token],
                    'Square: PDF download failed for invoice '.$invoiceId
                );

                $number = $inv['invoice_number'] ?? $invoiceId;
                $amount = null;
                $currency = 'USD';
                if (isset($inv['payment_requests'][0]['computed_amount_money'])) {
                    $m = $inv['payment_requests'][0]['computed_amount_money'];
                    $amount = isset($m['amount']) ? (int) $m['amount'] / 100.0 : null;
                    $currency = strtoupper($m['currency'] ?? 'USD');
                }

                $results->push($this->makeInvoice(
                    invoiceNumber: (string) $number,
                    issuedAt: $issued,
                    amount: $amount,
                    currencyCode: $currency,
                    pdfBinary: $pdf,
                    metadata: [
                        'seller' => 'Square, Inc.',
                        'source' => 'square_api',
                        'square_invoice_id' => $invoiceId,
                    ],
                ));
            }

            $cursor = $list['cursor'] ?? null;
        } while ($cursor !== null && $cursor !== '');

        return $results;
    }

    /**
     * @param  array<string, string>  $query
     * @return array<string, mixed>|null
     */
    private function fetchSquareJson(string $token, string $url, array $query = []): ?array
    {
        try {
            $response = Http::withToken($token)
                ->withHeaders(['Square-Version' => self::SQUARE_VERSION])
                ->acceptJson()
                ->timeout(45)
                ->get($url, $query);

            if (! $response->successful()) {
                Log::warning('Square API failed', ['url' => $url, 'status' => $response->status()]);

                return null;
            }

            return $response->json();
        } catch (\Throwable $e) {
            Log::warning('Square API error', ['error' => $e->getMessage()]);

            return null;
        }
    }
}
