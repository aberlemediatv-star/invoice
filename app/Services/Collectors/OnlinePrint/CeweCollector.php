<?php

namespace App\Services\Collectors\OnlinePrint;

use App\Enums\Country;
use App\Services\Collectors\Portals\AbstractOnlinePrintPlaywrightPortalCollector;

class CeweCollector extends AbstractOnlinePrintPlaywrightPortalCollector
{
    public function key(): string
    {
        return 'cewe';
    }

    public function name(): string
    {
        return 'CEWE';
    }

    public function country(): Country
    {
        return Country::DE;
    }

    protected function saasLoginUrl(): string
    {
        return 'https://www.cewe.de/login.html';
    }

    protected function saasPostLoginUrl(): ?string
    {
        return 'https://www.cewe.de/web/50006822/myAccount.do';
    }

    protected function saasSeller(): string
    {
        return 'CEWE Stiftung & Co. KGaA';
    }

    protected function saasCurrency(): string
    {
        return 'EUR';
    }

    protected function saasMetadataSource(): string
    {
        return 'cewe_browser';
    }
}
