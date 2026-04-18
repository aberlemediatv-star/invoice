<?php

namespace App\Jobs;

use App\Models\CloudImportConnection;
use App\Services\CloudImport\CloudExportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ExportInvoicesToCloudJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 120, 600];

    public function __construct(
        public int $cloudImportConnectionId,
        public ?string $from = null,
        public ?string $to = null
    ) {}

    public function handle(CloudExportService $export): void
    {
        $connection = CloudImportConnection::query()->findOrFail($this->cloudImportConnectionId);

        try {
            $export->export($connection, $this->from, $this->to);
        } catch (Throwable $e) {
            $connection->update([
                'last_export_error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
