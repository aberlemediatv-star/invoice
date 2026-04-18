<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\Invoice;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ApplyRetentionFlagsCommand extends Command
{
    protected $signature = 'retention:flag';

    protected $description = 'Set retention_until on invoices from company country + config/retention.php.';

    public function handle(): int
    {
        $yearsMap = config('retention.years_by_country', []);
        $default = (int) config('retention.default_years', 7);
        $total = 0;

        Company::query()->chunkById(50, function ($companies) use ($yearsMap, $default, &$total): void {
            foreach ($companies as $company) {
                /** @var Company $company */
                $cc = strtoupper((string) ($company->country_code ?? ''));
                $years = (int) (($cc !== '' && isset($yearsMap[$cc])) ? $yearsMap[$cc] : $default);

                $years = max(1, min(30, $years));

                $driver = DB::connection()->getDriverName();
                $dateExpr = $driver === 'sqlite'
                    ? "date(issued_at, '+{$years} years')"
                    : "DATE_ADD(issued_at, INTERVAL {$years} YEAR)";

                $updated = Invoice::query()
                    ->where('company_id', $company->id)
                    ->whereNull('retention_until')
                    ->whereNotNull('issued_at')
                    ->update([
                        'retention_until' => DB::raw($dateExpr),
                    ]);

                $total += $updated;
            }
        });

        $this->info("Retention dates applied to {$total} invoice(s).");

        return self::SUCCESS;
    }
}
