<?php

use App\Services\Collectors\Payment\AdyenCollector;
use App\Services\Collectors\Payment\MollieCollector;
use App\Services\Collectors\Payment\PayPalCollector;
use App\Services\Collectors\Payment\SkrillCollector;
use App\Services\Collectors\Payment\SquareCollector;
use App\Services\Collectors\US\StripeCollector;

return [
    'stripe' => StripeCollector::class,
    'paypal' => PayPalCollector::class,
    'mollie' => MollieCollector::class,
    'square' => SquareCollector::class,
    'skrill' => SkrillCollector::class,
    'adyen' => AdyenCollector::class,
];
