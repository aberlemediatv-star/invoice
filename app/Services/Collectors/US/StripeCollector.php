<?php

namespace App\Services\Collectors\US;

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
 * Stripe billing invoices via REST API (no SDK dependency).
 * Credential: api_key (secret key sk_live_…)
 *
 * Fetches invoices from Stripe → downloads PDF for each → yields CollectedInvoice.
 * https://docs.stripe.com/api/invoices/list
 */
class StripeCollector extends BaseCollector
{
    private const BASE = 'https://api.stripe.com/v1';

    public function key(): string
    {
        return 'stripe';
    }

    public function name(): string
    {
        return 'Stripe (Invoices)';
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
        return ['api_key'];
    }

    /**
     * @return Collection<int, CollectedInvoice>
     */
    public function collect(Portal $portal, Carbon $since): Collection
    {
        $creds = $this->credentials($portal);
        $apiKey = $creds['api_key'] ?? '';

        if ($apiKey === '') {
            throw UnimplementedCollectorException::missingCredentials('api_key');
        }

        $results = collect();
        $startingAfter = null;
        $sinceTs = $since->getTimestamp();

        do {
            $params = [
                'limit' => 100,
                'status' => 'paid',
                'created[gte]' => $sinceTs,
            ];
            if ($startingAfter) {
                $params['starting_after'] = $startingAfter;
            }

            $data = $this->apiCall($apiKey, '/invoices', $params);
            if ($data === null) {
                throw UnimplementedCollectorException::apiFailure('Stripe invoices API unreachable or rejected credentials');
            }

            $items = $data['data'] ?? [];

            foreach ($items as $inv) {
                $number = $inv['number'] ?? $inv['id'] ?? '';
                $pdfUrl = $inv['invoice_pdf'] ?? null;

                if ($number === '' || ! $pdfUrl) {
                    continue;
                }

                $pdf = $this->downloadPdfOrFail(
                    $pdfUrl,
                    [],
                    'Stripe: PDF download failed for invoice '.($inv['id'] ?? $number)
                );

                $date = CarbonImmutable::createFromTimestamp($inv['created'] ?? time());
                $amount = isset($inv['total']) ? $inv['total'] / 100.0 : null;
                $currency = strtoupper($inv['currency'] ?? 'USD');

                $results->push($this->makeInvoice(
                    invoiceNumber: $number,
                    issuedAt: $date,
                    amount: $amount,
                    currencyCode: $currency,
                    pdfBinary: $pdf,
                    metadata: [
                        'seller' => 'Stripe, Inc.',
                        'source' => 'stripe_api',
                        'stripe_invoice_id' => $inv['id'] ?? null,
                        'customer' => $inv['customer'] ?? null,
                        'due_at' => isset($inv['due_date']) ? CarbonImmutable::createFromTimestamp($inv['due_date'])->toDateString() : null,
                    ],
                ));
            }

            $hasMore = $data['has_more'] ?? false;
            $startingAfter = $hasMore && $items !== [] ? end($items)['id'] ?? null : null;
        } while ($hasMore && $startingAfter);

        return $results;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function apiCall(string $apiKey, string $path, array $params = []): ?array
    {
        try {
            $response = Http::withBasicAuth($apiKey, '')
                ->acceptJson()
                ->timeout(30)
                ->get(self::BASE.$path, $params);

            if (! $response->successful()) {
                Log::warning('Stripe API failed', ['path' => $path, 'status' => $response->status()]);

                return null;
            }

            return $response->json() ?? [];
        } catch (\Throwable $e) {
            Log::warning('Stripe API error', ['path' => $path, 'error' => $e->getMessage()]);

            return null;
        }
    }
}
