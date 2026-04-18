<?php

namespace App\Services\Collectors\DE;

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
 * Hetzner Robot API: https://robot.hetzner.com/doc/webservice/en.html
 * Credentials: api_token (Robot webservice user + password, stored as "login:password").
 * Alternative: Hetzner Cloud API uses Bearer token at api.hetzner.cloud.
 */
class HetznerCollector extends BaseCollector
{
    public function key(): string
    {
        return 'hetzner';
    }

    public function name(): string
    {
        return 'Hetzner';
    }

    public function country(): Country
    {
        return Country::DE;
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
            throw UnimplementedCollectorException::apiFailure('Hetzner Robot API unreachable or invalid token');
        }

        $results = collect();

        foreach ($invoices as $inv) {
            $date = CarbonImmutable::parse($inv['date'] ?? now()->toDateString());
            if ($date->isBefore($since)) {
                continue;
            }

            $number = $inv['invoice_number'] ?? ($inv['number'] ?? '');
            if ($number === '') {
                continue;
            }

            $pdf = $this->fetchInvoicePdf($token, $number);
            if ($pdf === null) {
                continue;
            }

            $results->push($this->makeInvoice(
                invoiceNumber: $number,
                issuedAt: $date,
                amount: isset($inv['total_gross']) ? (float) $inv['total_gross'] : null,
                currencyCode: 'EUR',
                pdfBinary: $pdf,
                metadata: [
                    'seller' => 'Hetzner Online GmbH',
                    'source' => 'hetzner_api',
                    'period' => $inv['period'] ?? null,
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
                ->get('https://robot-ws.your-server.de/invoice');

            if (! $response->successful()) {
                Log::warning('Hetzner invoice list failed', ['status' => $response->status()]);

                return null;
            }

            return $response->json() ?? [];
        } catch (\Throwable $e) {
            Log::warning('Hetzner API error', ['error' => $e->getMessage()]);

            return null;
        }
    }

    private function fetchInvoicePdf(string $token, string $invoiceNumber): ?string
    {
        try {
            $response = Http::withToken($token)
                ->accept('application/pdf')
                ->timeout(60)
                ->get("https://robot-ws.your-server.de/invoice/{$invoiceNumber}");

            if (! $response->successful()) {
                Log::warning('Hetzner PDF download failed', ['invoice' => $invoiceNumber, 'status' => $response->status()]);

                return null;
            }

            $body = $response->body();

            return strlen($body) > 100 ? $body : null;
        } catch (\Throwable $e) {
            Log::warning('Hetzner PDF error', ['invoice' => $invoiceNumber, 'error' => $e->getMessage()]);

            return null;
        }
    }
}
