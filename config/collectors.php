<?php

use App\Services\Collectors\Amazon\AmazonAeCollector;
use App\Services\Collectors\Amazon\AmazonAuCollector;
use App\Services\Collectors\Amazon\AmazonBeCollector;
use App\Services\Collectors\Amazon\AmazonBrCollector;
use App\Services\Collectors\Amazon\AmazonCaCollector;
use App\Services\Collectors\Amazon\AmazonEsCollector;
use App\Services\Collectors\Amazon\AmazonFrCollector;
use App\Services\Collectors\Amazon\AmazonInCollector;
use App\Services\Collectors\Amazon\AmazonItCollector;
use App\Services\Collectors\Amazon\AmazonJpCollector;
use App\Services\Collectors\Amazon\AmazonMxCollector;
use App\Services\Collectors\Amazon\AmazonNlCollector;
use App\Services\Collectors\Amazon\AmazonPlCollector;
use App\Services\Collectors\Amazon\AmazonSaCollector;
use App\Services\Collectors\Amazon\AmazonSeCollector;
use App\Services\Collectors\Amazon\AmazonSgCollector;
use App\Services\Collectors\Cloud\GoogleCloudBillingCollector;
use App\Services\Collectors\Cloud\Microsoft365BillingCollector;
use App\Services\Collectors\DE\AmazonDeCollector;
use App\Services\Collectors\DE\HetznerCollector;
use App\Services\Collectors\DE\IonosCollector;
use App\Services\Collectors\DE\StratoCollector;
use App\Services\Collectors\Email\ImapInvoiceCollector;
use App\Services\Collectors\Intl\OvhCloudCollector;
use App\Services\Collectors\Intl\ScalewayCollector;
use App\Services\Collectors\UK\AmazonUkCollector;
use App\Services\Collectors\US\AmazonUsCollector;
use App\Services\Collectors\US\AwsBillingCollector;
use App\Services\Collectors\US\DigitalOceanCollector;

return array_merge([

    // Amazon & regional marketplaces
    'amazon_de' => AmazonDeCollector::class,
    // USA — common B2B / cloud (stubs)
    'aws_billing' => AwsBillingCollector::class,
    'digitalocean' => DigitalOceanCollector::class,
    'amazon_us' => AmazonUsCollector::class,
    'amazon_uk' => AmazonUkCollector::class,
    'amazon_fr' => AmazonFrCollector::class,
    'amazon_es' => AmazonEsCollector::class,
    'amazon_it' => AmazonItCollector::class,
    'amazon_jp' => AmazonJpCollector::class,
    'amazon_ca' => AmazonCaCollector::class,
    'amazon_in' => AmazonInCollector::class,
    'amazon_au' => AmazonAuCollector::class,
    'amazon_nl' => AmazonNlCollector::class,
    'amazon_se' => AmazonSeCollector::class,
    'amazon_pl' => AmazonPlCollector::class,
    'amazon_mx' => AmazonMxCollector::class,
    'amazon_br' => AmazonBrCollector::class,
    'amazon_sg' => AmazonSgCollector::class,
    'amazon_ae' => AmazonAeCollector::class,
    'amazon_sa' => AmazonSaCollector::class,
    'amazon_be' => AmazonBeCollector::class,

    // Hosting (existing)
    'hetzner' => HetznerCollector::class,
    'strato_de' => StratoCollector::class,
    'ionos' => IonosCollector::class,

    // International cloud / SaaS
    'google_cloud_billing' => GoogleCloudBillingCollector::class,
    'microsoft_365_billing' => Microsoft365BillingCollector::class,
    'scaleway' => ScalewayCollector::class,
    'ovh_cloud' => OvhCloudCollector::class,

    // E-Mail inbox (IMAP)
    'email_imap' => ImapInvoiceCollector::class,

], require __DIR__.'/collectors_shipping.php', require __DIR__.'/collectors_shopee_lazada.php', require __DIR__.'/collectors_thailand_telecom.php', require __DIR__.'/collectors_us_de_telecom.php', require __DIR__.'/collectors_payment.php', require __DIR__.'/collectors_card_acquirers.php', require __DIR__.'/collectors_world_portals.php', require __DIR__.'/collectors_travel.php', require __DIR__.'/collectors_online_print.php', require __DIR__.'/collectors_mobility.php');
