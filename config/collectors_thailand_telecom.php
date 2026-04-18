<?php

use App\Services\Collectors\TH\AisThailandCollector;
use App\Services\Collectors\TH\DtacThailandCollector;
use App\Services\Collectors\TH\NtThailandCollector;
use App\Services\Collectors\TH\ThreeBbThailandCollector;
use App\Services\Collectors\TH\TrueThailandCollector;

return [
    // Major Thai telecom (mobile + fixed / broadband self-care)
    'th_ais' => AisThailandCollector::class,
    'th_true' => TrueThailandCollector::class,
    'th_dtac' => DtacThailandCollector::class,
    'th_nt' => NtThailandCollector::class,
    'th_3bb' => ThreeBbThailandCollector::class,
];
