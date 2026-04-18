<?php

/**
 * Web-to-print / online print shops (DE, EU, US, UK). Playwright: customer login → orders / invoices.
 */
return [
    'flyeralarm' => \App\Services\Collectors\OnlinePrint\FlyeralarmCollector::class,
    'onlineprinters' => \App\Services\Collectors\OnlinePrint\OnlineprintersCollector::class,
    'wirmachendruck' => \App\Services\Collectors\OnlinePrint\WirMachenDruckCollector::class,
    'saxoprint' => \App\Services\Collectors\OnlinePrint\SaxoprintCollector::class,
    'vistaprint_de' => \App\Services\Collectors\OnlinePrint\VistaprintDeCollector::class,
    'infowerk' => \App\Services\Collectors\OnlinePrint\InfowerkCollector::class,
    'helloprint' => \App\Services\Collectors\OnlinePrint\HelloprintCollector::class,
    'pixartprinting' => \App\Services\Collectors\OnlinePrint\PixartprintingCollector::class,
    'print_com' => \App\Services\Collectors\OnlinePrint\PrintComCollector::class,
    'moo' => \App\Services\Collectors\OnlinePrint\MooCollector::class,
    'solopress' => \App\Services\Collectors\OnlinePrint\SolopressCollector::class,
    'gotprint' => \App\Services\Collectors\OnlinePrint\GotprintCollector::class,
    'printful' => \App\Services\Collectors\OnlinePrint\PrintfulCollector::class,
    'stickermule' => \App\Services\Collectors\OnlinePrint\StickerMuleCollector::class,
    'overnightprints' => \App\Services\Collectors\OnlinePrint\OvernightPrintsCollector::class,
    'cewe' => \App\Services\Collectors\OnlinePrint\CeweCollector::class,
    'zazzle' => \App\Services\Collectors\OnlinePrint\ZazzleCollector::class,
    'print123' => \App\Services\Collectors\OnlinePrint\Print123Collector::class,
];
