<?php

namespace App\Services\CloudImport;

use App\Models\CloudImportConnection;
use Illuminate\Support\Facades\Log;
use Throwable;

class CloudImportSyncService
{
    public function __construct(
        protected CloudDriverFactory $factory,
        protected CloudImportIngestor $ingestor
    ) {}

    /**
     * @return array{imported: int, skipped: int, errors: int}
     */
    public function sync(CloudImportConnection $connection): array
    {
        $connection->loadMissing('company');

        $driver = $this->factory->forProvider($connection->provider);
        $root = $this->normalizeRoot($connection);

        $imported = 0;
        $skipped = 0;
        $errors = 0;

        $walk = function (?string $folderId) use (&$walk, $connection, $driver, &$imported, &$skipped, &$errors): void {
            foreach ($driver->listFolder($connection, $folderId) as $item) {
                if ($item->isFolder) {
                    $walk($this->childFolderId($connection->provider, $item));

                    continue;
                }

                $ext = strtolower(pathinfo($item->name, PATHINFO_EXTENSION));
                if (! in_array($ext, ['pdf', 'xml'], true)) {
                    continue;
                }

                try {
                    $binary = $driver->downloadFile(
                        $connection,
                        $item->id,
                        $connection->provider === 'dropbox' ? $item->pathDisplay : null
                    );

                    $invoice = $this->ingestor->ingestFromBytes($connection->company, $binary, $item->name);
                    if ($invoice) {
                        $imported++;
                    } else {
                        $skipped++;
                    }
                } catch (Throwable $e) {
                    $errors++;
                    Log::warning('Cloud import file failed', [
                        'connection_id' => $connection->id,
                        'file' => $item->name,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        };

        $walk($root);

        $connection->update([
            'last_sync_at' => now(),
            'last_sync_error' => $errors > 0 ? "Completed with {$errors} file error(s)." : null,
            'status' => 'active',
        ]);

        return compact('imported', 'skipped', 'errors');
    }

    protected function normalizeRoot(CloudImportConnection $connection): ?string
    {
        $id = $connection->root_folder_id;

        return match ($connection->provider) {
            'dropbox' => $id === null || $id === 'root' ? '' : $id,
            'google_drive' => $id ?: 'root',
            'onedrive' => $id ?: 'root',
            'box' => $id ?: '0',
            default => $id,
        };
    }

    protected function childFolderId(string $provider, \App\Data\CloudImportItem $item): string
    {
        return $item->id;
    }
}
