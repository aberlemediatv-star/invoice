<?php

namespace App\Services\Collectors\DE;

use App\Services\Collectors\Telecom\AbstractDeTelecomCollector;

class TelekomCollector extends AbstractDeTelecomCollector
{
    public function key(): string
    {
        return 'telekom_de';
    }

    public function name(): string
    {
        return 'Deutsche Telekom';
    }

    public function requiredCredentialKeys(): array
    {
        return ['username', 'password'];
    }

    protected function billingPortalLoginUrl(): string
    {
        return 'https://www.telekom.de/start/login';
    }

    protected function billingPortalSeller(): string
    {
        return 'Deutsche Telekom';
    }
}
