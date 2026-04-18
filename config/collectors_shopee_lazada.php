<?php

use App\Services\Collectors\Lazada\LazadaIdCollector;
use App\Services\Collectors\Lazada\LazadaMyCollector;
use App\Services\Collectors\Lazada\LazadaPhCollector;
use App\Services\Collectors\Lazada\LazadaSgCollector;
use App\Services\Collectors\Lazada\LazadaThCollector;
use App\Services\Collectors\Lazada\LazadaVnCollector;
use App\Services\Collectors\Shopee\ShopeeBrCollector;
use App\Services\Collectors\Shopee\ShopeeIdCollector;
use App\Services\Collectors\Shopee\ShopeeMxCollector;
use App\Services\Collectors\Shopee\ShopeeMyCollector;
use App\Services\Collectors\Shopee\ShopeePhCollector;
use App\Services\Collectors\Shopee\ShopeePlCollector;
use App\Services\Collectors\Shopee\ShopeeSgCollector;
use App\Services\Collectors\Shopee\ShopeeThCollector;
use App\Services\Collectors\Shopee\ShopeeTwCollector;
use App\Services\Collectors\Shopee\ShopeeVnCollector;

return [

    // Shopee (buyer portal — regional domains)
    'shopee_sg' => ShopeeSgCollector::class,
    'shopee_my' => ShopeeMyCollector::class,
    'shopee_th' => ShopeeThCollector::class,
    'shopee_vn' => ShopeeVnCollector::class,
    'shopee_ph' => ShopeePhCollector::class,
    'shopee_id' => ShopeeIdCollector::class,
    'shopee_tw' => ShopeeTwCollector::class,
    'shopee_br' => ShopeeBrCollector::class,
    'shopee_mx' => ShopeeMxCollector::class,
    'shopee_pl' => ShopeePlCollector::class,

    // Lazada (six SEA markets)
    'lazada_sg' => LazadaSgCollector::class,
    'lazada_my' => LazadaMyCollector::class,
    'lazada_th' => LazadaThCollector::class,
    'lazada_vn' => LazadaVnCollector::class,
    'lazada_ph' => LazadaPhCollector::class,
    'lazada_id' => LazadaIdCollector::class,

];
