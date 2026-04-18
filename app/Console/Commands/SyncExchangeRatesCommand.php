<?php

namespace App\Console\Commands;

use App\Services\Currency\ExchangeRateSync;
use Illuminate\Console\Command;

class SyncExchangeRatesCommand extends Command
{
    protected $signature = 'currency:sync-rates';

    protected $description = 'Fetch latest FX rates from Frankfurter API';

    public function handle(ExchangeRateSync $sync): int
    {
        $base = config('currency.default_base', 'EUR');
        $written = $sync->syncLatest($base);
        if ($written === 0) {
            $this->warn("No rates were written (base: {$base}). Check FRANKFURTER_URL and API response.");

            return self::FAILURE;
        }

        $this->info("Exchange rates synced: {$written} quotes (base: {$base}).");

        return self::SUCCESS;
    }
}
