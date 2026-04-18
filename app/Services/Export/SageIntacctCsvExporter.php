<?php

namespace App\Services\Export;

use App\Models\Invoice;
use App\Services\Export\Concerns\SanitizesAccountingCsvCells;
use App\Services\Export\Contracts\AccountingCsvExporter;
use Illuminate\Support\Collection;

/**
 * Flat columns for Sage Intacct purchase / AP-style spreadsheet imports.
 */
class SageIntacctCsvExporter implements AccountingCsvExporter
{
    use SanitizesAccountingCsvCells;

    public function fileStem(): string
    {
        return 'sage-intacct-supplier-invoices';
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     */
    public function toCsv(Collection $invoices): string
    {
        $out = fopen('php://memory', 'r+');

        try {
            fputcsv($out, [
                'Vendor name',
                'Document number',
                'Transaction date',
                'Due date',
                'Total amount',
                'Currency',
                'Description',
            ]);

            foreach ($invoices as $inv) {
                $gross = (string) $inv->amount;
                fputcsv($out, [
                    self::sanitizeCsvCell((string) ($inv->supplier_name ?? '')),
                    self::sanitizeCsvCell((string) ($inv->invoice_number ?? '')),
                    $inv->issued_at?->format('Y-m-d') ?? '',
                    $inv->due_at?->format('Y-m-d') ?? '',
                    $gross,
                    $inv->currency_code,
                    self::sanitizeCsvCell('Bill '.$inv->invoice_number),
                ]);
            }

            rewind($out);

            return stream_get_contents($out) ?: '';
        } finally {
            fclose($out);
        }
    }
}
