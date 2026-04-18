<?php

/**
 * Regenerates Shipping/*Collector.php files that use CollectsPlaywrightBillingPortal.
 * Do not overwrite: DhlDe, DhlExpress, DeutschePost, Ups, Fedex, Usps, ThailandPost.
 */

declare(strict_types=1);

$skip = [
    'DhlDeCollector',
    'DhlExpressCollector',
    'DeutschePostCollector',
    'UpsCollector',
    'FedexCollector',
    'UspsCollector',
    'ThailandPostCollector',
    'AbstractCarrierCollector',
];

$skipKeys = ['dhl_de', 'dhl_express', 'deutsche_post', 'ups', 'fedex', 'usps', 'thailand_post'];

/** @var array<string, array{0: string, 1: string, 2: string, 3: string, 4: ?string, 5: string}> */
$manifest = [
    'dhl_us' => ['DHL eCommerce (US)', 'US', 'USD', 'https://www.dhl.com/us-en/home/log-in.html', null, 'DHL eCommerce'],
    'dhl_nl' => ['DHL (Netherlands)', 'NL', 'EUR', 'https://www.dhl.nl/nl/home/log-in.html', null, 'DHL Express (Netherlands)'],
    'dhl_fr' => ['DHL (France)', 'FR', 'EUR', 'https://www.dhl.fr/fr/home/connexion.html', null, 'DHL Express (France)'],
    'hermes_de' => ['Hermes (Germany)', 'DE', 'EUR', 'https://www.myhermes.de/', null, 'Hermes Germany GmbH'],
    'hermes_fr' => ['Hermes (France)', 'FR', 'EUR', 'https://www.myhermes.fr/', null, 'Hermes France'],
    'dpd_de' => ['DPD (Germany)', 'DE', 'EUR', 'https://www.dpd.com/de/de/mydpd/', null, 'DPD Deutschland GmbH'],
    'dpd_nl' => ['DPD (Netherlands)', 'NL', 'EUR', 'https://www.dpd.com/nl/nl/mijn-dpd/', null, 'DPD Nederland'],
    'dpd_fr' => ['DPD (France)', 'FR', 'EUR', 'https://www.dpd.com/fr/fr/my-dpd/', null, 'DPD France'],
    'gls_de' => ['GLS (Germany)', 'DE', 'EUR', 'https://gls-one.de/gls-one/', null, 'GLS Germany'],
    'gls_nl' => ['GLS (Netherlands)', 'NL', 'EUR', 'https://gls.nl/nl/', null, 'GLS Netherlands'],
    'gls_fr' => ['GLS (France)', 'FR', 'EUR', 'https://gls-group.eu/FR/fr/', null, 'GLS France'],
    'gls_us' => ['GLS (US)', 'US', 'USD', 'https://gls-us.com/', null, 'GLS US'],
    'lasership' => ['LaserShip', 'US', 'USD', 'https://www.ontrac.com/', null, 'LaserShip / OnTrac'],
    'ontrac' => ['OnTrac', 'US', 'USD', 'https://www.ontrac.com/', null, 'OnTrac'],
    'canada_post' => ['Canada Post', 'CA', 'CAD', 'https://www.canadapost-postescanada.ca/cpc/en/business.page', null, 'Canada Post Corporation'],
    'royal_mail' => ['Royal Mail', 'UK', 'GBP', 'https://www.royalmail.com/login', null, 'Royal Mail Group Ltd'],
    'evri_uk' => ['Evri (Hermes UK)', 'UK', 'GBP', 'https://www.evri.com/', null, 'Evri'],
    'yodel' => ['Yodel', 'UK', 'GBP', 'https://www.yodel.co.uk/', null, 'Yodel Delivery Network'],
    'an_post' => ['An Post (Ireland)', 'IE', 'EUR', 'https://www.anpost.com/', null, 'An Post'],
    'postnl' => ['PostNL', 'NL', 'EUR', 'https://www.postnl.nl/', null, 'PostNL N.V.'],
    'bpost' => ['bpost (Belgium)', 'BE', 'EUR', 'https://parcel.bpost.be/', null, 'bpost'],
    'la_poste' => ['La Poste', 'FR', 'EUR', 'https://www.laposte.fr/', null, 'La Poste'],
    'colissimo' => ['Colissimo', 'FR', 'EUR', 'https://www.colissimo.fr/', null, 'Colissimo'],
    'chronopost' => ['Chronopost', 'FR', 'EUR', 'https://www.chronopost.fr/', null, 'Chronopost'],
    'poste_italiane' => ['Poste Italiane', 'IT', 'EUR', 'https://www.poste.it/', null, 'Poste Italiane'],
    'correos_es' => ['Correos (Spain)', 'ES', 'EUR', 'https://www.correos.es/', null, 'Correos'],
    'austrian_post' => ['Österreichische Post', 'AT', 'EUR', 'https://www.post.at/', null, 'Österreichische Post'],
    'swiss_post' => ['Swiss Post', 'CH', 'CHF', 'https://www.post.ch/', null, 'Die Schweizerische Post'],
    'postnord' => ['PostNord', 'SE', 'SEK', 'https://www.postnord.se/', null, 'PostNord'],
    'bring' => ['Bring / Posten (Norway)', 'NO', 'NOK', 'https://www.bring.no/', null, 'Bring'],
    'singapore_post' => ['Singapore Post (SingPost)', 'SG', 'SGD', 'https://www.mypost.sg/', null, 'Singapore Post'],
    'australia_post' => ['Australia Post', 'AU', 'AUD', 'https://auspost.com.au/', null, 'Australia Post'],
    'japan_post' => ['Japan Post', 'JP', 'JPY', 'https://www.post.japanpost.jp/', null, 'Japan Post'],
    'korea_post' => ['Korea Post', 'KR', 'KRW', 'https://www.epost.go.kr/', null, 'Korea Post'],
    'china_post' => ['China Post', 'CN', 'CNY', 'https://www.chinapost.com.cn/', null, 'China Post'],
    'hongkong_post' => ['Hongkong Post', 'HK', 'HKD', 'https://www.hongkongpost.hk/', null, 'Hongkong Post'],
    'pos_malaysia' => ['Pos Malaysia', 'MY', 'MYR', 'https://www.pos.com.my/', null, 'Pos Malaysia'],
    'pos_indonesia' => ['Pos Indonesia', 'ID', 'IDR', 'https://www.posindonesia.co.id/', null, 'Pos Indonesia'],
    'philpost' => ['PHLPost (Philippines)', 'PH', 'PHP', 'https://www.phlpost.gov.ph/', null, 'Philippine Postal Corporation'],
    'vietnam_post' => ['Vietnam Post', 'VN', 'VND', 'https://www.post.vn/', null, 'Vietnam Post'],
    'taiwan_post' => ['Chunghwa Post (Taiwan)', 'TW', 'TWD', 'https://www.post.gov.tw/', null, 'Chunghwa Post'],
    'india_post' => ['India Post', 'IN', 'INR', 'https://www.indiapost.gov.in/', null, 'India Post'],
    'nz_post' => ['NZ Post', 'NZ', 'NZD', 'https://www.nzpost.co.nz/', null, 'NZ Post'],
    'aramex' => ['Aramex', 'AE', 'AED', 'https://www.aramex.com/', null, 'Aramex'],
    'tnt' => ['TNT (FedEx)', 'NL', 'EUR', 'https://www.tnt.com/', null, 'TNT'],
    'packeta' => ['Packeta / Zásilkovna', 'CZ', 'CZK', 'https://www.zasilkovna.cz/', null, 'Packeta'],
];

