<?php

namespace App\Jobs;

use App\Data\CollectedInvoice;
use App\Models\Company;
use App\Services\EInvoice\EInvoiceAnalysisResult;
use App\Services\EInvoice\EInvoiceAnalyzer;
use App\Services\Invoices\InvoiceImporter;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProcessUploadedInvoiceJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 60, 300];

    public function __construct(
        public int $companyId,
        public string $disk,
        public string $path
    ) {}

    public function handle(InvoiceImporter $importer, EInvoiceAnalyzer $analyzer): void
    {
        $company = Company::query()->with('baseCurrency')->findOrFail($this->companyId);

        if (! Storage::disk($this->disk)->exists($this->path)) {
            Log::warning('Uploaded invoice file missing', ['path' => $this->path]);

            return;
        }

        try {
            $binary = Storage::disk($this->disk)->get($this->path);
            $basename = basename($this->path);
            $ext = strtolower(pathinfo($basename, PATHINFO_EXTENSION));
            if (! in_array($ext, ['pdf', 'xml'], true)) {
                Log::warning('Upload skipped (unsupported extension)', [
                    'company_id' => $company->id,
                    'path' => $this->path,
                    'extension' => $ext,
                ]);

                return;
            }

            $result = $this->analyzeForUpload($analyzer, $binary, $ext);
            $invoiceNumber = $result->invoiceNumber
                ?: Str::slug(pathinfo($basename, PATHINFO_FILENAME))
                ?: 'upload-'.now()->timestamp;
            $issued = $result->issueDate
                ? CarbonImmutable::parse($result->issueDate)
                : CarbonImmutable::now();
            $currency = $result->currency ?: ($company->baseCurrency?->code ?? 'EUR');
            if (strlen((string) $currency) !== 3) {
                $currency = $company->baseCurrency?->code ?? 'EUR';
            }

            $collected = new CollectedInvoice(
                externalReference: 'upload:'.$basename,
                invoiceNumber: $invoiceNumber,
                issuedAt: $issued,
                amount: $result->amount,
                currencyCode: $currency,
                pdfBinary: $binary,
                xmlBinary: $ext === 'xml' ? $binary : null,
                einvoiceFormat: $result->format,
                metadata: array_merge($result->meta, [
                    'source' => 'upload',
                    'original_name' => $basename,
                    'file_extension' => $ext,
                    'seller' => $result->sellerName,
                ]),
            );

            $invoice = $importer->importForCompany($company, null, $collected);

            if ($invoice === null) {
                Log::info('Upload skipped (duplicate)', ['company_id' => $company->id, 'path' => $this->path]);
            }
        } catch (\Throwable $e) {
            Log::error('ProcessUploadedInvoiceJob failed', [
                'company_id' => $this->companyId,
                'path' => $this->path,
                'exception' => $e,
            ]);

            throw $e;
        }

        if (Storage::disk($this->disk)->exists($this->path)) {
            Storage::disk($this->disk)->delete($this->path);
        }
    }

    private function analyzeForUpload(EInvoiceAnalyzer $analyzer, string $binary, string $ext): EInvoiceAnalysisResult
    {
        try {
            if ($ext === 'xml') {
                return $analyzer->analyzeXmlBinary($binary);
            }

            return $analyzer->analyzePdfBinary($binary);
        } catch (\Throwable $e) {
            return new EInvoiceAnalysisResult(
                recognized: false,
                meta: ['error' => $e->getMessage()],
            );
        }
    }
}
