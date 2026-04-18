<?php

namespace App\Services\Collectors\Shipping;

use App\Data\CollectedInvoice;
use App\Enums\Country;
use App\Models\Portal;
use App\Services\Collectors\UnimplementedCollectorException;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * DHL Express: uses the DHL Express MyBill API (OAuth).
 * Credentials: api_key (DHL developer API key), account_number.
 * https://developer.dhl.com/api-reference/dhl-express-mybill
 */
class DhlExpressCollector extends AbstractCarrierCollector
{
    private const BASE_URL = 'https://express.api.dhl.com/mybill/invoices';

    protected function carrierKey(): string
    {
        return 'dhl_express';
    }

    protected function carrierLabel(): string
    {
        return 'DHL Express';
    }

    protected function carrierCountry(): Country
    {
        return Country::DE;
    }

    public function requiredCredentialKeys(): array
    {
        return ['api_key', 'account_number'];
    }

    /**
     * @return Collection<int, CollectedInvoice>
     */
    public function collect(Portal $portal, Carbon $since): Collection
    {
        $creds = $this->credentials($portal);
        $apiKey = $creds['api_key'] ?? '';
        $account = $creds['account_number'] ?? '';

        if ($apiKey === '' || $account === '') {
            throw UnimplementedCollectorException::missingCredentials('api_key, account_number');
        }

        $headers = [
            'DHL-API-Key' => $apiKey,
            'Accept' => 'application/json',
        ];

        try {
            $response = Http::retry(3, 500, null, false)
                ->withHeaders($headers)
                ->timeout(45)
                ->get(self::BASE_URL, [
                    'accountNumber' => $account,
                    'dateFrom' => $since->format('Y-m-d'),
                    'dateTo' => now()->format('Y-m-d'),
                ]);

            if (! $response->successful()) {
                Log::warning('DHL Express API failed', [
                    'status' => $response->status(),
                    'body_excerpt' => mb_substr($response->body(), 0, 200),
                ]);

                throw UnimplementedCollectorException::apiFailure('DHL Express API HTTP '.$response->status());
            }

            $invoices = $response->json('invoices') ?? [];
        } catch (UnimplementedCollectorException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::warning('DHL Express API error', ['error' => $e->getMessage()]);

            throw UnimplementedCollectorException::apiFailure($e->getMessage());
        }

        $results = collect();

        foreach ($invoices as $inv) {
            $number = $inv['invoiceNumber'] ?? '';
            $dateStr = $inv['invoiceDate'] ?? '';
            $pdfUrl = $inv['documentUrl'] ?? ($inv['pdfUrl'] ?? '');

            if ($number === '' || $pdfUrl === '') {
                continue;
            }

            $date = $dateStr !== '' ? CarbonImmutable::parse($dateStr) : CarbonImmutable::now();

            if ($date->isBefore($since)) {
                continue;
            }

            $pdf = $this->downloadPdfOrFail(
                $pdfUrl,
                $headers,
                'DHL Express: PDF download failed for invoice '.$number
            );

            $amount = isset($inv['totalAmount']) ? (float) $inv['totalAmount'] : null;
            $currency = strtoupper($inv['currency'] ?? 'EUR');

            $results->push($this->makeInvoice(
                invoiceNumber: $number,
                issuedAt: $date,
                amount: $amount,
                currencyCode: $currency,
                pdfBinary: $pdf,
                metadata: [
                    'seller' => 'DHL Express',
                    'source' => 'dhl_express_api',
                    'account_number' => $account,
                ],
            ));
        }

        return $results;
    }
}
