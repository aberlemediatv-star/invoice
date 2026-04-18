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
 * Mollie account invoices (fees / statements) via REST API.
 *
 * @see https://docs.mollie.com/reference/list-invoices
 */
class MollieCollector extends BaseCollector
{
    private const BASE = 'https://api.mollie.com/v2';

    public function key(): string
    {
        return 'mollie';
    }

    public function name(): string
    {
        return 'Mollie (account invoices)';
    }

    public function country(): Country
    {
        return Country::NL;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Payment;
    }

    public function requiredCredentialKeys(): array
    {
        return ['api_key'];
    }

    /**
     * @return Collection<int, CollectedInvoice>
     */
    public function collect(Portal $portal, Carbon $since): Collection
    {
        $apiKey = $this->credentials($portal)['api_key'] ?? '';
        if ($apiKey === '') {
            throw UnimplementedCollectorException::missingCredentials('api_key');
        }

        $results = collect();
        $url = self::BASE.'/invoices';

        do {
            $data = $this->fetchMollieJson($apiKey, $url);
            if ($data === null) {
                throw UnimplementedCollectorException::apiFailure('Mollie invoices API unreachable or invalid api_key');
            }

            $invoices = $data['_embedded']['invoices'] ?? [];

            foreach ($invoices as $inv) {
                $reference = $inv['reference'] ?? $inv['id'] ?? '';
                $pdfHref = $inv['_links']['pdf']['href'] ?? null;
                $issuedRaw = $inv['issuedAt'] ?? null;

                if ($reference === '' || ! $pdfHref) {
                    continue;
                }

                $issued = $issuedRaw ? CarbonImmutable::parse($issuedRaw) : CarbonImmutable::now();
                if ($issued->isBefore($since)) {
                    continue;
                }

                $pdf = $this->downloadPdfOrFail(
                    $pdfHref,
                    ['Authorization' => 'Bearer '.$apiKey],
                    'Mollie: PDF download failed for invoice '.$reference
                );

                $amount = isset($inv['amount']['value']) ? (float) $inv['amount']['value'] : null;
                $currency = strtoupper($inv['amount']['currency'] ?? 'EUR');

                $results->push($this->makeInvoice(
                    invoiceNumber: $reference,
                    issuedAt: $issued,
                    amount: $amount,
                    currencyCode: $currency,
                    pdfBinary: $pdf,
                    metadata: [
                        'seller' => 'Mollie B.V.',
                        'source' => 'mollie_api',
                        'mollie_invoice_id' => $inv['id'] ?? null,
                    ],
                ));
            }

            $next = $data['_links']['next']['href'] ?? null;
            $url = $next;
        } while ($url !== null && $url !== '');

        return $results;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchMollieJson(string $apiKey, string $url): ?array
    {
        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout(45)
                ->get($url);

            if (! $response->successful()) {
                Log::warning('Mollie API failed', ['url' => $url, 'status' => $response->status()]);

                return null;
            }

            return $response->json();
        } catch (\Throwable $e) {
            Log::warning('Mollie API error', ['error' => $e->getMessage()]);

            return null;
        }
    }
}
