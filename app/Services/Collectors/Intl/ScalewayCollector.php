<?php

namespace App\Services\Collectors\Intl;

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
 * Scaleway: Billing API v2beta1 (secret key as {@see api_token}).
 *
 * @see https://www.scaleway.com/en/developers/api/billing/
 */
class ScalewayCollector extends BaseCollector
{
    private const BASE = 'https://api.scaleway.com/billing/v2beta1';

    public function key(): string
    {
        return 'scaleway';
    }

    public function name(): string
    {
        return 'Scaleway (EU cloud)';
    }

    public function country(): Country
    {
        return Country::FR;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Cloud;
    }

    /**
     * @return list<string>
     */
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
        $token = (string) ($creds['api_token'] ?? '');
        $organizationId = trim((string) ($creds['organization_id'] ?? ''));

        if ($token === '') {
            throw UnimplementedCollectorException::missingCredentials('api_token');
        }

        $headers = ['X-Auth-Token' => $token];

        $all = $this->fetchAllInvoices($headers, $organizationId !== '' ? $organizationId : null);
        if ($all === null) {
            throw UnimplementedCollectorException::apiFailure('Scaleway billing API unreachable or invalid api_token');
        }

        $sinceImmutable = CarbonImmutable::instance($since)->startOfDay();
        $out = collect();

        foreach ($all as $inv) {
            if (! is_array($inv)) {
                continue;
            }

            $id = (string) ($inv['id'] ?? '');
            if ($id === '') {
                continue;
            }

            $issued = $this->invoiceIssuedAt($inv);
            if ($issued->isBefore($sinceImmutable)) {
                continue;
            }

            $pdf = $this->downloadInvoicePdf($headers, $id);
            if ($pdf === null) {
                continue;
            }

            $money = $this->pickMoney($inv);
            $amount = $this->moneyAmount($money);
            $currency = $this->moneyCurrency($money) ?? 'EUR';

            $number = $this->invoiceNumber($inv, $id);

            $out->push($this->makeInvoice(
                invoiceNumber: $number,
                issuedAt: $issued,
                amount: $amount,
                currencyCode: $currency,
                pdfBinary: $pdf,
                metadata: [
                    'seller' => (string) ($inv['seller_name'] ?? 'Scaleway SAS'),
                    'source' => 'scaleway_api',
                    'invoice_id' => $id,
                    'organization_id' => (string) ($inv['organization_id'] ?? ''),
                ],
            ));
        }

        return $out;
    }

    /**
     * @param  array<string, string>  $headers
     * @return list<array<string, mixed>>|null
     */
    private function fetchAllInvoices(array $headers, ?string $organizationId): ?array
    {
        $merged = [];
        $page = 1;

        while ($page <= 50) {
            $params = [
                'page' => $page,
                'page_size' => 100,
                'order_by' => 'issued_date_desc',
            ];
            if ($organizationId !== null && $organizationId !== '') {
                $params['organization_id'] = $organizationId;
            }

            try {
                $response = Http::retry(2, 600, null, false)
                    ->withHeaders($headers)
                    ->acceptJson()
                    ->timeout(45)
                    ->get(self::BASE.'/invoices', $params);
            } catch (\Throwable $e) {
                Log::warning('Scaleway invoice list error', ['error' => $e->getMessage()]);

                return null;
            }

            if (! $response->successful()) {
                Log::warning('Scaleway invoice list failed', [
                    'status' => $response->status(),
                    'body_excerpt' => mb_substr($response->body(), 0, 240),
                ]);

                return null;
            }

            /** @var list<array<string, mixed>> $batch */
            $batch = $response->json('invoices') ?? [];
            if ($batch === []) {
                break;
            }

            foreach ($batch as $row) {
                if (is_array($row)) {
                    $merged[] = $row;
                }
            }

            if (count($batch) < 100) {
                break;
            }
            $page++;
        }

        return $merged;
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function downloadInvoicePdf(array $headers, string $invoiceId): ?string
    {
        $url = self::BASE.'/invoices/'.rawurlencode($invoiceId).'/download?file_type=pdf';

        try {
            $response = Http::retry(2, 800, null, false)
                ->withHeaders($headers)
                ->accept('application/pdf')
                ->timeout(90)
                ->get($url);
        } catch (\Throwable $e) {
            Log::warning('Scaleway PDF error', ['id' => $invoiceId, 'error' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Scaleway PDF failed', ['id' => $invoiceId, 'status' => $response->status()]);

            return null;
        }

        $body = $response->body();

        return strlen($body) > 100 ? $body : null;
    }

    /**
     * @param  array<string, mixed>  $inv
     */
    private function invoiceIssuedAt(array $inv): CarbonImmutable
    {
        foreach (['issued_date', 'start_date', 'billing_period'] as $k) {
            $v = $inv[$k] ?? null;
            if (is_string($v) && $v !== '') {
                try {
                    return CarbonImmutable::parse($v);
                } catch (\Throwable) {
                }
            }
        }

        return CarbonImmutable::now();
    }

    /**
     * @param  array<string, mixed>  $inv
     */
    private function invoiceNumber(array $inv, string $id): string
    {
        if (isset($inv['number'])) {
            return (string) $inv['number'];
        }

        return $id;
    }

    /**
     * @param  array<string, mixed>  $inv
     * @return array<string, mixed>|null
     */
    private function pickMoney(array $inv): ?array
    {
        foreach (['total_taxed', 'total_untaxed'] as $k) {
            $m = $inv[$k] ?? null;
            if (is_array($m)) {
                return $m;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>|null  $money
     */
    private function moneyAmount(?array $money): ?float
    {
        if ($money === null) {
            return null;
        }

        $units = isset($money['units']) ? (float) $money['units'] : 0.0;
        $nanos = isset($money['nanos']) ? (float) $money['nanos'] / 1_000_000_000 : 0.0;
        $sum = $units + $nanos;

        return $sum > 0 ? $sum : null;
    }

    /**
     * @param  array<string, mixed>|null  $money
     */
    private function moneyCurrency(?array $money): ?string
    {
        if ($money === null) {
            return null;
        }
        $c = $money['currency_code'] ?? '';

        return is_string($c) && $c !== '' ? $c : null;
    }
}
