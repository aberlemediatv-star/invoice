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
 * FedEx Billing Online via API (OAuth 2.0 client credentials).
 * Credentials: client_id, client_secret, account_number.
 * https://developer.fedex.com/api/en-us/catalog.html
 */
class FedexCollector extends AbstractCarrierCollector
{
    private const AUTH_URL = 'https://apis.fedex.com/oauth/token';

    private const INVOICES_URL = 'https://apis.fedex.com/invoice/v1/invoices/retrieval';

    protected function carrierKey(): string
    {
        return 'fedex';
    }

    protected function carrierLabel(): string
    {
        return 'FedEx';
    }

    protected function carrierCountry(): Country
    {
        return Country::US;
    }

    public function requiredCredentialKeys(): array
    {
        return ['client_id', 'client_secret', 'account_number'];
    }

    /**
     * @return Collection<int, CollectedInvoice>
     */
    public function collect(Portal $portal, Carbon $since): Collection
    {
        $creds = $this->credentials($portal);
        $clientId = $creds['client_id'] ?? '';
        $clientSecret = $creds['client_secret'] ?? '';
        $account = $creds['account_number'] ?? '';

        if ($clientId === '' || $clientSecret === '' || $account === '') {
            throw UnimplementedCollectorException::missingCredentials('client_id, client_secret, account_number');
        }

        $token = $this->authenticate($clientId, $clientSecret);
        if ($token === null) {
            throw UnimplementedCollectorException::apiFailure('FedEx OAuth token request failed');
        }

        $invoiceData = $this->fetchInvoices($token, $account, $since);
        if ($invoiceData === null) {
            throw UnimplementedCollectorException::apiFailure('FedEx invoice list request failed');
        }

        $results = collect();

        foreach ($invoiceData as $inv) {
            $number = $inv['invoiceNumber'] ?? '';
            $dateStr = $inv['invoiceDate'] ?? '';

            if ($number === '') {
                continue;
            }

            $date = $dateStr !== '' ? CarbonImmutable::parse($dateStr) : CarbonImmutable::now();

            if ($date->isBefore($since)) {
                continue;
            }

            $pdf = $this->fetchInvoiceDocument($token, $account, $number);
            if ($pdf === null) {
                throw UnimplementedCollectorException::apiFailure(
                    'FedEx: PDF download failed for invoice '.$number
                );
            }

            $amount = isset($inv['balanceDue']) ? (float) $inv['balanceDue'] : (isset($inv['invoiceAmount']) ? (float) $inv['invoiceAmount'] : null);
            $currency = strtoupper($inv['currencyCode'] ?? 'USD');

            $results->push($this->makeInvoice(
                invoiceNumber: $number,
                issuedAt: $date,
                amount: $amount,
                currencyCode: $currency,
                pdfBinary: $pdf,
                metadata: [
                    'seller' => 'FedEx Corporation',
                    'source' => 'fedex_api',
                    'account_number' => $account,
                ],
            ));
        }

        return $results;
    }

    private function authenticate(string $clientId, string $clientSecret): ?string
    {
        try {
            $response = Http::retry(3, 400, null, false)
                ->asForm()
                ->timeout(20)
                ->post(self::AUTH_URL, [
                    'grant_type' => 'client_credentials',
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                ]);

            if ($response->successful()) {
                return $response->json('access_token');
            }

            Log::warning('FedEx auth failed', [
                'status' => $response->status(),
                'body_excerpt' => mb_substr($response->body(), 0, 200),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::warning('FedEx auth error', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * @return list<array<string, mixed>>|null
     */
    private function fetchInvoices(string $token, string $account, Carbon $since): ?array
    {
        try {
            $response = Http::retry(3, 500, null, false)
                ->withToken($token)
                ->acceptJson()
                ->timeout(45)
                ->post(self::INVOICES_URL, [
                    'accountNumber' => $account,
                    'invoiceDateRange' => [
                        'beginDate' => $since->format('Y-m-d'),
                        'endDate' => now()->format('Y-m-d'),
                    ],
                ]);

            if ($response->successful()) {
                return $response->json('output.invoices') ?? $response->json('invoices') ?? [];
            }

            Log::warning('FedEx invoice list failed', [
                'status' => $response->status(),
                'body_excerpt' => mb_substr($response->body(), 0, 200),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::warning('FedEx API error', ['error' => $e->getMessage()]);

            return null;
        }
    }

    private function fetchInvoiceDocument(string $token, string $account, string $invoiceNumber): ?string
    {
        try {
            $response = Http::retry(3, 800, null, false)
                ->withToken($token)
                ->accept('application/pdf')
                ->timeout(90)
                ->post('https://apis.fedex.com/invoice/v1/invoices/documents', [
                    'accountNumber' => $account,
                    'invoiceNumber' => $invoiceNumber,
                ]);

            if ($response->successful()) {
                $body = $response->body();

                return strlen($body) > 100 ? $body : null;
            }

            Log::warning('FedEx document download failed', [
                'invoice' => $invoiceNumber,
                'status' => $response->status(),
                'body_excerpt' => mb_substr($response->body(), 0, 200),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::warning('FedEx document error', [
                'invoice' => $invoiceNumber,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
