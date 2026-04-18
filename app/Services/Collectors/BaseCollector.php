<?php

namespace App\Services\Collectors;

use App\Data\CollectedInvoice;
use App\Enums\InvoiceDirection;
use App\Models\Portal;
use App\Services\Browser\BrowserSession;
use App\Services\Browser\PlaywrightRunner;
use App\Services\Collectors\Concerns\CollectsPlaywrightPdfBillingPortal;
use App\Services\Collectors\Payment\Acquirers\AbstractCardAcquirerCollector;
use App\Services\Collectors\Shipping\Concerns\CollectsPlaywrightBillingPortal;
use App\Services\Collectors\Telecom\Concerns\CollectsTelecomCustomerPortal;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

abstract class BaseCollector implements Contracts\CollectorContract
{
    /**
     * UI hint for portal configuration: how collection is implemented.
     *
     * @return 'registry'|'browser'|'stub'|'api'
     */
    public function integrationTier(): string
    {
        if ($this instanceof AbstractCardAcquirerCollector) {
            return 'registry';
        }

        $traits = class_uses_recursive(static::class);
        if (isset($traits[CollectsPlaywrightBillingPortal::class])
            || isset($traits[CollectsPlaywrightPdfBillingPortal::class])
            || isset($traits[CollectsTelecomCustomerPortal::class])) {
            return 'browser';
        }

        $declaring = (new \ReflectionMethod($this, 'collect'))->getDeclaringClass()->getName();
        if ($declaring === self::class) {
            return 'stub';
        }

        return 'api';
    }

    public function defaultInvoiceDirection(): InvoiceDirection
    {
        return InvoiceDirection::Eingang;
    }

    /**
     * Override in every concrete collector. The default is not a silent stub: it fails explicitly.
     *
     * @return Collection<int, CollectedInvoice>
     *
     * @throws UnimplementedCollectorException
     */
    public function collect(Portal $portal, Carbon $since): Collection
    {
        throw UnimplementedCollectorException::forCollector($this->key(), $this->name());
    }

    /**
     * @return array<string, mixed>
     */
    protected function credentials(Portal $portal): array
    {
        $v = $portal->credentials_encrypted;

        return is_array($v) ? $v : [];
    }

    protected function playwrightEnabled(): bool
    {
        return (bool) config('services.playwright.enabled');
    }

    /**
     * Start a multi-step browser session (login → navigate → scrape → download).
     */
    protected function browserSession(int $timeout = 30): BrowserSession
    {
        return (new BrowserSession)->setTimeout($timeout);
    }

    /**
     * Download a PDF from a URL via plain HTTP (no browser required).
     */
    protected function downloadPdf(string $url, array $headers = []): ?string
    {
        try {
            $response = Http::retry(3, 800, null, false)
                ->withHeaders($headers)
                ->timeout(90)
                ->get($url);

            if ($response->successful()) {
                $body = $response->body();

                return strlen($body) > 0 ? $body : null;
            }

            Log::warning('PDF download failed', [
                'url' => $url,
                'status' => $response->status(),
                'body_excerpt' => mb_substr($response->body(), 0, 200),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::warning('PDF download error', ['url' => $url, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Like {@see downloadPdf}, but fails the collector run if the PDF is missing (no silent skip).
     *
     * @throws UnimplementedCollectorException
     */
    protected function downloadPdfOrFail(string $url, array $headers = [], string $message = 'PDF download failed'): string
    {
        $pdf = $this->downloadPdf($url, $headers);
        if ($pdf === null) {
            throw UnimplementedCollectorException::apiFailure($message);
        }

        return $pdf;
    }

    /**
     * Build a CollectedInvoice from extracted data + PDF bytes.
     */
    protected function makeInvoice(
        string $invoiceNumber,
        CarbonImmutable $issuedAt,
        ?float $amount,
        string $currencyCode,
        string $pdfBinary,
        array $metadata = [],
    ): CollectedInvoice {
        return new CollectedInvoice(
            externalReference: $this->key().':'.$invoiceNumber,
            invoiceNumber: $invoiceNumber,
            issuedAt: $issuedAt,
            amount: $amount,
            currencyCode: $currencyCode,
            pdfBinary: $pdfBinary,
            metadata: $metadata,
        );
    }

    /**
     * Make an API request with JSON response.
     *
     * @return array<string, mixed>|null
     */
    protected function apiGet(string $url, array $headers = []): ?array
    {
        try {
            $response = Http::retry(3, 500, null, false)
                ->withHeaders($headers)
                ->timeout(45)
                ->acceptJson()
                ->get($url);

            if ($response->successful()) {
                return $response->json();
            }

            Log::warning('API request failed', [
                'url' => $url,
                'status' => $response->status(),
                'body_excerpt' => mb_substr($response->body(), 0, 200),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::warning('API request error', ['url' => $url, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Optional headless fetch for JS-heavy portals when PLAYWRIGHT_ENABLED=true and Node/Playwright are installed.
     *
     * @return array<string, mixed>|null
     */
    protected function fetchRenderedPage(string $url): ?array
    {
        if (! $this->playwrightEnabled()) {
            return null;
        }

        try {
            return app(PlaywrightRunner::class)->run($url);
        } catch (\Throwable $e) {
            Log::warning('Playwright fetch failed', ['url' => $url, 'error' => $e->getMessage()]);

            return null;
        }
    }
}
