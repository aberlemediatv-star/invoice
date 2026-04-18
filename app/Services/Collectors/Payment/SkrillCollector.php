<?php

namespace App\Services\Collectors\Payment;

use App\Data\CollectedInvoice;
use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Models\Portal;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\UnimplementedCollectorException;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Skrill — no stable public REST flow for listing invoice PDFs like Stripe/Mollie.
 * Use portal direction for bookkeeping; integrate via IMAP or manual upload until Skrill exposes a compatible API.
 */
class SkrillCollector extends BaseCollector
{
    public function key(): string
    {
        return 'skrill';
    }

    public function name(): string
    {
        return 'Skrill';
    }

    public function country(): Country
    {
        return Country::UK;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Payment;
    }

    public function requiredCredentialKeys(): array
    {
        return ['merchant_id', 'secret'];
    }

    /**
     * @return Collection<int, CollectedInvoice>
     */
    public function collect(Portal $portal, Carbon $since): Collection
    {
        $c = $this->credentials($portal);
        if (($c['merchant_id'] ?? '') === '' || ($c['secret'] ?? '') === '') {
            throw UnimplementedCollectorException::missingCredentials('merchant_id and secret');
        }

        throw UnimplementedCollectorException::apiFailure(
            'Skrill does not offer a single REST endpoint for automated invoice PDF downloads in this app. Use Eingang/Ausgang on the portal for classification, and import via IMAP or file upload.'
        );
    }
}
