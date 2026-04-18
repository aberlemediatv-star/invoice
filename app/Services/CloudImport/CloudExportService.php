<?php

namespace App\Services\CloudImport;

use App\Models\CloudImportConnection;
use App\Models\Invoice;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CloudExportService
{
    public function __construct(
        protected CloudDriverFactory $factory
    ) {}

    /**
     * @return array{uploaded: int, skipped: int, failed: int}
     */
    public function export(CloudImportConnection $connection, ?string $from, ?string $to): array
    {
        $connection->loadMissing('company');

        $driver = $this->factory->forProvider($connection->provider);
        $folderId = $driver->ensureExportFolder($connection);
        $connection->refresh();

        $q = Invoice::query()->where('company_id', $connection->company_id);

        if ($from) {
            $q->whereDate('issued_at', '>=', $from);
        }
        if ($to) {
            $q->whereDate('issued_at', '<=', $to);
        }

        $invoices = $q->orderBy('issued_at')->get();

        $uploaded = 0;
        $skipped = 0;
        $failed = 0;

        $manifest = fopen('php://memory', 'r+');
        fputcsv($manifest, ['invoice_number', 'issued_at', 'amount', 'currency_code', 'pdf_path']);

        foreach ($invoices as $inv) {
            fputcsv($manifest, [
                $inv->invoice_number,
                $inv->issued_at->format('Y-m-d'),
                $inv->amount ?? '',
                $inv->currency_code,
                $inv->pdf_path ?? '',
            ]);

            if (! $inv->pdf_path || ! Storage::disk('local')->exists($inv->pdf_path)) {
                $skipped++;

                continue;
            }

            try {
                $binary = Storage::disk('local')->get($inv->pdf_path);
                $name = 'inv-'.$inv->id.'-'.basename($inv->pdf_path);
                $driver->uploadFile($connection->fresh(), $folderId, $name, $binary);
                $uploaded++;
            } catch (Throwable $e) {
                $failed++;
                Log::warning('Cloud export invoice upload failed', [
                    'invoice_id' => $inv->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        rewind($manifest);
        $manifestCsv = stream_get_contents($manifest) ?: '';
        fclose($manifest);

        $manifestName = 'manifest-company-'.$connection->company_id.'-'.now()->format('Y-m-d-His').'.csv';

        try {
            $driver->uploadFile($connection->fresh(), $folderId, $manifestName, $manifestCsv);
        } catch (Throwable $e) {
            $connection->update([
                'last_export_at' => now(),
                'last_export_error' => $e->getMessage(),
            ]);

            throw $e;
        }

        $connection->update([
            'last_export_at' => now(),
            'last_export_error' => $failed > 0 ? __('Some files failed to upload; check the application log.') : null,
        ]);

        return [
            'uploaded' => $uploaded,
            'skipped' => $skipped,
            'failed' => $failed,
        ];
    }
}
