<?php

namespace App\Services\Export;

use App\Models\Invoice;
use App\Services\Export\Concerns\SanitizesAccountingCsvCells;
use App\Services\Export\Contracts\AccountingCsvExporter;
use Illuminate\Support\Collection;

/**
 * Minimal DATEV ASCII export (invoice list columns). Extend with SKR/Konto mapping per accountant.
 */
class DatevExporter implements AccountingCsvExporter
{
    use SanitizesAccountingCsvCells;

    public function fileStem(): string
    {
        return 'datev-invoices';
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     */
    public function toCsv(Collection $invoices): string
    {
        $out = fopen('php://memory', 'r+');

        try {
            fputcsv($out, ['invoice_number', 'issued_at', 'amount', 'currency', 'supplier', 'tax_hint']);

            foreach ($invoices as $inv) {
                fputcsv($out, [
                    self::sanitizeCsvCell($inv->invoice_number),
                    $inv->issued_at?->format('Y-m-d') ?? '',
                    $inv->amount,
                    $inv->currency_code,
                    self::sanitizeCsvCell($inv->supplier_name ?? ''),
                    self::sanitizeCsvCell(is_array($inv->metadata) ? ($inv->metadata['tax'] ?? '') : ''),
                ]);
            }

            rewind($out);

            return stream_get_contents($out) ?: '';
        } finally {
            fclose($out);
        }
    }
}
