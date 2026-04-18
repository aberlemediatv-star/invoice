<?php

namespace App\Services\Export;

use App\Models\Invoice;
use App\Services\Export\Concerns\SanitizesAccountingCsvCells;
use App\Services\Export\Contracts\AccountingCsvExporter;
use Illuminate\Support\Collection;

/**
 * Flat creditor-style CSV for Lexware / Haufe Lexware Office (Eingangsrechnungen).
 * Column names are oriented toward manual import into Lexware creditor lists.
 */
class LexwareCsvExporter implements AccountingCsvExporter
{
    use SanitizesAccountingCsvCells;

    public function fileStem(): string
    {
        return 'lexware-eingangsrechnungen';
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     */
    public function toCsv(Collection $invoices): string
    {
        $out = fopen('php://memory', 'r+');

        try {
            fputcsv($out, [
                'Kreditor',
                'Rechnungsdatum',
                'Rechnungsnummer',
                'Fälligkeitsdatum',
                'Bruttobetrag',
                'Währung',
                'Buchungstext',
            ]);

            foreach ($invoices as $inv) {
                $gross = (string) $inv->amount;
                fputcsv($out, [
                    self::sanitizeCsvCell((string) ($inv->supplier_name ?? '')),
                    $inv->issued_at?->format('Y-m-d') ?? '',
                    self::sanitizeCsvCell((string) ($inv->invoice_number ?? '')),
                    $inv->due_at?->format('Y-m-d') ?? '',
                    $gross,
                    $inv->currency_code,
                    self::sanitizeCsvCell('Eingangsrechnung '.$inv->invoice_number),
                ]);
            }

            rewind($out);

            return stream_get_contents($out) ?: '';
        } finally {
            fclose($out);
        }
    }
}
