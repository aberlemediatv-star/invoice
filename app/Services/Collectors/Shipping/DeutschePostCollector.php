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
 * Deutsche Post / DHL Post: scrapes the Geschäftskundenportal.
 * Credentials: email + password for the Postportal.
 */
class DeutschePostCollector extends AbstractCarrierCollector
{
    private const LOGIN_URL = 'https://www.deutschepost.de/de/g/geschaeftskunden-portal/login.html';

    protected function carrierKey(): string
    {
        return 'deutsche_post';
    }

    protected function carrierLabel(): string
    {
        return 'Deutsche Post / DHL Post';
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
                ->wait('input[name="email"], input[name="username"], input[type="email"]', 5000)
                ->fill('input[name="email"], input[name="username"], input[type="email"]', $email)
                ->fill('input[name="password"], input[type="password"]', $password)
                ->click('button[type="submit"]', waitNavigation: true)
                ->wait(null, 3000)
                ->pdfLinks('a[href*="invoice"], a[href*="rechnung"], a[href$=".pdf"]');

            $results = $session->run();
            $pdfStep = collect($results)->last(fn ($r) => ($r['ok'] ?? false) && isset($r['links']));

            if (! $pdfStep || empty($pdfStep['links'])) {
                Log::info('Deutsche Post: no invoice links found', ['portal_id' => $portal->id]);

                return collect();
            }

            return $this->downloadLinks($pdfStep['links'], $since, $session);
        } catch (UnimplementedCollectorException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Deutsche Post collection failed', ['portal_id' => $portal->id, 'error' => $e->getMessage()]);

            throw UnimplementedCollectorException::apiFailure($e->getMessage());
        }
    }

    /**
     * @param  list<array{href: string, text: string}>  $links
     * @return Collection<int, CollectedInvoice>
     */
    private function downloadLinks(array $links, Carbon $since, $session): Collection
    {
        $invoices = collect();

        foreach ($links as $link) {
            $href = $link['href'] ?? '';
            $text = $link['text'] ?? '';

            if ($href === '') {
                continue;
            }

            $date = $this->parseDate($text);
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

                $number = $this->parseNumber($text, $href);

                $invoices->push($this->makeInvoice(
                    invoiceNumber: $number ?: 'DPOST-'.substr(md5($href), 0, 8),
                    issuedAt: $date ?? CarbonImmutable::now(),
                    amount: null,
                    currencyCode: 'EUR',
                    pdfBinary: $pdf,
                    metadata: [
                        'seller' => 'Deutsche Post AG',
                        'source' => 'deutsche_post_browser',
                        'original_url' => $href,
                    ],
                ));
            } catch (\Throwable $e) {
                Log::warning('Deutsche Post download failed', ['href' => $href, 'error' => $e->getMessage()]);
            }
        }

        return $invoices;
    }

    private function parseDate(string $text): ?CarbonImmutable
    {
        if (preg_match('/(\d{2})[.\/-](\d{2})[.\/-](\d{4})/', $text, $m)) {
            return CarbonImmutable::createFromFormat('d.m.Y', "{$m[1]}.{$m[2]}.{$m[3]}");
        }

        return null;
    }

    private function parseNumber(string $text, string $href): string
    {
        if (preg_match('/\b(\d{7,}(?:[-\/]\d+)?)\b/', $text, $m)) {
            return $m[1];
        }
        if (preg_match('/(\d{7,})/', basename($href), $m)) {
            return $m[1];
        }

        return '';
    }
}
