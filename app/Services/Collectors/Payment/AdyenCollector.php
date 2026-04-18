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
 * Adyen — settlement and reporting APIs are account-specific; no generic PDF list here.
 */
class AdyenCollector extends BaseCollector
{
    public function key(): string
    {
        return 'adyen';
    }

    public function name(): string
    {
        return 'Adyen';
    }

    public function country(): Country
    {
        return Country::NL;
    }

    public function category(): PortalCategory
    {
        return PortalCategory::Payment;
    }

    public function requiredCredentialKeys(): array
    {
        return ['api_key', 'merchant_account'];
    }

    /**
     * @return Collection<int, CollectedInvoice>
     */
    public function collect(Portal $portal, Carbon $since): Collection
    {
        $c = $this->credentials($portal);
        if (($c['api_key'] ?? '') === '' || ($c['merchant_account'] ?? '') === '') {
            throw UnimplementedCollectorException::missingCredentials('api_key and merchant_account');
        }

        throw UnimplementedCollectorException::apiFailure(
            'Adyen reporting is not wired to a generic invoice-PDF collector. Use the Adyen Customer Area export or a custom integration; set Eingang/Ausgang on the portal for your imports.'
        );
    }
}
