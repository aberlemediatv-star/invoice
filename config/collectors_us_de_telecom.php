<?php

use App\Services\Collectors\DE\CongstarDeCollector;
use App\Services\Collectors\DE\EinsUndEinsDeCollector;
use App\Services\Collectors\DE\FreenetDeCollector;
use App\Services\Collectors\DE\O2DeCollector;
use App\Services\Collectors\DE\TelekomCollector;
use App\Services\Collectors\DE\VodafoneDeCollector;
use App\Services\Collectors\US\AttUsCollector;
use App\Services\Collectors\US\CoxUsCollector;
use App\Services\Collectors\US\FrontierUsCollector;
use App\Services\Collectors\US\LumenUsCollector;
use App\Services\Collectors\US\SpectrumUsCollector;
use App\Services\Collectors\US\TmobileUsCollector;
use App\Services\Collectors\US\UsCellularUsCollector;
use App\Services\Collectors\US\VerizonUsCollector;
use App\Services\Collectors\US\XfinityUsCollector;

return [

    // Germany — mobile & broadband
    'telekom_de' => TelekomCollector::class,
    'vodafone_de' => VodafoneDeCollector::class,
    'o2_de' => O2DeCollector::class,
    'einsundeins_de' => EinsUndEinsDeCollector::class,
    'congstar_de' => CongstarDeCollector::class,
    'freenet_de' => FreenetDeCollector::class,

    // USA — major MNOs & national ISPs
    'att_us' => AttUsCollector::class,
    'verizon_us' => VerizonUsCollector::class,
    'tmobile_us' => TmobileUsCollector::class,
    'uscellular_us' => UsCellularUsCollector::class,
    'xfinity_us' => XfinityUsCollector::class,
    'spectrum_us' => SpectrumUsCollector::class,
    'cox_us' => CoxUsCollector::class,
    'frontier_us' => FrontierUsCollector::class,
    'lumen_us' => LumenUsCollector::class,

];
