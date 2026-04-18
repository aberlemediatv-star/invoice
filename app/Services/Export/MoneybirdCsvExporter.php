<?php

namespace App\Services\Export;

use App\Models\Invoice;
use App\Services\Export\Concerns\SanitizesAccountingCsvCells;
use App\Services\Export\Contracts\AccountingCsvExporter;
use Illuminate\Support\Collection;

/**
 * Moneybird purchase-style row: negative amount = outgoing expense.
 *
 * @see https://www.moneybird.com/ (import from bank / CSV patterns)
 */
class MoneybirdCsvExporter implements AccountingCsvExporter
{
    use SanitizesAccountingCsvCells;

    public function fileStem(): string
    {
        return 'moneybird-purchases';
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     */
    public function toCsv(Collection $invoices): string
    {
        $out = fopen('php://memory', 'r+');

        try {
            fputcsv($out, ['Date', 'Description', 'Amount', 'Contact']);

            foreach ($invoices as $inv) {
                $amount = (float) $inv->amount;
                $signed = $amount > 0 ? -$amount : $amount;
                fputcsv($out, [
                    $inv->issued_at?->format('Y-m-d') ?? '',
                    self::sanitizeCsvCell(trim(($inv->supplier_name ?? '').' — '.($inv->invoice_number ?? ''))),
                    $signed,
                    self::sanitizeCsvCell((string) ($inv->supplier_name ?? '')),
                ]);
            }

            rewind($out);

            return stream_get_contents($out) ?: '';
        } finally {
            fclose($out);
        }
    }
}
