<?php

namespace App\Services\Export;

use App\Models\Invoice;
use App\Services\Export\Concerns\SanitizesAccountingCsvCells;
use App\Services\Export\Contracts\AccountingCsvExporter;
use Illuminate\Support\Collection;

/** Simple Swiss-style booking list for bexio / BMD-style tools (manual account mapping). */
class BexioCsvExporter implements AccountingCsvExporter
{
    use SanitizesAccountingCsvCells;

    public function fileStem(): string
    {
        return 'bexio-bookings';
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     */
    public function toCsv(Collection $invoices): string
    {
        $out = fopen('php://memory', 'r+');

        try {
            fputcsv($out, ['Datum', 'Text', 'Belastung', 'Waehrung', 'Referenz']);

            foreach ($invoices as $inv) {
                fputcsv($out, [
                    $inv->issued_at?->format('Y-m-d') ?? '',
                    self::sanitizeCsvCell(trim(($inv->supplier_name ?? '').' '.$inv->invoice_number)),
                    $inv->amount,
                    $inv->currency_code,
                    self::sanitizeCsvCell((string) ($inv->invoice_number ?? '')),
                ]);
            }

            rewind($out);

            return stream_get_contents($out) ?: '';
        } finally {
            fclose($out);
        }
    }
}
