<?php

namespace App\Services\Collectors\Telecom\Concerns;

use App\Data\CollectedInvoice;
use App\Models\Portal;
use App\Services\Collectors\UnimplementedCollectorException;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Generic telecom self-care: Playwright login → billing / PDF links.
 *
 * Login value is read from the first non-password key in {@see requiredCredentialKeys()}.
 */
trait CollectsTelecomCustomerPortal
{
    abstract protected function telecomPortalLogContext(): string;

    abstract protected function billingPortalLoginUrl(): string;

    protected function billingPortalPostLoginUrl(): ?string
    {
        return null;
    }

    abstract protected function billingPortalSeller(): string;

    abstract protected function billingPortalCurrency(): string;

    abstract protected function billingMetadataSource(): string;

    protected function billingPortalPdfSelector(): string
    {
        return 'a[href$=".pdf"], a[href*=".pdf"], a[href*="invoice"], a[href*="Invoice"], a[href*="billing"], a[href*="statement"], a[href*="receipt"], a[href*="download"], a[href*="tax"]';
    }

    protected function billingInvoiceNumberPrefix(): string
    {
        return strtoupper(str_replace('_', '-', $this->key()));
    }

    /**
     * @return array{0: string, 1: string} [login, password]
     */
    protected function telecomLoginAndPassword(Portal $portal): array
    {
        $creds = $this->credentials($portal);
        $password = $creds['password'] ?? '';
        $login = '';
        foreach ($this->requiredCredentialKeys() as $key) {
            if ($key !== 'password') {
                $login = (string) ($creds[$key] ?? '');

                break;
            }
        }

        return [$login, $password];
    }

    /**
     * @return Collection<int, CollectedInvoice>
     */
    public function collect(Portal $portal, Carbon $since): Collection
    {
        if (! $this->playwrightEnabled()) {
            throw UnimplementedCollectorException::playwrightDisabled();
        }

        [$login, $password] = $this->telecomLoginAndPassword($portal);

        if ($login === '' || $password === '') {
            throw UnimplementedCollectorException::missingCredentials(
                implode(' and ', $this->requiredCredentialKeys())
            );
        }

        $ctx = $this->telecomPortalLogContext();

        try {
            $session = $this->browserSession(60);

            $session->goto($this->billingPortalLoginUrl())
                ->wait('input[name="loginKey"], input[name="email"], input[name="username"], input[type="email"], input[type="tel"], input[name="phone"], input[type="text"], #email, #username', 18000)
                ->fill('input[name="loginKey"], input[name="email"], input[name="username"], input[type="email"], input[type="tel"], input[name="phone"], input[type="text"]:first-of-type, #email, #username', $login)
                ->fill('input[name="password"], input[type="password"], #password', $password)
                ->click('button[type="submit"], input[type="submit"], [data-testid="login-button"], .btn-login, .login-button', waitNavigation: true)
                ->wait(null, 4000);

            $post = $this->billingPortalPostLoginUrl();
            if ($post !== null && $post !== '') {
                $session->goto($post)->wait(null, 5000);
            }

            $session->pdfLinks($this->billingPortalPdfSelector());

            $results = $session->run();
            $pdfStep = collect($results)->last(fn ($r) => ($r['ok'] ?? false) && isset($r['links']));

            if (! $pdfStep || empty($pdfStep['links'])) {
                Log::info("{$ctx} collector: no PDF links found", [
                    'collector' => $this->key(),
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
            );
        } catch (UnimplementedCollectorException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error("{$ctx} collector: Playwright run failed", [
                'collector' => $this->key(),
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
    ): Collection {
        $invoices = collect();
        $ctx = $this->telecomPortalLogContext();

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
                Log::warning("{$ctx} collector: PDF download failed", [
                    'collector' => $this->key(),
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
