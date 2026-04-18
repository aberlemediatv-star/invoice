<?php

namespace App\Services\Collectors\Shipping;

use App\Data\CollectedInvoice;
use App\Enums\Country;
use App\Models\Portal;
use App\Services\Collectors\UnimplementedCollectorException;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * DHL Paket (Germany): scrapes the DHL Geschäftskundenportal via Playwright.
 * Login → Rechnungen → filter by date → download PDFs.
 *
 * Credentials: email + password (DHL business portal).
 */
class DhlDeCollector extends AbstractCarrierCollector
{
    private const PORTAL_URL = 'https://www.dhl.de/de/geschaeftskunden/paket/rechnungen.html';

    private const LOGIN_URL = 'https://www.dhl.de/int-webapp/login';

    protected function carrierKey(): string
    {
        return 'dhl_de';
    }

    protected function carrierLabel(): string
    {
        return 'DHL Paket (Germany)';
    }

    protected function carrierCountry(): Country
    {
        return Country::DE;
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

        try {
            $session = $this->browserSession(60);

            $session->goto(self::LOGIN_URL)
                ->wait('input[name="email"], input[name="username"], #login-email', 5000)
                ->fill('input[name="email"], input[name="username"], #login-email', $email)
                ->fill('input[name="password"], #login-password', $password)
                ->click('button[type="submit"], #login-submit', waitNavigation: true)
                ->wait(null, 3000)
                ->goto(self::PORTAL_URL)
                ->wait(null, 3000)
                ->pdfLinks('a[href*="invoice"], a[href*="rechnung"], a[href$=".pdf"]');

            $results = $session->run();
            $pdfStep = collect($results)->last(fn ($r) => ($r['ok'] ?? false) && isset($r['links']));

            if (! $pdfStep || empty($pdfStep['links'])) {
                Log::info('DHL DE: no invoice links found', ['portal_id' => $portal->id]);

                return collect();
            }

            return $this->downloadAndBuild($portal, $pdfStep['links'], $since, $session);
        } catch (UnimplementedCollectorException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('DHL DE collection failed', ['portal_id' => $portal->id, 'error' => $e->getMessage()]);

            throw UnimplementedCollectorException::apiFailure($e->getMessage());
        }
    }

    /**
     * @param  list<array{href: string, text: string}>  $links
     * @return Collection<int, CollectedInvoice>
     */
    private function downloadAndBuild(Portal $portal, array $links, Carbon $since, $session): Collection
    {
        $invoices = collect();

        foreach ($links as $link) {
            $href = $link['href'] ?? '';
            $text = $link['text'] ?? '';

            if ($href === '' || ! str_contains(strtolower($href), 'pdf')) {
                continue;
            }

            $number = $this->extractInvoiceNumber($text, $href);
            $date = $this->extractDate($text);

            if ($date !== null && $date->isBefore($since)) {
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

                $invoices->push($this->makeInvoice(
                    invoiceNumber: $number ?: 'DHL-'.substr(md5($href), 0, 8),
                    issuedAt: $date ?? CarbonImmutable::now(),
                    amount: null,
                    currencyCode: 'EUR',
                    pdfBinary: $pdf,
                    metadata: [
                        'seller' => 'DHL Paket GmbH',
                        'source' => 'dhl_browser',
                        'original_url' => $href,
                        'link_text' => $text,
                    ],
                ));
            } catch (\Throwable $e) {
                Log::warning('DHL DE: download failed', ['href' => $href, 'error' => $e->getMessage()]);
            }
        }

        return $invoices;
    }

    private function extractInvoiceNumber(string $text, string $href): string
    {
        if (preg_match('/\b(\d{6,}(?:[-\/]\d+)?)\b/', $text, $m)) {
            return $m[1];
        }

        if (preg_match('/(\d{6,})/', basename($href), $m)) {
            return $m[1];
        }

        return '';
    }

    private function extractDate(string $text): ?CarbonImmutable
    {
        if (preg_match('/(\d{2})[.\/-](\d{2})[.\/-](\d{4})/', $text, $m)) {
            return CarbonImmutable::createFromFormat('d.m.Y', "{$m[1]}.{$m[2]}.{$m[3]}");
        }

        if (preg_match('/(\d{4})[.\/-](\d{2})[.\/-](\d{2})/', $text, $m)) {
            return CarbonImmutable::parse("{$m[1]}-{$m[2]}-{$m[3]}");
        }

        return null;
    }
}
