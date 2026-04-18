<?php

namespace App\Console\Commands;

use App\Jobs\RunPortalCollectorJob;
use App\Models\Portal;
use Illuminate\Console\Command;

class DispatchDuePortalCollectorsCommand extends Command
{
    protected $signature = 'portals:dispatch-due';

    protected $description = 'Dispatch collector jobs for active portals that are due (next_run_at).';

    public function handle(): int
    {
        $count = 0;

        $dueIds = Portal::query()
            ->where('is_active', true)
            ->where(function ($q): void {
                $q->whereNull('next_run_at')->orWhere('next_run_at', '<=', now());
            })
            ->pluck('id');

        foreach ($dueIds as $portalId) {
            $bumped = Portal::query()
                ->whereKey($portalId)
                ->where('is_active', true)
                ->where(function ($q): void {
                    $q->whereNull('next_run_at')->orWhere('next_run_at', '<=', now());
                })
                ->update(['next_run_at' => now()->addHour()]);

            if ($bumped > 0) {
                dispatch(new RunPortalCollectorJob($portalId));
                $count++;
            }
        }

        $this->info("Dispatched {$count} portal job(s).");

        return self::SUCCESS;
    }
}
