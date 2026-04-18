<?php

namespace App\Services\Collectors\Concerns;

use App\Data\CollectedInvoice;
use App\Models\Portal;
use App\Services\Collectors\UnimplementedCollectorException;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Generic login → optional second URL → scrape PDF links → download (Playwright).
 * Implement {@see playwrightPdfBillingPortalKey()} plus the billing* abstract hooks.
 */
trait CollectsPlaywrightPdfBillingPortal
{
    abstract protected function playwrightPdfBillingPortalKey(): string;

    abstract protected function billingPortalLoginUrl(): string;

    /**
     * Navigate here after login (e.g. billing sub-page). Null = stay on post-login page.
     */
    protected function billingPortalPostLoginUrl(): ?string
    {
        return null;
    }

    /**
     * Optional URL after login when {@see billingPortalPostLoginUrl()} is empty (e.g. account id from portal credentials).
     */
    protected function billingPortalPostLoginUrlFromPortal(Portal $portal): ?string
    {
        return null;
    }

    abstract protected function billingPortalSeller(): string;

    abstract protected function billingPortalCurrency(): string;

    /**
     * Stored in invoice metadata (e.g. "ionos_browser").
     */
    abstract protected function billingMetadataSource(): string;

    protected function billingPortalPdfSelector(): string
    {
        return 'a[href$=".pdf"], a[href*="invoice"], a[href*="Invoice"], a[href*="rechnung"], a[href*="billing"], a[href*="statement"], a[href*="facture"], a[href*="receipt"], a[href*="download"]';
    }

    /**
     * Login identifier field (e-mail, username, or customer number).
     */
    protected function billingPortalLoginUserSelectors(): string
    {
        return 'input[name="email"], input[name="username"], input[name="userId"], input[type="email"], input[type="tel"], #email, #username';
    }

    protected function billingPortalLoginPasswordSelectors(): string
    {
        return 'input[name="password"], input[type="password"], #password';
    }

    protected function billingPortalLoginSubmitSelectors(): string
    {
        return 'button[type="submit"], input[type="submit"], [data-testid="login-button"]';
    }

    protected function billingInvoiceNumberPrefix(): string
    {
        return strtoupper(str_replace('_', '-', $this->playwrightPdfBillingPortalKey()));
    }

    /**
     * @return Collection<int, CollectedInvoice>
     */
    public function collect(Portal $portal, Carbon $since): Collection
    {
        if (! $this->playwrightEnabled()) {
            throw UnimplementedCollectorException::playwrightDisabled();
        }

        $creds = $this->credentials($portal);
        $email = $creds['email'] ?? '';
        $password = $creds['password'] ?? '';

        if ($email === '' || $password === '') {
            throw UnimplementedCollectorException::missingCredentials('email and password');
        }

        $collectorKey = $this->playwrightPdfBillingPortalKey();

        try {
            $session = $this->browserSession(60);

            $userSel = $this->billingPortalLoginUserSelectors();
            $passSel = $this->billingPortalLoginPasswordSelectors();
            $submitSel = $this->billingPortalLoginSubmitSelectors();

            $session->goto($this->billingPortalLoginUrl())
                ->wait($userSel, 8000)
                ->fill($userSel, $email)
                ->fill($passSel, $password)
                ->click($submitSel, waitNavigation: true)
                ->wait(null, 3000);

            $post = $this->billingPortalPostLoginUrl();
            if ($post === null || $post === '') {
                $post = $this->billingPortalPostLoginUrlFromPortal($portal);
            }
            if ($post !== null && $post !== '') {
                $session->goto($post)->wait(null, 5000);
            }

            $session->pdfLinks($this->billingPortalPdfSelector());

            $results = $session->run();
            $pdfStep = collect($results)->last(fn ($r) => ($r['ok'] ?? false) && isset($r['links']));

            if (! $pdfStep || empty($pdfStep['links'])) {
                Log::info('Collector: no PDF links found', [
                    'collector' => $collectorKey,
                    'portal_id' => $portal->id,
                ]);

                return collect();
            }

            return $this->billingPortalDownloadLinks(
                $pdfStep['links'],
                $since,
                $session,
                $this->billingPortalSeller(),
                $this->billingPortalCurrency(),
                $this->billingMetadataSource(),
                $this->billingInvoiceNumberPrefix(),
                $collectorKey,
            );
        } catch (UnimplementedCollectorException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Collector: Playwright run failed', [
                'collector' => $collectorKey,
                'portal_id' => $portal->id,
                'error' => $e->getMessage(),
            ]);

            throw UnimplementedCollectorException::apiFailure($e->getMessage());
        }
    }

    /**
     * @param  list<array{href: string, text: string}>  $links
     * @return Collection<int, CollectedInvoice>
     */
    private function billingPortalDownloadLinks(
        array $links,
        Carbon $since,
        $session,
        string $seller,
        string $currency,
        string $source,
        string $prefix,
        string $collectorKey,
    ): Collection {
        $invoices = collect();

        foreach ($links as $link) {
            $href = $link['href'] ?? '';
            if ($href === '') {
                continue;
            }

            $text = $link['text'] ?? '';
            $issued = $this->billingParseDate($text);
            if ($issued !== null && $issued->isBefore($since)) {
                continue;
            }

            $session->reset()->download($href);

            try {
                $dlResults = $session->run();
                $dlStep = $dlResults[0] ?? null;

                if (! ($dlStep['ok'] ?? false) || empty($dlStep['base64'])) {
                    continue;
                }

                $pdf = base64_decode($dlStep['base64'], true);
                if ($pdf === false || strlen($pdf) < 100) {
                    continue;
                }

                $number = $this->billingParseInvoiceNumber($text, $href, $prefix);

                $invoices->push($this->makeInvoice(
                    invoiceNumber: $number,
                    issuedAt: $issued ?? CarbonImmutable::now(),
                    amount: null,
                    currencyCode: $currency,
                    pdfBinary: $pdf,
                    metadata: [
                        'seller' => $seller,
                        'source' => $source,
                        'original_url' => $href,
                        'link_text' => $text,
                    ],
                ));
            } catch (\Throwable $e) {
                Log::warning('Collector: PDF download failed', [
                    'collector' => $collectorKey,
                    'href' => $href,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $invoices;
    }

    private function billingParseDate(string $text): ?CarbonImmutable
    {
        if (preg_match('/(\d{2})[.\/-](\d{2})[.\/-](\d{4})/', $text, $m)) {
            return CarbonImmutable::createFromFormat('d.m.Y', "{$m[1]}.{$m[2]}.{$m[3]}");
        }

        if (preg_match('/(\d{4})[.\/-](\d{2})[.\/-](\d{2})/', $text, $m)) {
            return CarbonImmutable::parse("{$m[1]}-{$m[2]}-{$m[3]}");
        }

        return null;
    }

    private function billingParseInvoiceNumber(string $text, string $href, string $prefix): string
    {
        if (preg_match('/\b(\d{6,}(?:[-\/]\d+)?)\b/', $text, $m)) {
            return $m[1];
        }

        if (preg_match('/(\d{6,})/', basename(parse_url($href, PHP_URL_PATH) ?? ''), $m)) {
            return $m[1];
        }

        return $prefix.'-'.substr(md5($href), 0, 10);
    }
}
