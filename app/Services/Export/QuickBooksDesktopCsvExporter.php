<?php

namespace App\Services\Export;

use App\Models\Invoice;
use App\Services\Export\Concerns\SanitizesAccountingCsvCells;
use App\Services\Export\Contracts\AccountingCsvExporter;
use Illuminate\Support\Collection;

/**
 * Tabular CSV for importing supplier bills into QuickBooks Desktop (File → Utilities → Import → Excel / spreadsheet workflows).
 * Map columns in QuickBooks to Vendor, Date, Due date, Ref. No., Amount, Memo.
 */
class QuickBooksDesktopCsvExporter implements AccountingCsvExporter
{
    use SanitizesAccountingCsvCells;

    public function fileStem(): string
    {
        return 'quickbooks-desktop-bills';
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     */
    public function toCsv(Collection $invoices): string
    {
        $out = fopen('php://memory', 'r+');

        try {
            fputcsv($out, [
                'Vendor',
                'Bill date',
                'Due date',
                'Ref no',
                'Amount',
                'Currency',
                'Memo',
            ]);

            foreach ($invoices as $inv) {
                $gross = (string) $inv->amount;
                fputcsv($out, [
                    self::sanitizeCsvCell((string) ($inv->supplier_name ?? '')),
                    $inv->issued_at?->format('Y-m-d') ?? '',
                    $inv->due_at?->format('Y-m-d') ?? '',
                    self::sanitizeCsvCell((string) ($inv->invoice_number ?? '')),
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
