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
 * DigitalOcean: public API.
 * Credential: api_token (Personal Access Token with billing scope).
 * https://docs.digitalocean.com/reference/api/api-reference/#operation/invoices_list
 */
class DigitalOceanCollector extends BaseCollector
{
    private const BASE = 'https://api.digitalocean.com/v2';

    public function key(): string
    {
        return 'digitalocean';
    }

    public function name(): string
    {
        return 'DigitalOcean';
    }

    public function country(): Country
    {
        return Country::US;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Hosting;
    }

    public function requiredCredentialKeys(): array
    {
        return ['api_token'];
    }

    /**
     * @return Collection<int, CollectedInvoice>
     */
    public function collect(Portal $portal, Carbon $since): Collection
    {
        $creds = $this->credentials($portal);
        $token = $creds['api_token'] ?? '';

        if ($token === '') {
            throw UnimplementedCollectorException::missingCredentials('api_token');
        }

        $invoices = $this->fetchInvoiceList($token);
        if ($invoices === null) {
            throw UnimplementedCollectorException::apiFailure('DigitalOcean API unreachable or invalid token');
        }

        $results = collect();

        foreach ($invoices as $inv) {
            $uuid = $inv['invoice_uuid'] ?? '';
            $period = $inv['invoice_period'] ?? '';

            if ($uuid === '') {
                continue;
            }

            $date = $period !== '' ? CarbonImmutable::parse($period.'-01') : CarbonImmutable::now();

            if ($date->isBefore($since)) {
                continue;
            }

            $pdf = $this->fetchInvoicePdf($token, $uuid);
            if ($pdf === null) {
                continue;
            }

            $amount = isset($inv['amount']) ? (float) str_replace(',', '', $inv['amount']) : null;

            $results->push($this->makeInvoice(
                invoiceNumber: $uuid,
                issuedAt: $date,
                amount: $amount,
                currencyCode: 'USD',
                pdfBinary: $pdf,
                metadata: [
                    'seller' => 'DigitalOcean, LLC',
                    'source' => 'digitalocean_api',
                    'period' => $period,
                ],
            ));
        }

        return $results;
    }

    /**
     * @return list<array<string, mixed>>|null
     */
    private function fetchInvoiceList(string $token): ?array
    {
        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(30)
                ->get(self::BASE.'/customers/my/invoices');

            if ($response->successful()) {
                return $response->json('invoices') ?? [];
            }

            Log::warning('DigitalOcean invoice list failed', ['status' => $response->status()]);

            return null;
        } catch (\Throwable $e) {
            Log::warning('DigitalOcean API error', ['error' => $e->getMessage()]);

            return null;
        }
    }

    private function fetchInvoicePdf(string $token, string $uuid): ?string
    {
        try {
            $response = Http::withToken($token)
                ->accept('application/pdf')
                ->timeout(60)
                ->get(self::BASE."/customers/my/invoices/{$uuid}/pdf");

            if ($response->successful()) {
                $body = $response->body();

                return strlen($body) > 100 ? $body : null;
            }

            Log::warning('DigitalOcean PDF failed', ['uuid' => $uuid, 'status' => $response->status()]);

            return null;
        } catch (\Throwable $e) {
            Log::warning('DigitalOcean PDF error', ['uuid' => $uuid, 'error' => $e->getMessage()]);

            return null;
        }
    }
}
