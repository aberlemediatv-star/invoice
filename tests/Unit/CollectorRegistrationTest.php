<?php

namespace Tests\Unit;

use App\Services\Collectors\Contracts\CollectorContract;
use PHPUnit\Framework\TestCase;

class CollectorRegistrationTest extends TestCase
{
    public function test_all_registered_collectors_are_instantiable(): void
    {
        $map = require __DIR__.'/../../config/collectors.php';
        $this->assertNotEmpty($map);

        foreach ($map as $key => $class) {
            $this->assertTrue(
                class_exists($class),
                "Collector class [{$class}] for key [{$key}] not found."
            );
            $this->assertTrue(
                is_subclass_of($class, CollectorContract::class),
                "Class [{$class}] does not implement CollectorContract."
            );
        }
    }

    public function test_collector_keys_are_unique(): void
    {
        $map = require __DIR__.'/../../config/collectors.php';
        $keys = array_keys($map);
        $this->assertSame($keys, array_unique($keys), 'Duplicate collector keys found.');
    }

    public function test_shipping_collectors_have_shipping_category(): void
    {
        $map = require __DIR__.'/../../config/collectors.php';
        $shippingKeys = ['dhl_de', 'dhl_express', 'ups', 'fedex', 'usps', 'deutsche_post', 'thailand_post', 'royal_mail'];

        foreach ($shippingKeys as $key) {
            $this->assertArrayHasKey($key, $map, "Shipping key [{$key}] not registered.");
            $collector = new $map[$key];
            $this->assertSame('shipping', $collector->category()->value, "Collector [{$key}] should have 'shipping' category.");
        }
    }

    public function test_travel_collectors_have_travel_category(): void
    {
        $map = require __DIR__.'/../../config/collectors.php';
        $travelMap = require __DIR__.'/../../config/collectors_travel.php';

        foreach (array_keys($travelMap) as $key) {
            $this->assertArrayHasKey($key, $map, "Travel key [{$key}] not registered.");
            $collector = new $map[$key];
            $this->assertSame('travel', $collector->category()->value, "Collector [{$key}] should have 'travel' category.");
        }
    }

    public function test_api_collectors_have_required_credential_keys(): void
    {
        $apiCollectors = [
            'hetzner' => ['api_token'],
            'stripe' => ['api_key'],
            'paypal' => ['client_id', 'client_secret'],
            'mollie' => ['api_key'],
            'square' => ['access_token'],
            'skrill' => ['merchant_id', 'secret'],
            'adyen' => ['api_key', 'merchant_account'],
            'digitalocean' => ['api_token'],
            'scaleway' => ['api_token'],
            'ups' => ['client_id', 'client_secret', 'account_number'],
            'fedex' => ['client_id', 'client_secret', 'account_number'],
            'dhl_express' => ['api_key', 'account_number'],
        ];

        $map = require __DIR__.'/../../config/collectors.php';

        foreach ($apiCollectors as $key => $expectedKeys) {
            $this->assertArrayHasKey($key, $map);
            $collector = new $map[$key];
            $this->assertSame($expectedKeys, $collector->requiredCredentialKeys(), "Collector [{$key}] credential keys mismatch.");
        }
    }

    public function test_imap_collector_registered(): void
    {
        $map = require __DIR__.'/../../config/collectors.php';
        $this->assertArrayHasKey('email_imap', $map);
        $collector = new $map['email_imap'];
        $this->assertSame('email_imap', $collector->key());
        $this->assertContains('imap_host', $collector->requiredCredentialKeys());
    }

    public function test_mobility_collectors_have_mobility_category(): void
    {
        $map = require __DIR__.'/../../config/collectors.php';
        $mobilityMap = require __DIR__.'/../../config/collectors_mobility.php';

        foreach (array_keys($mobilityMap) as $key) {
            $this->assertArrayHasKey($key, $map, "Mobility key [{$key}] not registered.");
            $collector = new $map[$key];
            $this->assertSame('mobility', $collector->category()->value, "Collector [{$key}] should have 'mobility' category.");
        }
    }

    public function test_online_print_collectors_have_print_category(): void
    {
        $map = require __DIR__.'/../../config/collectors.php';
        $printMap = require __DIR__.'/../../config/collectors_online_print.php';

        foreach (array_keys($printMap) as $key) {
            $this->assertArrayHasKey($key, $map, "Online print key [{$key}] not registered.");
            $collector = new $map[$key];
            $this->assertSame('print', $collector->category()->value, "Collector [{$key}] should have 'print' category.");
        }
    }

    public function test_card_acquirer_collectors_share_schema_and_category(): void
    {
        $map = require __DIR__.'/../../config/collectors_card_acquirers.php';
        $this->assertNotEmpty($map);

        foreach ($map as $key => $class) {
            $collector = new $class;
            $this->assertSame(['merchant_id', 'api_key'], $collector->requiredCredentialKeys(), $key);
            $this->assertSame('payment', $collector->category()->value, $key);
        }
    }
}
