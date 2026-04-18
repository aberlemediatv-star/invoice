<?php

namespace App\Services\CloudImport;

use App\Data\CollectedInvoice;
use App\Models\Company;
use App\Models\Invoice;
use App\Services\EInvoice\EInvoiceAnalysisResult;
use App\Services\EInvoice\EInvoiceAnalyzer;
use App\Services\Invoices\InvoiceImporter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Throwable;

class CloudImportIngestor
{
    public function __construct(
        protected EInvoiceAnalyzer $analyzer,
        protected InvoiceImporter $importer
    ) {}

    public function ingestFromBytes(Company $company, string $binary, string $filename): ?Invoice
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (! in_array($ext, ['pdf', 'xml'], true)) {
            return null;
        }

        if ($ext === 'pdf') {
            $result = $this->analyzer->analyzePdfBinary($binary);
            if (! $result->recognized) {
                $slug = Str::slug(pathinfo($filename, PATHINFO_FILENAME)) ?: 'invoice';
                $result = new EInvoiceAnalysisResult(
                    recognized: false,
                    format: null,
                    invoiceNumber: $slug,
                    issueDate: now()->toDateString(),
                    currency: 'EUR',
                    amount: null,
                    sellerName: null,
                );
            }
        } else {
            $result = $this->safeXmlAnalyze($binary);
            if ($result === null) {
                return null;
            }
        }

        $invoiceNumber = $result->invoiceNumber
            ?: Str::slug(pathinfo($filename, PATHINFO_FILENAME))
            ?: 'import-'.now()->format('His');

        $issued = $result->issueDate
            ? CarbonImmutable::parse($result->issueDate)
            : CarbonImmutable::now();

        $currency = $result->currency ?: 'EUR';
        if (strlen($currency) !== 3) {
            $currency = 'EUR';
        }

        $meta = array_merge($result->meta, [
            'import_source' => 'cloud',
            'original_filename' => $filename,
            'file_extension' => $ext,
        ]);

        $collected = new CollectedInvoice(
            externalReference: $filename,
            invoiceNumber: $invoiceNumber,
            issuedAt: $issued,
            amount: $result->amount,
            currencyCode: $currency,
            pdfBinary: $binary,
            xmlBinary: $ext === 'xml' ? $binary : null,
            einvoiceFormat: $result->format,
            metadata: array_merge($meta, [
                'seller' => $result->sellerName,
            ]),
        );

        return $this->importer->importForCompany($company, null, $collected);
    }

    protected function safeXmlAnalyze(string $binary): ?EInvoiceAnalysisResult
    {
        try {
            return $this->analyzer->analyzeXmlBinary($binary);
        } catch (Throwable) {
            return null;
        }
    }
}
