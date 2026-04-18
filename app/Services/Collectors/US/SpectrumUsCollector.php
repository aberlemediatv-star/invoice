<?php

namespace App\Services\Collectors\US;

use App\Services\Collectors\Telecom\AbstractUsTelecomCollector;

class SpectrumUsCollector extends AbstractUsTelecomCollector
{
    public function key(): string
    {
        return 'spectrum_us';
    }

    public function name(): string
    {
        return 'Spectrum (Charter)';
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.spectrum.net/login/';
    }

    protected function billingPortalSeller(): string
    {
        return 'Spectrum';
    }
}
