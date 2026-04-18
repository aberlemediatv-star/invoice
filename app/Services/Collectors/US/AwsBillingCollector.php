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
use Illuminate\Support\Facades\Log;

/**
 * AWS Billing: browser-based scraping of the AWS billing console.
 * Credentials: email + password (root or IAM user with billing access).
 * For API-based access, use AWS Cost Explorer API with access_key / secret_key.
 */
class AwsBillingCollector extends BaseCollector
{
    private const CONSOLE_LOGIN = 'https://console.aws.amazon.com/billing/home';

    public function key(): string
    {
        return 'aws_billing';
    }

    public function name(): string
    {
        return 'AWS (Billing & Cost Management)';
    }

    public function country(): Country
    {
        return Country::US;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Cloud;
    }

    public function requiredCredentialKeys(): array
    {
        return ['email', 'password'];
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
            $session = $this->browserSession(90);

            $session->goto(self::CONSOLE_LOGIN)
                ->wait('input[name="email"], #resolving_input', 10000)
                ->fill('input[name="email"], #resolving_input', $email)
                ->click('#next_button, button[type="submit"]', waitNavigation: true)
                ->wait('input[name="password"], #password', 10000)
                ->fill('input[name="password"], #password', $password)
                ->click('#signin_button, button[type="submit"]', waitNavigation: true)
                ->wait(null, 5000)
                ->goto('https://us-east-1.console.aws.amazon.com/billing/home#/bills')
                ->wait(null, 5000)
                ->pdfLinks('a[href*="invoice"], a[href$=".pdf"], a[data-testid*="invoice"]');

            $results = $session->run();
            $pdfStep = collect($results)->last(fn ($r) => ($r['ok'] ?? false) && isset($r['links']));

            if (! $pdfStep || empty($pdfStep['links'])) {
                Log::info('AWS Billing: no invoice links found', ['portal_id' => $portal->id]);

                return collect();
            }

            return $this->downloadInvoices($pdfStep['links'], $since, $session);
        } catch (UnimplementedCollectorException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('AWS Billing collection failed', ['portal_id' => $portal->id, 'error' => $e->getMessage()]);

            throw UnimplementedCollectorException::apiFailure($e->getMessage());
        }
    }

    /**
     * @param  list<array{href: string, text: string}>  $links
     * @return Collection<int, CollectedInvoice>
     */
    private function downloadInvoices(array $links, Carbon $since, $session): Collection
    {
        $invoices = collect();

        foreach ($links as $link) {
            $href = $link['href'] ?? '';
            if ($href === '') {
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

                $number = 'AWS-'.substr(md5($href), 0, 8);
                if (preg_match('/\b(\d{8,})\b/', $link['text'] ?? '', $m)) {
                    $number = $m[1];
                }

                $invoices->push($this->makeInvoice(
                    invoiceNumber: $number,
                    issuedAt: CarbonImmutable::now(),
                    amount: null,
                    currencyCode: 'USD',
                    pdfBinary: $pdf,
                    metadata: [
                        'seller' => 'Amazon Web Services, Inc.',
                        'source' => 'aws_browser',
                        'original_url' => $href,
                    ],
                ));
            } catch (\Throwable $e) {
                Log::warning('AWS PDF download failed', ['href' => $href, 'error' => $e->getMessage()]);
            }
        }

        return $invoices;
    }
}
