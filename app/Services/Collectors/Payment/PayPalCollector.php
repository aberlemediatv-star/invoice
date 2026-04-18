<?php

namespace App\Services\Collectors\Payment;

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
 * PayPal merchant invoicing (invoices you create in PayPal) — REST v2.
 *
 * Credentials: client_id, client_secret (live app on api-m.paypal.com).
 */
class PayPalCollector extends BaseCollector
{
    private const TOKEN_URL = 'https://api-m.paypal.com/v1/oauth2/token';

    private const INVOICES_BASE = 'https://api-m.paypal.com/v2/invoicing';

    public function key(): string
    {
        return 'paypal';
    }

    public function name(): string
    {
        return 'PayPal (Invoices)';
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
        return ['client_id', 'client_secret'];
    }

    /**
     * @return Collection<int, CollectedInvoice>
     */
    public function collect(Portal $portal, Carbon $since): Collection
    {
        $creds = $this->credentials($portal);
        $clientId = $creds['client_id'] ?? '';
        $secret = $creds['client_secret'] ?? '';

        if ($clientId === '' || $secret === '') {
            throw UnimplementedCollectorException::missingCredentials('client_id and client_secret');
        }

        $token = $this->fetchAccessToken($clientId, $secret);
        if ($token === null) {
            throw UnimplementedCollectorException::apiFailure('PayPal OAuth token request failed');
        }

        $results = collect();
        $page = 1;
        $pageSize = 50;
        $sinceTs = $since->getTimestamp();
        $maxPages = 50;

        while ($page <= $maxPages) {
            $listUrl = self::INVOICES_BASE.'/invoices?page='.$page.'&page_size='.$pageSize.'&total_required=false';
            $list = $this->apiGetJson($token, $listUrl);
            if ($list === null) {
                throw UnimplementedCollectorException::apiFailure('PayPal invoicing list failed');
            }

            $items = $list['items'] ?? [];
            if ($items === []) {
                break;
            }

            foreach ($items as $row) {
                $invoiceId = $row['invoice_id'] ?? '';
                if ($invoiceId === '') {
                    continue;
                }

                $detailUrl = self::INVOICES_BASE.'/invoices/'.$invoiceId;
                $detail = $this->apiGetJson($token, $detailUrl);
                if ($detail === null) {
                    continue;
                }

                $detailBlock = $detail['detail'] ?? $detail;
                $metadata = $detailBlock['metadata'] ?? [];
                $invoiceNumber = $metadata['invoice_number'] ?? $invoiceId;
                $invDate = $detailBlock['invoice_date'] ?? null;
                $issued = $invDate ? CarbonImmutable::parse($invDate) : CarbonImmutable::now();
                if ($issued->getTimestamp() < $sinceTs) {
                    continue;
                }

                $pdfUrl = null;
                foreach ($detail['links'] ?? [] as $link) {
                    if (($link['rel'] ?? '') === 'download' && ($link['href'] ?? '') !== '') {
                        $pdfUrl = $link['href'];

                        break;
                    }
                }

                if (! $pdfUrl) {
                    continue;
                }

                $pdf = $this->downloadPdfOrFail(
                    $pdfUrl,
                    ['Authorization' => 'Bearer '.$token],
                    'PayPal: PDF download failed for invoice '.$invoiceId
                );

                $total = $detailBlock['amount'] ?? null;
                $amount = null;
                $currency = 'USD';
                if (is_array($total)) {
                    $amount = isset($total['value']) ? (float) $total['value'] : null;
                    $currency = strtoupper($total['currency_code'] ?? 'USD');
                }

                $results->push($this->makeInvoice(
                    invoiceNumber: (string) $invoiceNumber,
                    issuedAt: $issued,
                    amount: $amount,
                    currencyCode: $currency,
                    pdfBinary: $pdf,
                    metadata: [
                        'seller' => 'PayPal',
                        'source' => 'paypal_api',
                        'paypal_invoice_id' => $invoiceId,
                    ],
                ));
            }

            $totalPages = (int) ($list['total_pages'] ?? 1);
            if ($page >= $totalPages) {
                break;
            }
            $page++;
        }

        return $results;
    }

    private function fetchAccessToken(string $clientId, string $secret): ?string
    {
        try {
            $response = Http::asForm()
                ->withBasicAuth($clientId, $secret)
                ->timeout(30)
                ->post(self::TOKEN_URL, [
                    'grant_type' => 'client_credentials',
                ]);

            if (! $response->successful()) {
                return null;
            }

            return $response->json('access_token');
        } catch (\Throwable $e) {
            Log::warning('PayPal OAuth error', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function apiGetJson(string $accessToken, string $url): ?array
    {
        try {
            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->timeout(45)
                ->get($url);

            if (! $response->successful()) {
                Log::warning('PayPal API failed', ['url' => $url, 'status' => $response->status()]);

                return null;
            }

            return $response->json();
        } catch (\Throwable $e) {
            Log::warning('PayPal API error', ['error' => $e->getMessage()]);

            return null;
        }
    }
}
