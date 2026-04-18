<?php

namespace App\Services\Export;

use App\Services\Export\Concerns\SanitizesAccountingCsvCells;
use App\Services\Export\Contracts\AccountingCsvExporter;
use Illuminate\Support\Collection;

/**
 * Xero-style bulk bill row (one line per invoice). Map AccountCode / TaxType in Xero after import.
 *
 * @see https://central.xero.com/s/article/Import-sales-invoices-in-bulk (column family matches Xero CSV imports)
 */
class XeroBillsCsvExporter implements AccountingCsvExporter
{
    use SanitizesAccountingCsvCells;

    public function fileStem(): string
    {
        return 'xero-bills';
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     */
    public function toCsv(Collection $invoices): string
    {
        $out = fopen('php://memory', 'r+');

        try {
            fputcsv($out, [
                'ContactName',
                'InvoiceNumber',
                'InvoiceDate',
                'DueDate',
                'Description',
                'Quantity',
                'UnitAmount',
                'AccountCode',
                'TaxType',
                'Currency',
            ]);

            foreach ($invoices as $inv) {
                $desc = trim(($inv->supplier_name ?? '').' — '.($inv->invoice_number ?? ''));
                fputcsv($out, [
                    self::sanitizeCsvCell((string) ($inv->supplier_name ?? '')),
                    self::sanitizeCsvCell((string) ($inv->invoice_number ?? '')),
                    $inv->issued_at?->format('Y-m-d') ?? '',
                    $inv->due_at?->format('Y-m-d') ?? '',
                    self::sanitizeCsvCell($desc),
                    '1',
                    $inv->amount,
                    '',
                    'None',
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
