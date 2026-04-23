<?php

namespace App\Jobs;

use App\Services\Collectors\CollectorRegistry;
use App\Services\Collectors\UnimplementedCollectorException;
use App\Services\Invoices\InvoiceImporter;
use App\Models\Portal;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class RunPortalCollectorJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 120, 600];

    public function __construct(
        public int $portalId,
        public ?string $since = null
    ) {
        $this->since ??= now()->subMonth()->toIso8601String();
    }

    public function handle(CollectorRegistry $registry, InvoiceImporter $importer): void
    {
        $portal = Portal::query()->with('company')->findOrFail($this->portalId);

        if (! $portal->is_active) {
            return;
        }

        $since = Carbon::parse($this->since);

        try {
            $collector = $registry->resolve($portal->collector_key);
        } catch (\Throwable $e) {
            Log::error('Collector resolve failed', ['portal_id' => $portal->id, 'error' => $e->getMessage()]);

            throw $e;
        }

        $imported = 0;
        $skipped = 0;

        try {
            foreach ($collector->collect($portal, $since) as $collected) {
                $invoice = $importer->importForCompany($portal->company, $portal, $collected);
                if ($invoice !== null) {
                    $imported++;
                } else {
                    $skipped++;
                }
            }
        } catch (UnimplementedCollectorException $e) {
            Log::error('Portal collector not implemented', [
                'portal_id' => $portal->id,
                'collector_key' => $portal->collector_key,
                'message' => $e->getMessage(),
            ]);

            $portal->update(['last_run_at' => now()]);

            return;
        }

        $portal->update(['last_run_at' => now()]);

        Log::info('Portal collection finished', [
            'portal_id' => $portal->id,
            'imported' => $imported,
            'skipped_duplicates' => $skipped,
        ]);
    }
}