function classNameFromKey(string $key): string
{
    return str_replace(' ', '', ucwords(str_replace('_', ' ', $key))).'Collector';
}

$base = dirname(__DIR__).'/app/Services/Collectors/Shipping';

foreach ($manifest as $key => $row) {
    if (in_array($key, $skipKeys, true)) {
        continue;
    }
    [$label, $cc, $currency, $login, $post, $seller] = $row;
    $class = classNameFromKey($key);
    if (in_array($class, $skip, true)) {
        continue;
    }

    $source = $key.'_browser';
    $countryEnum = 'Country::'.$cc;
    $sellerPhp = addslashes($seller);
    $labelPhp = addslashes($label);

    $postBlock = '';
    if ($post !== null && $post !== '') {
        $postEsc = addslashes($post);
        $postBlock = <<<PHP

    protected function billingPortalPostLoginUrl(): ?string
    {
        return '{$postEsc}';
    }
PHP;
    }

    $loginEsc = addslashes($login);

    $php = <<<PHP
<?php

namespace App\Services\Collectors\Shipping;

use App\Enums\Country;

class {$class} extends AbstractCarrierCollector
{
    use Concerns\CollectsPlaywrightBillingPortal;

    protected function carrierKey(): string
    {
        return '{$key}';
    }

    protected function carrierLabel(): string
    {
        return '{$labelPhp}';
    }

    protected function carrierCountry(): Country
    {
        return {$countryEnum};
    }

    protected function billingPortalLoginUrl(): string
    {
        return '{$loginEsc}';
    }
{$postBlock}

    protected function billingPortalSeller(): string
    {
        return '{$sellerPhp}';
    }

    protected function billingPortalCurrency(): string
    {
        return '{$currency}';
    }

    protected function billingMetadataSource(): string
    {
        return '{$source}';
    }
}

PHP;

    $path = "{$base}/{$class}.php";
    file_put_contents($path, $php);
    echo "Wrote {$class}.php\n";
}

echo "Done.\n";
