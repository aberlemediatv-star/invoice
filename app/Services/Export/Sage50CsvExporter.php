<?php

namespace App\Services\Export;

use App\Models\Invoice;
use App\Services\Export\Concerns\SanitizesAccountingCsvCells;
use App\Services\Export\Contracts\AccountingCsvExporter;
use Illuminate\Support\Collection;

/**
 * UK Sage 50 Accounts–friendly supplier purchase list (CSV for spreadsheet import).
 */
class Sage50CsvExporter implements AccountingCsvExporter
{
    use SanitizesAccountingCsvCells;

    public function fileStem(): string
    {
        return 'sage-50-supplier-purchases';
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     */
    public function toCsv(Collection $invoices): string
    {
        $out = fopen('php://memory', 'r+');

        try {
            fputcsv($out, [
                'Supplier',
                'Reference',
                'Invoice date',
                'Due date',
                'Net amount',
                'VAT amount',
                'Gross amount',
                'Currency',
            ]);

            foreach ($invoices as $inv) {
                $gross = (string) $inv->amount;
                fputcsv($out, [
                    self::sanitizeCsvCell((string) ($inv->supplier_name ?? '')),
                    self::sanitizeCsvCell((string) ($inv->invoice_number ?? '')),
                    $inv->issued_at?->format('Y-m-d') ?? '',
                    $inv->due_at?->format('Y-m-d') ?? '',
                    $gross,
                    '0',
                    $gross,
                    $inv->currency_code,
                ]);
            }

            rewind($out);

            return stream_get_contents($out) ?: '';
        } finally {
            fclose($out);
        }
    }
}
