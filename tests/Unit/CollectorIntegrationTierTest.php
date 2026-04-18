<?php

namespace Tests\Unit;

use App\Enums\Country;
use App\Enums\PortalCategory;
use App\Services\Collectors\BaseCollector;
use App\Services\Collectors\Payment\Acquirers\AmericanExpressMerchantCollector;
use App\Services\Collectors\Payment\AdyenCollector;
use App\Services\Collectors\Portals\CloudflareCollector;
use App\Services\Collectors\Mobility\GrabThailandCollector;
use App\Services\Collectors\OnlinePrint\CeweCollector;
use App\Services\Collectors\OnlinePrint\FlyeralarmCollector;
use App\Services\Collectors\Portals\NotionCollector;
use App\Services\Collectors\Portals\ZapierCollector;
use App\Services\Collectors\Shipping\FedexCollector;
use App\Services\Collectors\Shipping\ThailandPostCollector;
use App\Services\Collectors\Travel\LufthansaCollector;
use PHPUnit\Framework\TestCase;

class CollectorIntegrationTierTest extends TestCase
{
    public function test_fedex_is_api_tier(): void
    {
        $this->assertSame('api', (new FedexCollector)->integrationTier());
    }

    public function test_card_acquirer_is_registry(): void
    {
        $this->assertSame('registry', (new AmericanExpressMerchantCollector)->integrationTier());
    }

    public function test_thailand_post_is_browser_tier(): void
    {
        $this->assertSame('browser', (new ThailandPostCollector)->integrationTier());
    }

    public function test_lufthansa_travel_collector_is_browser_tier(): void
    {
        $this->assertSame('browser', (new LufthansaCollector)->integrationTier());
    }

    public function test_cloudflare_collector_is_browser_tier(): void
    {
        $this->assertSame('browser', (new CloudflareCollector)->integrationTier());
    }

    public function test_notion_saas_playwright_collector_is_browser_tier(): void
    {
        $this->assertSame('browser', (new NotionCollector)->integrationTier());
    }

    public function test_zapier_saas_playwright_collector_is_browser_tier(): void
    {
        $this->assertSame('browser', (new ZapierCollector)->integrationTier());
    }

    public function test_flyeralarm_online_print_collector_is_browser_tier(): void
    {
        $this->assertSame('browser', (new FlyeralarmCollector)->integrationTier());
    }

    public function test_cewe_online_print_collector_is_browser_tier(): void
    {
        $this->assertSame('browser', (new CeweCollector)->integrationTier());
    }

    public function test_grab_thailand_mobility_collector_is_browser_tier(): void
    {
        $this->assertSame('browser', (new GrabThailandCollector)->integrationTier());
    }

    public function test_adyen_with_custom_collect_is_api_even_if_stubbed(): void
    {
        $this->assertSame('api', (new AdyenCollector)->integrationTier());
    }

    public function test_default_base_collect_is_stub(): void
    {
        $collector = new class extends BaseCollector
        {
            public function key(): string
            {
                return 'x';
            }

            public function name(): string
            {
                return 'X';
            }

            public function country(): Country
            {
                return Country::DE;
            }

            public function category(): PortalCategory
            {
                return PortalCategory::Government;
            }

            public function requiredCredentialKeys(): array
            {
                return [];
            }
        };

        $this->assertSame('stub', $collector->integrationTier());
    }
}
