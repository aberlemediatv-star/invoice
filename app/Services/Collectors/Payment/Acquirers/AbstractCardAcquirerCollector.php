<?php

namespace App\Services\Collectors\Payment\Acquirers;

use App\Data\CollectedInvoice;
use App\Enums\PortalCategory;
use App\Models\Portal;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\UnimplementedCollectorException;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Card acquirer registry entry — not a live API integration.
 *
 * {@see collect()} does not download statements: after credential checks it throws
 * {@see UnimplementedCollectorException::apiFailure} so collector runs never “succeed” with zero PDFs silently.
 * Use Stripe/Mollie/PayPal collectors for real API imports, or export from the acquirer portal / IMAP / manual upload.
 */
abstract class AbstractCardAcquirerCollector extends BaseCollector
{
    public function category(): PortalCategory
    {
        return PortalCategory::Payment;
    }

    public function requiredCredentialKeys(): array
    {
        return ['merchant_id', 'api_key'];
    }

    /**
     * @return Collection<int, CollectedInvoice>
     */
    public function collect(Portal $portal, Carbon $since): Collection
    {
        $c = $this->credentials($portal);
        if (($c['merchant_id'] ?? '') === '' || ($c['api_key'] ?? '') === '') {
            throw UnimplementedCollectorException::missingCredentials('merchant_id and api_key');
        }

        throw UnimplementedCollectorException::apiFailure(
            $this->name().': '.
            'Card acquirer statements are not fetched automatically here. '.
            'Download from the merchant portal or use the IMAP/manual import options.'
        );
    }
}
