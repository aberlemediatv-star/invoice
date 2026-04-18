<?php

namespace App\Services\Export;

use App\Models\Invoice;
use App\Services\Export\Concerns\SanitizesAccountingCsvCells;
use App\Services\Export\Contracts\AccountingCsvExporter;
use Illuminate\Support\Collection;

/**
 * Sage 200 / Sage 200cloud–oriented creditor invoice flat file (CSV).
 */
class Sage200CsvExporter implements AccountingCsvExporter
{
    use SanitizesAccountingCsvCells;

    public function fileStem(): string
    {
        return 'sage-200-creditor-invoices';
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     */
    public function toCsv(Collection $invoices): string
    {
        $out = fopen('php://memory', 'r+');

        try {
            fputcsv($out, [
                'Creditor name',
                'Document ref',
                'Posting date',
                'Due date',
                'Document total',
                'Currency code',
                'Narrative',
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
                    self::sanitizeCsvCell('Purchase invoice '.$inv->invoice_number),
                ]);
            }

            rewind($out);

            return stream_get_contents($out) ?: '';
        } finally {
            fclose($out);
        }
    }
}
