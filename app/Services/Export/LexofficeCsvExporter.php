<?php

namespace App\Services\Export;

use App\Models\Invoice;
use App\Services\Export\Concerns\SanitizesAccountingCsvCells;
use App\Services\Export\Contracts\AccountingCsvExporter;
use Illuminate\Support\Collection;

/**
 * lexoffice / DATEV Unternehmen Online–friendly flat list (gross = amount, VAT 0 unless metadata).
 */
class LexofficeCsvExporter implements AccountingCsvExporter
{
    use SanitizesAccountingCsvCells;

    public function fileStem(): string
    {
        return 'lexoffice';
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     */
    public function toCsv(Collection $invoices): string
    {
        $out = fopen('php://memory', 'r+');

        try {
            fputcsv($out, [
                'Lieferant',
                'Belegdatum',
                'Belegnummer',
                'Buchungstext',
                'Brutto',
                'MwSt_Betrag',
                'Netto',
                'Waehrung',
            ]);

            foreach ($invoices as $inv) {
                $gross = (string) $inv->amount;
                $vat = '0';
                $net = $gross;
                fputcsv($out, [
                    self::sanitizeCsvCell((string) ($inv->supplier_name ?? '')),
                    $inv->issued_at?->format('Y-m-d') ?? '',
                    self::sanitizeCsvCell((string) ($inv->invoice_number ?? '')),
                    self::sanitizeCsvCell('Lieferantenrechnung '.$inv->invoice_number),
                    $gross,
                    $vat,
                    $net,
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
