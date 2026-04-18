<?php

namespace App\Services\Export;

use App\Models\Invoice;
use App\Services\Export\Concerns\SanitizesAccountingCsvCells;
use App\Services\Export\Contracts\AccountingCsvExporter;
use Illuminate\Support\Collection;

/** Wide compatibility: Excel, Google Sheets, OpenOffice, custom importers. */
class UniversalAccountingCsvExporter implements AccountingCsvExporter
{
    use SanitizesAccountingCsvCells;

    public function fileStem(): string
    {
        return 'invoices-universal';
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
                'InvoiceNumber',
                'InvoiceDate',
                'DueDate',
                'PaidDate',
                'Amount',
                'Currency',
                'PaymentStatus',
                'PdfRelativePath',
            ]);

            foreach ($invoices as $inv) {
                fputcsv($out, [
                    self::sanitizeCsvCell((string) ($inv->supplier_name ?? '')),
                    self::sanitizeCsvCell((string) ($inv->invoice_number ?? '')),
                    $inv->issued_at?->format('Y-m-d') ?? '',
                    $inv->due_at?->format('Y-m-d') ?? '',
                    $inv->paid_at?->format('Y-m-d') ?? '',
                    $inv->amount,
                    $inv->currency_code,
                    $inv->payment_status,
                    self::sanitizeCsvCell((string) ($inv->pdf_path ?? '')),
                ]);
            }

            rewind($out);

            return stream_get_contents($out) ?: '';
        } finally {
            fclose($out);
        }
    }
}
