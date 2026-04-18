<?php

namespace App\Livewire\Invoices;

use App\Jobs\ProcessUploadedInvoiceJob;
use App\Models\Company;
use App\Services\EInvoice\EInvoiceAnalyzer;
use App\Services\Invoices\CompanyFromInvoiceMatcher;
use App\Services\Invoices\PdfInvoiceTextExtractor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class Upload extends Component
{
    use WithFileUploads;

    public $file;

    public function save(
        PdfInvoiceTextExtractor $pdfTextExtractor,
        EInvoiceAnalyzer $einvoiceAnalyzer,
        CompanyFromInvoiceMatcher $companyMatcher,
    ): void {
        $user = auth()->user();

        try {
            // Extension-based: avoids rejecting valid files reported as application/octet-stream by the browser.
            $this->validate([
                'file' => ['required', File::types([])->extensions(['pdf', 'xml'])->max(15360)],
            ]);
        } catch (ValidationException $e) {
            Log::notice('Invoice upload validation failed', [
                'user_id' => $user->id,
                'company_id' => $user->current_company_id,
                'errors' => $e->errors(),
            ]);

            throw $e;
        }

        $binary = $this->file->getContent();
        $ext = strtolower(pathinfo((string) $this->file->getClientOriginalName(), PATHINFO_EXTENSION));

        $matchedCompany = null;
        try {
            $text = null;
            if ($ext === 'pdf') {
                // Keep upload snappy: use only embedded text-layer for company auto-detection.
                // OCR remains available in split preview / manual compose flows.
                $text = $pdfTextExtractor->extractTextLayerOnly($binary);
            } elseif ($ext === 'xml') {
                $analysis = $einvoiceAnalyzer->analyzeXmlBinary($binary);
                $text = trim(implode(' ', array_filter([
                    $analysis->sellerName,
                    $analysis->invoiceNumber,
                    $analysis->currency,
                ], fn (?string $v): bool => $v !== null && $v !== '')));
                if ($text === '') {
                    $plainXml = trim(preg_replace('/\s+/', ' ', strip_tags($binary)) ?? '');
                    $text = $plainXml !== '' ? $plainXml : null;
                }
            }
            $matchedCompany = $companyMatcher->matchCompany($text, $user->companies()->get());
            if ($matchedCompany instanceof Company) {
                if ((int) $user->current_company_id !== (int) $matchedCompany->id) {
                    Log::info('Invoice upload: switching current company from PDF text match', [
                        'user_id' => $user->id,
                        'from_company_id' => $user->current_company_id,
                        'to_company_id' => $matchedCompany->id,
                    ]);
                    $user->switchToCompany($matchedCompany);
                }
                $user = $user->fresh();
            }
        } catch (Throwable $e) {
            Log::notice('Invoice upload: company detection from PDF skipped', [
                'message' => $e->getMessage(),
            ]);
        }

        $companyId = $user->current_company_id;
        if (! $companyId) {
            Log::warning('Invoice upload rejected: no current company (select one under Companies, or ensure the PDF contains a known company name)', [
                'user_id' => $user->id,
            ]);
            $this->addError('file', __('Select a company first (Companies).'));

            return;
        }

        try {
            $path = $this->file->store('uploads/'.$companyId, 'local');
        } catch (Throwable $e) {
            Log::error('Invoice upload file store failed', [
                'user_id' => $user->id,
                'company_id' => $companyId,
                'exception' => $e,
            ]);

            throw $e;
        }

        ProcessUploadedInvoiceJob::dispatch($companyId, 'local', $path);

        $this->reset('file');

        if ($matchedCompany !== null) {
            session()->flash('status', __('Invoice queued for :company (company name detected in uploaded file).', [
                'company' => $matchedCompany->name,
            ]));
        } else {
            session()->flash('status', __('File queued for import.'));
        }
    }

    public function render(): View
    {
        return view('livewire.invoices.upload');
    }
}
