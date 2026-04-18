<?php

use App\Services\Collectors\DE\DeutscheBahnCollector;
use App\Services\Collectors\Travel\AirFranceKlmCollector;
use App\Services\Collectors\Travel\AirIndiaCollector;
use App\Services\Collectors\Travel\AmericanAirlinesCollector;
use App\Services\Collectors\Travel\AnaCollector;
use App\Services\Collectors\Travel\CathayPacificCollector;
use App\Services\Collectors\Travel\CeskeDrahyCollector;
use App\Services\Collectors\Travel\ChinaSouthernAirlinesCollector;
use App\Services\Collectors\Travel\CondorCollector;
use App\Services\Collectors\Travel\DeltaAirLinesCollector;
use App\Services\Collectors\Travel\EasyjetCollector;
use App\Services\Collectors\Travel\EurostarCollector;
use App\Services\Collectors\Travel\EurowingsCollector;
use App\Services\Collectors\Travel\EvaAirCollector;
use App\Services\Collectors\Travel\JalCollector;
use App\Services\Collectors\Travel\JetBlueCollector;
use App\Services\Collectors\Travel\KoreanAirCollector;
use App\Services\Collectors\Travel\LufthansaCollector;
use App\Services\Collectors\Travel\NsNederlandseSpoorwegenCollector;
use App\Services\Collectors\Travel\OebbCollector;
use App\Services\Collectors\Travel\PkpIntercityCollector;
use App\Services\Collectors\Travel\RenfeCollector;
use App\Services\Collectors\Travel\RyanairCollector;
use App\Services\Collectors\Travel\SbbCollector;
use App\Services\Collectors\Travel\SingaporeAirlinesCollector;
use App\Services\Collectors\Travel\SncfConnectCollector;
use App\Services\Collectors\Travel\SouthwestAirlinesCollector;
use App\Services\Collectors\Travel\SwissIntlCollector;
use App\Services\Collectors\Travel\ThaiAirwaysCollector;
use App\Services\Collectors\Travel\TrenitaliaCollector;
use App\Services\Collectors\Travel\UnitedAirlinesCollector;

return [
    'deutsche_bahn' => DeutscheBahnCollector::class,
    // European rail
    'sncf_connect' => SncfConnectCollector::class,
    'trenitalia' => TrenitaliaCollector::class,
    'renfe' => RenfeCollector::class,
    'sbb' => SbbCollector::class,
    'oebb' => OebbCollector::class,
    'eurostar' => EurostarCollector::class,
    'ns_nl' => NsNederlandseSpoorwegenCollector::class,
    'pkp_intercity' => PkpIntercityCollector::class,
    'ceske_drahy' => CeskeDrahyCollector::class,
    // Airlines (existing + Asia + Americas)
    'lufthansa' => LufthansaCollector::class,
    'eurowings' => EurowingsCollector::class,
    'condor' => CondorCollector::class,
    'swiss' => SwissIntlCollector::class,
    'ryanair' => RyanairCollector::class,
    'easyjet' => EasyjetCollector::class,
    'air_france_klm' => AirFranceKlmCollector::class,
    'jal' => JalCollector::class,
    'ana' => AnaCollector::class,
    'singapore_airlines' => SingaporeAirlinesCollector::class,
    'cathay_pacific' => CathayPacificCollector::class,
    'korean_air' => KoreanAirCollector::class,
    'thai_airways' => ThaiAirwaysCollector::class,
    'eva_air' => EvaAirCollector::class,
    'air_india' => AirIndiaCollector::class,
    'china_southern' => ChinaSouthernAirlinesCollector::class,
    'delta' => DeltaAirLinesCollector::class,
    'united' => UnitedAirlinesCollector::class,
    'american_airlines' => AmericanAirlinesCollector::class,
    'southwest' => SouthwestAirlinesCollector::class,
    'jetblue' => JetBlueCollector::class,
];
