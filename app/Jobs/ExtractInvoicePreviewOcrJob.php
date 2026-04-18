<?php

namespace App\Jobs;

use App\Models\Invoice;
use App\Services\Invoices\PdfInvoiceTextExtractor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ExtractInvoicePreviewOcrJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 300;

    public function __construct(
        public string $token,
        public int $userId,
        public int $companyId,
        public int $invoiceId,
        public ?int $maxOcrPages,
    ) {}

    public static function cacheKeyForToken(string $token): string
    {
        return 'invoice_preview_ocr:'.$token;
    }

    public function handle(PdfInvoiceTextExtractor $extractor): void
    {
        $key = self::cacheKeyForToken($this->token);
        $ttl = (int) config('services.ocr.preview_cache_ttl', 600);

        try {
            $invoice = Invoice::query()
                ->where('company_id', $this->companyId)
                ->whereKey($this->invoiceId)
                ->first();

            if (! $invoice || ! $invoice->pdf_path) {
                Cache::put($key, [
                    'ready' => true,
                    'user_id' => $this->userId,
                    'company_id' => $this->companyId,
                    'invoice_id' => $this->invoiceId,
                    'text' => null,
                    'ocr_available' => $extractor->ocrAvailable(),
                    'error' => 'missing',
                ], $ttl);

                return;
            }

            $binary = Storage::disk('local')->get($invoice->pdf_path);
            if ($binary === null || $binary === '') {
                Cache::put($key, [
                    'ready' => true,
                    'user_id' => $this->userId,
                    'company_id' => $this->companyId,
                    'invoice_id' => $this->invoiceId,
                    'text' => null,
                    'ocr_available' => $extractor->ocrAvailable(),
                    'error' => 'missing',
                ], $ttl);

                return;
            }

            $text = $extractor->extractText($binary, false, $this->maxOcrPages);

            Cache::put($key, [
                'ready' => true,
                'user_id' => $this->userId,
                'company_id' => $this->companyId,
                'invoice_id' => $this->invoiceId,
                'text' => $text === null ? null : $text,
                'ocr_available' => $extractor->ocrAvailable(),
                'error' => null,
            ], $ttl);
        } catch (Throwable $e) {
            Log::error('ExtractInvoicePreviewOcrJob failed', [
                'invoice_id' => $this->invoiceId,
                'company_id' => $this->companyId,
                'exception' => $e,
            ]);

            Cache::put($key, [
                'ready' => true,
                'user_id' => $this->userId,
                'company_id' => $this->companyId,
                'invoice_id' => $this->invoiceId,
                'text' => null,
                'ocr_available' => $extractor->ocrAvailable(),
                'error' => 'failed',
            ], $ttl);
        }
    }
}
