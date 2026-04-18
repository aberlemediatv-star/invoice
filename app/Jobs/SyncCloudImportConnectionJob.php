<?php

namespace App\Jobs;

use App\Models\CloudImportConnection;
use App\Services\CloudImport\CloudImportSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncCloudImportConnectionJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 120, 600];

    public function __construct(
        public int $cloudImportConnectionId
    ) {}

    public function handle(CloudImportSyncService $sync): void
    {
        $connection = CloudImportConnection::query()->findOrFail($this->cloudImportConnectionId);

        $sync->sync($connection);
    }
}
