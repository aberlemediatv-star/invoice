<?php

use App\Services\Collectors\Payment\Acquirers\AmericanExpressMerchantCollector;
use App\Services\Collectors\Payment\Acquirers\AuthorizeNetCollector;
use App\Services\Collectors\Payment\Acquirers\BarclaycardCollector;
use App\Services\Collectors\Payment\Acquirers\BoaMerchantCollector;
use App\Services\Collectors\Payment\Acquirers\ChasePaymentechCollector;
use App\Services\Collectors\Payment\Acquirers\CheckoutComCollector;
use App\Services\Collectors\Payment\Acquirers\CybersourceCollector;
use App\Services\Collectors\Payment\Acquirers\DiscoverMerchantCollector;
use App\Services\Collectors\Payment\Acquirers\EcommpayCollector;
use App\Services\Collectors\Payment\Acquirers\ElavonCollector;
use App\Services\Collectors\Payment\Acquirers\FiservCollector;
use App\Services\Collectors\Payment\Acquirers\GlobalPaymentsCollector;
use App\Services\Collectors\Payment\Acquirers\HeartlandCollector;
use App\Services\Collectors\Payment\Acquirers\IngenicoCollector;
use App\Services\Collectors\Payment\Acquirers\MaverickPaymentsCollector;
use App\Services\Collectors\Payment\Acquirers\NetsCollector;
use App\Services\Collectors\Payment\Acquirers\NuveiCollector;
use App\Services\Collectors\Payment\Acquirers\PayoneCollector;
use App\Services\Collectors\Payment\Acquirers\RapydCollector;
use App\Services\Collectors\Payment\Acquirers\SixPaymentsCollector;
use App\Services\Collectors\Payment\Acquirers\TrustPaymentsCollector;
use App\Services\Collectors\Payment\Acquirers\TsysCollector;
use App\Services\Collectors\Payment\Acquirers\UnzerCollector;
use App\Services\Collectors\Payment\Acquirers\WellsFargoMerchantCollector;
use App\Services\Collectors\Payment\Acquirers\WorldlineCollector;
use App\Services\Collectors\Payment\Acquirers\WorldpayCollector;

return [
    'amex_merchant' => AmericanExpressMerchantCollector::class,
    'worldpay' => WorldpayCollector::class,
    'fiserv' => FiservCollector::class,
    'global_payments' => GlobalPaymentsCollector::class,
    'chase_paymentech' => ChasePaymentechCollector::class,
    'elavon' => ElavonCollector::class,
    'barclaycard' => BarclaycardCollector::class,
    'nets' => NetsCollector::class,
    'checkout_com' => CheckoutComCollector::class,
    'authorize_net' => AuthorizeNetCollector::class,
    'cybersource' => CybersourceCollector::class,
    'worldline' => WorldlineCollector::class,
    'ingenico' => IngenicoCollector::class,
    'rapyd' => RapydCollector::class,
    'payone' => PayoneCollector::class,
    'unzer' => UnzerCollector::class,
    'six_payments' => SixPaymentsCollector::class,
    'nuvei' => NuveiCollector::class,
    'tsys' => TsysCollector::class,
    'heartland' => HeartlandCollector::class,
    'ecommpay' => EcommpayCollector::class,
    'trust_payments' => TrustPaymentsCollector::class,
    'boa_merchant' => BoaMerchantCollector::class,
    'wells_fargo_merchant' => WellsFargoMerchantCollector::class,
    'discover_merchant' => DiscoverMerchantCollector::class,
    'maverick_payments' => MaverickPaymentsCollector::class,
];
