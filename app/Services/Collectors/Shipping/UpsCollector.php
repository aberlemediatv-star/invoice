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
 * UPS Billing Center via API (OAuth 2.0 client credentials flow).
 * Credentials: client_id, client_secret, account_number.
 * https://developer.ups.com/api/reference
 */
class UpsCollector extends AbstractCarrierCollector
{
    private const AUTH_URL = 'https://onlinetools.ups.com/security/v1/oauth/token';

    private const INVOICES_URL = 'https://onlinetools.ups.com/api/invoices/v1/invoices';

    protected function carrierKey(): string
    {
        return 'ups';
    }

    protected function carrierLabel(): string
    {
        return 'UPS';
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
            throw UnimplementedCollectorException::apiFailure('UPS OAuth token request failed');
        }

        $invoices = $this->fetchInvoices($token, $account, $since);
        if ($invoices === null) {
            throw UnimplementedCollectorException::apiFailure('UPS invoice list request failed');
        }

        $results = collect();

        foreach ($invoices as $inv) {
            $number = $inv['invoiceNumber'] ?? ($inv['InvoiceNumber'] ?? '');
            $dateStr = $inv['invoiceDate'] ?? ($inv['InvoiceDate'] ?? '');
            $pdfUrl = $inv['invoicePDFURL'] ?? ($inv['documentURL'] ?? '');

            if ($number === '' || $pdfUrl === '') {
                continue;
            }

            $date = $dateStr !== '' ? CarbonImmutable::parse($dateStr) : CarbonImmutable::now();

            if ($date->isBefore($since)) {
                continue;
            }

            $pdf = $this->downloadPdfOrFail(
                $pdfUrl,
                ['Authorization' => "Bearer {$token}"],
                'UPS: PDF download failed for invoice '.$number
            );

            $amount = isset($inv['invoiceAmount']) ? (float) $inv['invoiceAmount'] : null;
            $currency = strtoupper($inv['currencyCode'] ?? 'USD');

            $results->push($this->makeInvoice(
                invoiceNumber: $number,
                issuedAt: $date,
                amount: $amount,
                currencyCode: $currency,
                pdfBinary: $pdf,
                metadata: [
                    'seller' => 'United Parcel Service',
                    'source' => 'ups_api',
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
                ->withBasicAuth($clientId, $clientSecret)
                ->timeout(20)
                ->post(self::AUTH_URL, ['grant_type' => 'client_credentials']);

            if ($response->successful()) {
                return $response->json('access_token');
            }

            Log::warning('UPS auth failed', [
                'status' => $response->status(),
                'body_excerpt' => mb_substr($response->body(), 0, 200),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::warning('UPS auth error', ['error' => $e->getMessage()]);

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
                ->get(self::INVOICES_URL, [
                    'AccountNumber' => $account,
                    'InvoiceDateFrom' => $since->format('Y-m-d'),
                    'InvoiceDateTo' => now()->format('Y-m-d'),
                ]);

            if ($response->successful()) {
                return $response->json('invoices') ?? $response->json('Invoices') ?? [];
            }

            Log::warning('UPS invoice list failed', [
                'status' => $response->status(),
                'body_excerpt' => mb_substr($response->body(), 0, 200),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::warning('UPS API error', ['error' => $e->getMessage()]);

            return null;
        }
    }
}
