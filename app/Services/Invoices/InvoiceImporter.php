<?php

namespace App\Services\Invoices;

use App\Data\CollectedInvoice;
use App\Enums\InvoiceDirection;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Portal;
use App\Services\Currency\InvoiceFxSnapshotService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class InvoiceImporter
{
    public function __construct(
        protected DuplicateDetector $duplicateDetector,
        protected InvoiceFxSnapshotService $fxSnapshot
    ) {}

    public function import(Portal $portal, CollectedInvoice $collected): Invoice
    {
        return $this->importForCompany($portal->company, $portal, $collected)
            ?? throw new \RuntimeException('Duplicate invoice detected (content hash or fuzzy match).');
    }

    /**
     * @return 'same_file'|'fuzzy_match'|null Null if the invoice can be imported without duplicate conflict
     */
    public function duplicateRejectReason(Company $company, CollectedInvoice $collected): ?string
    {
        $hash = hash('sha256', $collected->pdfBinary);

        if (Invoice::query()->where('company_id', $company->id)->where('content_hash', $hash)->exists()) {
            return 'same_file';
        }

        if ($this->duplicateDetector->findFuzzy($company, $collected)) {
            return 'fuzzy_match';
        }

        return null;
    }

    /**
     * @return Invoice|null Null when a file with the same SHA-256 already exists for the company
     */
    public function importForCompany(Company $company, ?Portal $portal, CollectedInvoice $collected): ?Invoice
    {
        $reject = $this->duplicateRejectReason($company, $collected);
        if ($reject !== null) {
            return null;
        }

        $rawExt = strtolower((string) ($collected->metadata['file_extension'] ?? 'pdf'));
        $isXmlImport = $rawExt === 'xml' || $collected->xmlBinary !== null;
        $primaryBinary = $isXmlImport && $collected->xmlBinary !== null
            ? $collected->xmlBinary
            : $collected->pdfBinary;
        $hash = hash('sha256', $primaryBinary);

        $disk = 'local';
        $dir = 'invoices/'.$company->id.'/'.now()->format('Y/m');
        $ext = preg_replace('/[^a-zA-Z0-9]/', '', $rawExt) ?: 'pdf';
        $allowedExt = ['pdf', 'xml', 'json', 'txt', 'csv', 'zip'];
        if (! in_array(strtolower($ext), $allowedExt, true)) {
            $ext = 'pdf';
        }
        $base = Str::slug($collected->invoiceNumber.'-'.now()->format('His')).'.'.$ext;
        $path = $dir.'/'.$base;

        Storage::disk($disk)->put($path, $primaryBinary);

        $direction = $portal?->invoice_direction instanceof InvoiceDirection
            ? $portal->invoice_direction
            : InvoiceDirection::Eingang;

        $issuedAt = CarbonImmutable::parse($collected->issuedAt->toDateString());
        $fx = $this->fxSnapshot->build($company, $collected->amount, $collected->currencyCode, $issuedAt);

        return Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => $portal?->id,
            'invoice_direction' => $direction,
            'supplier_name' => $collected->metadata['seller'] ?? null,
            'invoice_number' => $collected->invoiceNumber,
            'issued_at' => $issuedAt->toDateString(),
            'due_at' => isset($collected->metadata['due_at']) ? $collected->metadata['due_at'] : null,
            'amount' => $collected->amount,
            'currency_code' => $collected->currencyCode,
            'base_currency_code' => $fx['base_currency_code'],
            'base_amount' => $fx['base_amount'],
            'fx_rate' => $fx['fx_rate'],
            'fx_rate_date' => $fx['fx_rate_date'],
            'status' => 'received',
            'einvoice_format' => $collected->einvoiceFormat?->value,
            'content_hash' => $hash,
            'pdf_path' => $isXmlImport ? null : $path,
            'xml_path' => $isXmlImport ? $path : null,
            'metadata' => $collected->metadata,
        ]);
    }
}
