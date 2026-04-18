<?php

namespace App\Livewire\Invoices;

use App\Data\CollectedInvoice;
use App\Enums\InvoiceDirection;
use App\Jobs\ExtractInvoicePreviewOcrJob;
use App\Models\Company;
use App\Models\Invoice;
use App\Services\Invoices\InvoiceImporter;
use App\Services\Invoices\InvoiceTextFieldGuesser;
use App\Services\Invoices\PdfInvoiceTextExtractor;
use App\Services\Pdf\PdfPageSplitService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    public ?string $from = null;

    public ?string $to = null;

    /** '', unpaid, overdue, due_soon — query string `payment` (GetMyInvoices-style filters). */
    #[Url(as: 'payment', except: '')]
    public string $payment_focus = '';

    /** @var list<int> */
    public array $selectedInvoiceIds = [];

    /** list | split | month (calendar + month tiles) */
    public string $layout = 'list';

    public int $calendar_year = 0;

    public int $calendar_month = 1;

    /** Selected calendar day (Y-m-d) for detail list; null = none. */
    public ?string $calendar_selected_day = null;

    /** Page ranges for PDF split, e.g. "1-1,2-3,5" */
    public string $pdf_split_ranges = '';

    public ?int $previewId = null;

    public bool $showOcrResult = false;

    public string $ocrText = '';

    public int $preview_pdf_page = 1;

    public int $preview_pdf_zoom = 100;

    public bool $ocr_first_page_only = false;

    /** When set, a preview OCR job is in flight (poll until cleared). */
    public ?string $ocr_poll_token = null;

    public ?int $editingId = null;

    public string $edit_supplier_name = '';

    public string $edit_invoice_number = '';

    public string $edit_issued_at = '';

    public string $edit_amount = '';

    public string $edit_currency_code = '';

    public string $edit_invoice_direction = '';

    public string $edit_due_at = '';

    public string $edit_payment_status = '';

    public string $edit_paid_at = '';

    public bool $showComposer = false;

    public string $composer_supplier_name = '';

    public string $composer_invoice_number = '';

    public string $composer_issued_at = '';

    public string $composer_amount = '';

    public string $composer_currency_code = 'EUR';

    public string $composer_due_at = '';

    public string $composer_invoice_direction = 'eingang';

    public $composer_pdf = null;

    public string $composer_pasted_text = '';

    public bool $composer_force_ocr = false;

    public function mount(): void
    {
        if ($this->calendar_year < 2000) {
            $this->calendar_year = (int) now()->year;
        }
        if ($this->calendar_month < 1 || $this->calendar_month > 12) {
            $this->calendar_month = (int) now()->month;
        }
    }

    public function updatedPreviewPdfPage(mixed $value): void
    {
        $n = max(1, min(999, (int) $value));
        if ((int) $value !== $n) {
            $this->preview_pdf_page = $n;
        }
    }

    public function updatedPreviewPdfZoom(mixed $value): void
    {
        $n = max(50, min(200, (int) $value));
        if ((int) $value !== $n) {
            $this->preview_pdf_zoom = $n;
        }
    }

    public function updatingFrom(): void
    {
        $this->resetPage();
        $this->selectedInvoiceIds = [];
    }

    public function updatingTo(): void
    {
        $this->resetPage();
        $this->selectedInvoiceIds = [];
    }

    public function updatingPaymentFocus(): void
    {
        $this->resetPage();
        $this->selectedInvoiceIds = [];
    }

    public function clearInvoiceSelection(): void
    {
        $this->selectedInvoiceIds = [];
    }

    /**
     * @param  list<int|string>  $ids
     */
    public function selectCurrentPageOnly(array $ids): void
    {
        $this->selectedInvoiceIds = array_values(array_unique(array_map(intval(...), $ids)));
    }

    public function markInvoicePaid(int $id): void
    {
        $this->applyMarkPaid([$id]);
    }

    public function markInvoiceUnpaid(int $id): void
    {
        $companyId = auth()->user()->current_company_id;
        if (! $companyId) {
            return;
        }

        Invoice::query()
            ->where('company_id', $companyId)
            ->where('id', $id)
            ->where('payment_status', 'paid')
            ->update([
                'payment_status' => 'unpaid',
                'paid_at' => null,
            ]);

        session()->flash('status', __('Invoice marked as unpaid.'));
    }

    public function bulkMarkPaid(): void
    {
        $this->applyMarkPaid($this->selectedInvoiceIds);
    }

    /**
     * @param  list<int|string>  $ids
     */
    private function applyMarkPaid(array $ids): void
    {
        $ids = array_values(array_filter(array_map(intval(...), $ids)));
        if ($ids === []) {
            return;
        }

        $companyId = auth()->user()->current_company_id;
        if (! $companyId) {
            return;
        }

        $n = Invoice::query()
            ->where('company_id', $companyId)
            ->whereIn('id', $ids)
            ->where(function ($q): void {
                $q->whereNull('payment_status')->orWhere('payment_status', '!=', 'paid');
            })
            ->update([
                'payment_status' => 'paid',
                'paid_at' => now(),
            ]);

        $this->selectedInvoiceIds = [];

        if ($n > 0) {
            session()->flash('status', $n === 1
                ? __('One invoice marked as paid.')
                : __(':count invoices marked as paid.', ['count' => $n]));
        }
    }

    public function updatedLayout(): void
    {
        if ($this->layout === 'list' || $this->layout === 'month') {
            $this->previewId = null;
        }
        if ($this->layout === 'month') {
            $this->calendar_selected_day = null;
        }
    }

    public function goPrevMonth(): void
    {
        $d = Carbon::create($this->calendar_year, $this->calendar_month, 1)->subMonth();
        $this->calendar_year = (int) $d->year;
        $this->calendar_month = (int) $d->month;
        $this->calendar_selected_day = null;
    }

    public function goNextMonth(): void
    {
        $d = Carbon::create($this->calendar_year, $this->calendar_month, 1)->addMonth();
        $this->calendar_year = (int) $d->year;
        $this->calendar_month = (int) $d->month;
        $this->calendar_selected_day = null;
    }

    public function jumpToMonth(int $month): void
    {
        $this->calendar_month = max(1, min(12, $month));
        $this->calendar_selected_day = null;
    }

    public function selectCalendarDay(string $ymd): void
    {
        if ($this->calendar_selected_day === $ymd) {
            $this->calendar_selected_day = null;
        } else {
            $this->calendar_selected_day = $ymd;
        }
    }

    public function updatedCalendarYear(): void
    {
        $this->calendar_year = max(2000, min(2100, $this->calendar_year));
        $this->calendar_selected_day = null;
    }

    public function updatedCalendarMonth(): void
    {
        $this->calendar_month = max(1, min(12, $this->calendar_month));
        $this->calendar_selected_day = null;
    }

    public function splitPreviewPdfIntoNewInvoices(InvoiceImporter $importer, PdfPageSplitService $split): void
    {
        $this->resetErrorBag('pdf_split');

        $companyId = auth()->user()->current_company_id;
        if (! $companyId || ! $this->previewId) {
            return;
        }

        if (! $split->qpdfAvailable()) {
            $this->addError('pdf_split', __('Install qpdf on the server to split PDFs (e.g. brew install qpdf).'));

            return;
        }

        $invoice = Invoice::query()
            ->where('company_id', $companyId)
            ->whereKey($this->previewId)
            ->first();

        if (! $invoice || ! $invoice->pdf_path) {
            $this->addError('pdf_split', __('No PDF stored for this invoice.'));

            return;
        }

        $binary = Storage::disk('local')->get($invoice->pdf_path);
        if ($binary === null || $binary === '') {
            $this->addError('pdf_split', __('PDF file not found on disk.'));

            return;
        }

        $ranges = $split->parseRanges($this->pdf_split_ranges);
        if ($ranges === []) {
            $this->addError('pdf_split', __('Enter at least one page range (e.g. 1-1 or 1-2,4-5).'));

            return;
        }

        if (count($ranges) > 12) {
            $this->addError('pdf_split', __('Too many ranges (maximum 12).'));

            return;
        }

        $pages = $split->pageCount($binary);
        if ($pages < 1) {
            $this->addError('pdf_split', __('Could not read this PDF.'));

            return;
        }

        foreach ($ranges as [$from, $to]) {
            if ($to > $pages || $from > $pages) {
                $this->addError('pdf_split', __('Invalid range: pages :from–:to (PDF has :pages pages).', [
                    'from' => $from,
                    'to' => $to,
                    'pages' => $pages,
                ]));

                return;
            }
        }

        $company = Company::query()->with('baseCurrency')->findOrFail($companyId);
        $created = 0;

        foreach ($ranges as [$from, $to]) {
            $part = $split->extractRange($binary, $from, $to);
            if ($part === null || strlen($part) < 50) {
                $this->addError('pdf_split', __('Split failed for pages :from–:to.', ['from' => $from, 'to' => $to]));

                return;
            }

            $suffix = '-p'.$from.'-'.$to;
            $base = mb_substr($invoice->invoice_number, 0, max(1, 120 - mb_strlen($suffix)));
            $number = $base.$suffix;

            $collected = new CollectedInvoice(
                externalReference: 'pdf_split:'.$invoice->id.':'.$from.'-'.$to,
                invoiceNumber: $number,
                issuedAt: CarbonImmutable::parse($invoice->issued_at->format('Y-m-d')),
                amount: null,
                currencyCode: $invoice->currency_code,
                pdfBinary: $part,
                metadata: [
                    'source' => 'pdf_split',
                    'split_from_invoice_id' => $invoice->id,
                    'split_pages' => $from.'-'.$to,
                    'seller' => $invoice->supplier_name,
                ],
            );

            $new = $importer->importForCompany($company, null, $collected);
            if ($new !== null) {
                $created++;
            }
        }

        if ($created === 0) {
            $this->addError('pdf_split', __('No new invoices created (duplicates or import blocked).'));

            return;
        }

        $this->pdf_split_ranges = '';
        $this->resetPage();
        session()->flash('status', $created === 1
            ? __('One new invoice created from PDF split.')
            : __(':count new invoices created from PDF split.', ['count' => $created]));
    }

    private function applyPaymentFocus(Builder $query): void
    {
        $query
            ->when($this->payment_focus === 'unpaid', function ($q): void {
                $q->where(function ($q2): void {
                    $q2->where('payment_status', 'unpaid')->orWhereNull('payment_status');
                });
            })
            ->when($this->payment_focus === 'overdue', function ($q): void {
                $today = now()->toDateString();
                $q->where(function ($q2): void {
                    $q2->where('payment_status', 'unpaid')->orWhereNull('payment_status');
                })
                    ->whereNotNull('due_at')
                    ->whereDate('due_at', '<', $today);
            })
            ->when($this->payment_focus === 'due_soon', function ($q): void {
                $today = now()->toDateString();
                $end = now()->addDays(14)->toDateString();
                $q->where(function ($q2): void {
                    $q2->where('payment_status', 'unpaid')->orWhereNull('payment_status');
                })
                    ->whereNotNull('due_at')
                    ->whereDate('due_at', '>=', $today)
                    ->whereDate('due_at', '<=', $end);
            });
    }

    private function applyListDateFilters(Builder $query): void
    {
        $query
            ->when($this->from, fn ($q) => $q->whereDate('issued_at', '>=', $this->from))
            ->when($this->to, fn ($q) => $q->whereDate('issued_at', '<=', $this->to));
    }

    private function filteredInvoiceQuery(int $companyId): Builder
    {
        $query = Invoice::query()->where('company_id', $companyId);
        $this->applyListDateFilters($query);
        $this->applyPaymentFocus($query);

        return $query;
    }

    /**
     * @return list<array{month: int, label: string, count: int, total: float}>
     */
    private function calendarYearTiles(int $companyId): array
    {
        $yearStart = Carbon::create($this->calendar_year, 1, 1)->startOfDay()->toDateString();
        $yearEnd = Carbon::create($this->calendar_year, 12, 31)->toDateString();

        $driver = Invoice::query()->getConnection()->getDriverName();
        $monthExpr = $driver === 'sqlite'
            ? "CAST(strftime('%m', issued_at) AS INTEGER)"
            : 'MONTH(issued_at)';

        $aggregated = $this->filteredInvoiceQuery($companyId)
            ->whereDate('issued_at', '>=', $yearStart)
            ->whereDate('issued_at', '<=', $yearEnd)
            ->selectRaw("{$monthExpr} as m, COUNT(*) as cnt, COALESCE(SUM(amount), 0) as total")
            ->groupByRaw($monthExpr)
            ->get()
            ->keyBy('m');

        $tiles = [];
        for ($m = 1; $m <= 12; $m++) {
            $row = $aggregated->get($m);
            $tiles[] = [
                'month' => $m,
                'label' => Carbon::create($this->calendar_year, $m, 1)->locale(app()->getLocale())->isoFormat('MMM'),
                'count' => $row ? (int) $row->cnt : 0,
                'total' => $row ? (float) $row->total : 0,
            ];
        }

        return $tiles;
    }

    /**
     * @return list<list<array{ymd: string|null, day: int|null, count: int, in_month: bool}>>
     */
    private function calendarWeeksForMonth(int $companyId): array
    {
        $monthStart = Carbon::create($this->calendar_year, $this->calendar_month, 1);
        $monthEnd = $monthStart->copy()->endOfMonth();

        $byDay = [];
        foreach ($this->filteredInvoiceQuery($companyId)
            ->whereDate('issued_at', '>=', $monthStart->toDateString())
            ->whereDate('issued_at', '<=', $monthEnd->toDateString())
            ->orderBy('issued_at')
            ->cursor() as $inv) {
            $ymd = $inv->issued_at->format('Y-m-d');
            $byDay[$ymd] = ($byDay[$ymd] ?? 0) + 1;
        }

        $pad = $monthStart->dayOfWeekIso - 1;
        $cells = [];
        for ($i = 0; $i < $pad; $i++) {
            $cells[] = ['ymd' => null, 'day' => null, 'count' => 0, 'in_month' => false];
        }
        $daysInMonth = (int) $monthStart->daysInMonth;
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $ymd = sprintf('%04d-%02d-%02d', $this->calendar_year, $this->calendar_month, $d);
            $cells[] = [
                'ymd' => $ymd,
                'day' => $d,
                'count' => (int) ($byDay[$ymd] ?? 0),
                'in_month' => true,
            ];
        }
        while (count($cells) % 7 !== 0) {
            $cells[] = ['ymd' => null, 'day' => null, 'count' => 0, 'in_month' => false];
        }

        return array_chunk($cells, 7);
    }

    public function selectPreview(int $id): void
    {
        if ($this->previewId !== null && (int) $this->previewId !== (int) $id) {
            $this->ocr_poll_token = null;
        }
        $this->previewId = $id;
        $this->showOcrResult = false;
        $this->ocrText = '';
        $this->preview_pdf_page = 1;
        $this->preview_pdf_zoom = 100;
        $this->ocr_first_page_only = false;
        $this->startEditing($id);
    }

    public function runOcrOnPreview(InvoiceTextFieldGuesser $guesser): void
    {
        $this->resetErrorBag('ocr');

        if ($this->ocr_poll_token !== null) {
            $this->addError('ocr', __('OCR is still running. Wait for it to finish.'));

            return;
        }

        $companyId = auth()->user()->current_company_id;
        if (! $companyId || ! $this->previewId) {
            return;
        }

        $invoice = Invoice::query()
            ->where('company_id', $companyId)
            ->whereKey($this->previewId)
            ->first();

        if (! $invoice || ! $invoice->pdf_path) {
            $this->addError('ocr', __('No PDF stored for this invoice.'));

            return;
        }

        $token = (string) Str::uuid();
        $this->ocr_poll_token = $token;
        $this->showOcrResult = false;
        $this->ocrText = '';

        $key = ExtractInvoicePreviewOcrJob::cacheKeyForToken($token);
        $ttl = (int) config('services.ocr.preview_cache_ttl', 600);
        Cache::put($key, [
            'ready' => false,
            'user_id' => (int) auth()->id(),
            'company_id' => (int) $companyId,
            'invoice_id' => (int) $invoice->id,
            'text' => null,
            'ocr_available' => null,
            'error' => null,
        ], $ttl);

        ExtractInvoicePreviewOcrJob::dispatch(
            token: $token,
            userId: (int) auth()->id(),
            companyId: (int) $companyId,
            invoiceId: (int) $invoice->id,
            maxOcrPages: $this->ocr_first_page_only ? 1 : null,
        );

        $this->pollOcrPreviewResult($guesser);
    }

    public function pollOcrPreviewResult(InvoiceTextFieldGuesser $guesser): void
    {
        if ($this->ocr_poll_token === null) {
            return;
        }

        $key = ExtractInvoicePreviewOcrJob::cacheKeyForToken($this->ocr_poll_token);
        $payload = Cache::get($key);

        if ($payload === null) {
            $this->ocr_poll_token = null;
            $this->addError('ocr', __('OCR result expired. Run OCR again.'));

            return;
        }

        if (! ($payload['ready'] ?? false)) {
            return;
        }

        $token = $this->ocr_poll_token;
        $this->ocr_poll_token = null;
        Cache::forget($key);

        $user = auth()->user();
        if (! $user
            || (int) $user->id !== (int) ($payload['user_id'] ?? 0)
            || (int) ($user->current_company_id ?? 0) !== (int) ($payload['company_id'] ?? 0)) {
            $this->addError('ocr', __('OCR could not be applied. Try again.'));

            return;
        }

        if ((int) $this->previewId !== (int) ($payload['invoice_id'] ?? 0)) {
            $this->addError('ocr', __('Preview changed while OCR was running. Run OCR again.'));

            return;
        }

        $invoice = Invoice::query()
            ->where('company_id', $user->current_company_id)
            ->whereKey($this->previewId)
            ->first();

        if (! $invoice) {
            return;
        }

        if (($payload['error'] ?? null) === 'failed') {
            $this->addError('ocr', __('OCR failed unexpectedly. Please try again.'));

            return;
        }

        if (($payload['error'] ?? null) === 'missing') {
            $this->addError('ocr', __('PDF file not found on disk.'));

            return;
        }

        $text = $payload['text'] ?? null;
        $ocrAvailable = (bool) ($payload['ocr_available'] ?? false);

        if ($text === null || $text === '') {
            $this->ocrText = '';
            $this->showOcrResult = true;

            if ($ocrAvailable) {
                $this->addError('ocr', __('OCR ran but found no readable text. The scan quality may be too low.'));
            } else {
                $this->addError('ocr', __('No text layer in PDF. Install Tesseract + pdftoppm for OCR, or paste text manually below.'));
            }

            return;
        }

        $this->ocrText = $text;
        $this->showOcrResult = true;

        $guess = $guesser->guess($text);

        $changed = false;
        if (! empty($guess['supplier_name']) && ($invoice->supplier_name === null || $invoice->supplier_name === '')) {
            $invoice->supplier_name = $guess['supplier_name'];
            $changed = true;
        }
        if (! empty($guess['invoice_number']) && $this->looksLikeHash($invoice->invoice_number)) {
            $invoice->invoice_number = $guess['invoice_number'];
            $changed = true;
        }
        if (isset($guess['amount']) && $guess['amount'] !== null && $invoice->amount === null) {
            $invoice->amount = $guess['amount'];
            $changed = true;
        }
        if (! empty($guess['currency_code']) && $invoice->currency_code === 'EUR' && $guess['currency_code'] !== 'EUR') {
            $invoice->currency_code = $guess['currency_code'];
            $changed = true;
        }

        if ($changed) {
            $invoice->save();
            $this->startEditing($invoice->id);
            session()->flash('status', __('Fields updated from PDF text.'));
        }
    }

    private function looksLikeHash(string $value): bool
    {
        return strlen($value) > 30 && preg_match('/^[A-Za-z0-9+\/=]+$/', $value);
    }

    public function startEditing(int $id): void
    {
        $companyId = auth()->user()->current_company_id;
        $invoice = Invoice::query()
            ->where('company_id', $companyId)
            ->whereKey($id)
            ->first();

        if (! $invoice) {
            return;
        }

        $this->editingId = $id;
        $this->edit_supplier_name = $invoice->supplier_name ?? '';
        $this->edit_invoice_number = $invoice->invoice_number ?? '';
        $this->edit_issued_at = $invoice->issued_at?->format('Y-m-d') ?? '';
        $this->edit_due_at = $invoice->due_at?->format('Y-m-d') ?? '';
        $this->edit_amount = $invoice->amount !== null ? (string) $invoice->amount : '';
        $this->edit_currency_code = $invoice->currency_code ?? 'EUR';
        $this->edit_invoice_direction = $invoice->invoice_direction?->value ?? InvoiceDirection::Eingang->value;
        $this->edit_payment_status = $invoice->payment_status ?? 'unpaid';
        $this->edit_paid_at = $invoice->paid_at?->format('Y-m-d') ?? '';
    }

    public function cancelEditing(): void
    {
        $this->editingId = null;
    }

    public function saveEditing(): void
    {
        $companyId = auth()->user()->current_company_id;
        if (! $companyId || ! $this->editingId) {
            return;
        }

        $this->validate(
            [
                'edit_invoice_number' => [
                    'required',
                    'string',
                    'max:128',
                    Rule::unique('invoices', 'invoice_number')
                        ->where(fn ($q) => $q->where('company_id', $companyId)->whereDate('issued_at', $this->edit_issued_at))
                        ->ignore($this->editingId),
                ],
                'edit_issued_at' => ['required', 'date'],
                'edit_due_at' => ['nullable', 'date'],
                'edit_currency_code' => ['required', 'string', 'size:3'],
                'edit_amount' => ['nullable', 'string', 'max:32'],
                'edit_supplier_name' => ['nullable', 'string', 'max:255'],
                'edit_invoice_direction' => ['required', Rule::enum(InvoiceDirection::class)],
                'edit_payment_status' => ['required', 'string', 'in:unpaid,paid'],
                'edit_paid_at' => ['nullable', 'date'],
            ],
            [
                'edit_invoice_number.unique' => __('Another invoice already uses this number and issue date for your company.'),
            ],
        );

        $invoice = Invoice::query()
            ->where('company_id', $companyId)
            ->whereKey($this->editingId)
            ->first();

        if (! $invoice) {
            return;
        }

        $paidAt = null;
        if ($this->edit_payment_status === 'paid') {
            $paidAt = $this->edit_paid_at !== '' ? $this->edit_paid_at : now();
        }

        $invoice->update([
            'supplier_name' => $this->edit_supplier_name !== '' ? $this->edit_supplier_name : null,
            'invoice_number' => $this->edit_invoice_number,
            'issued_at' => $this->edit_issued_at,
            'due_at' => $this->edit_due_at !== '' ? $this->edit_due_at : null,
            'amount' => $this->parseManualAmount($this->edit_amount),
            'currency_code' => strtoupper($this->edit_currency_code),
            'invoice_direction' => InvoiceDirection::from($this->edit_invoice_direction),
            'payment_status' => $this->edit_payment_status,
            'paid_at' => $paidAt,
        ]);

        $savedId = $this->editingId;
        $this->editingId = null;

        if ($this->layout === 'split' && $this->previewId === $savedId) {
            $this->startEditing($savedId);
        }

        session()->flash('status', __('Invoice updated.'));
    }

    public function deleteInvoice(int $id): void
    {
        $companyId = auth()->user()->current_company_id;
        if (! $companyId) {
            return;
        }

        $invoice = Invoice::query()
            ->where('company_id', $companyId)
            ->whereKey($id)
            ->first();

        if (! $invoice) {
            return;
        }

        if ($invoice->pdf_path) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete($invoice->pdf_path);
        }

        $invoice->delete();

        if ($this->previewId === $id) {
            $this->previewId = null;
        }
        if ($this->editingId === $id) {
            $this->editingId = null;
        }

        session()->flash('status', __('Invoice deleted.'));
    }

    public function openComposer(): void
    {
        $this->resetComposerForm();
        $this->showComposer = true;
    }

    public function closeComposer(): void
    {
        $this->showComposer = false;
        $this->resetComposerForm();
    }

    protected function resetComposerForm(): void
    {
        $company = auth()->user()?->current_company_id
            ? Company::query()->with('baseCurrency')->find(auth()->user()->current_company_id)
            : null;
        $cc = $company?->baseCurrency?->code ?? 'EUR';

        $this->composer_supplier_name = '';
        $this->composer_invoice_number = '';
        $this->composer_issued_at = now()->format('Y-m-d');
        $this->composer_due_at = '';
        $this->composer_amount = '';
        $this->composer_currency_code = $cc;
        $this->composer_invoice_direction = InvoiceDirection::Eingang->value;
        $this->composer_pdf = null;
        $this->composer_pasted_text = '';
        $this->composer_force_ocr = false;
    }

    public function suggestFromPdf(PdfInvoiceTextExtractor $extractor, InvoiceTextFieldGuesser $guesser): void
    {
        $this->validate([
            'composer_pdf' => ['required', File::types(['pdf'])->extensions(['pdf'])->max(15360)],
        ]);

        $binary = $this->composer_pdf->getContent();
        $text = $extractor->extractText($binary, $this->composer_force_ocr);
        if ($text === null || $text === '') {
            $this->addError('composer_pdf', __('No searchable text in this PDF. Paste OCR or other text below, or enter fields manually.'));

            return;
        }

        $this->applyGuess($guesser->guess($text));
    }

    public function suggestFromPastedText(InvoiceTextFieldGuesser $guesser): void
    {
        $this->validate([
            'composer_pasted_text' => ['required', 'string', 'min:8'],
        ]);
        $this->applyGuess($guesser->guess($this->composer_pasted_text));
    }

    /**
     * @param  array<string, mixed>  $guess
     */
    private function applyGuess(array $guess): void
    {
        if (! empty($guess['supplier_name'])) {
            $this->composer_supplier_name = $guess['supplier_name'];
        }
        if (! empty($guess['invoice_number'])) {
            $this->composer_invoice_number = $guess['invoice_number'];
        }
        if (! empty($guess['issued_at'])) {
            $this->composer_issued_at = $guess['issued_at'];
        }
        if (isset($guess['amount']) && $guess['amount'] !== null) {
            $this->composer_amount = (string) $guess['amount'];
        }
        if (! empty($guess['currency_code'])) {
            $this->composer_currency_code = $guess['currency_code'];
        }
    }

    public function saveManual(InvoiceImporter $importer): void
    {
        $companyId = auth()->user()->current_company_id;
        if (! $companyId) {
            $this->addError('composer_invoice_number', __('Select a company first (Companies).'));

            return;
        }

        $this->validate([
            'composer_invoice_number' => ['required', 'string', 'max:128'],
            'composer_issued_at' => ['required', 'date'],
            'composer_due_at' => ['nullable', 'date'],
            'composer_currency_code' => ['required', 'string', 'size:3'],
            'composer_amount' => ['nullable', 'string', 'max:32'],
            'composer_supplier_name' => ['nullable', 'string', 'max:255'],
            'composer_invoice_direction' => ['required', Rule::enum(InvoiceDirection::class)],
            'composer_pdf' => ['nullable', File::types(['pdf'])->extensions(['pdf'])->max(15360)],
        ]);

        $company = Company::query()->with('baseCurrency')->findOrFail($companyId);

        $amount = $this->parseManualAmount($this->composer_amount);

        if ($this->composer_pdf) {
            $binary = $this->composer_pdf->getContent();
            $collected = new CollectedInvoice(
                externalReference: 'manual:'.$this->composer_invoice_number,
                invoiceNumber: $this->composer_invoice_number,
                issuedAt: CarbonImmutable::parse($this->composer_issued_at),
                amount: $amount,
                currencyCode: strtoupper($this->composer_currency_code),
                pdfBinary: $binary,
                metadata: [
                    'source' => 'manual_wizard',
                    'seller' => $this->composer_supplier_name !== '' ? $this->composer_supplier_name : null,
                ],
            );

            $invoice = $importer->importForCompany($company, null, $collected);
            if ($invoice === null) {
                $reason = $importer->duplicateRejectReason($company, $collected);
                $message = match ($reason) {
                    'same_file' => __('This PDF was already imported (identical file).'),
                    'fuzzy_match' => __('An invoice with this number, date and amount already exists.'),
                    default => __('Duplicate invoice (same file or same number, date and amount).'),
                };
                $this->addError('composer_invoice_number', $message);

                return;
            }

            $invoice->update([
                'supplier_name' => $this->composer_supplier_name !== '' ? $this->composer_supplier_name : $invoice->supplier_name,
                'invoice_direction' => InvoiceDirection::from($this->composer_invoice_direction),
            ]);
        } else {
            if (Invoice::query()
                ->where('company_id', $companyId)
                ->where('invoice_number', $this->composer_invoice_number)
                ->whereDate('issued_at', $this->composer_issued_at)
                ->exists()) {
                $this->addError('composer_invoice_number', __('An invoice with this number and date already exists.'));

                return;
            }

            $hash = hash('sha256', 'manual|'.$companyId.'|'.$this->composer_invoice_number.'|'.$this->composer_issued_at);

            Invoice::query()->create([
                'company_id' => $companyId,
                'portal_id' => null,
                'supplier_name' => $this->composer_supplier_name !== '' ? $this->composer_supplier_name : null,
                'invoice_number' => $this->composer_invoice_number,
                'issued_at' => $this->composer_issued_at,
                'due_at' => $this->composer_due_at !== '' ? $this->composer_due_at : null,
                'amount' => $amount,
                'currency_code' => strtoupper($this->composer_currency_code),
                'status' => 'received',
                'invoice_direction' => InvoiceDirection::from($this->composer_invoice_direction),
                'content_hash' => $hash,
                'pdf_path' => null,
                'metadata' => ['source' => 'manual_wizard'],
            ]);
        }

        $this->closeComposer();
        session()->flash('status', __('Invoice saved.'));
        $this->resetPage();
    }

    private function parseManualAmount(string $raw): ?float
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        $raw = str_replace(["\xc2\xa0", ' '], '', $raw);
        if (preg_match('/^\d{1,3}(\.\d{3})*(,\d{1,6})$/', $raw)) {
            $normalized = str_replace(['.', ','], ['', '.'], $raw);

            return round((float) $normalized, 4);
        }
        if (preg_match('/^\d{1,3}(,\d{3})*(\.\d{1,6})$/', $raw)) {
            $normalized = str_replace(',', '', $raw);

            return round((float) $normalized, 4);
        }
        $normalized = str_replace(',', '.', $raw);

        return is_numeric($normalized) ? round((float) $normalized, 4) : null;
    }

    public function render(): View
    {
        $companyId = auth()->user()->current_company_id;

        $previewInvoice = null;
        if ($companyId && $this->previewId) {
            $previewInvoice = Invoice::query()
                ->where('company_id', $companyId)
                ->whereKey($this->previewId)
                ->first();
        }

        $pdfSplit = app(PdfPageSplitService::class);

        if (! $companyId) {
            return view('livewire.invoices.index', [
                'invoices' => Invoice::query()->whereRaw('1 = 0')->paginate(),
                'previewInvoice' => null,
                'calendarYearTiles' => [],
                'calendarWeeks' => [],
                'calendarMonthTitle' => '',
                'calendarWeekdayLabels' => [],
                'pdfQpdfAvailable' => $pdfSplit->qpdfAvailable(),
            ]);
        }

        $query = $this->filteredInvoiceQuery($companyId)->orderByDesc('issued_at');

        if ($this->layout === 'month') {
            $query
                ->when($this->calendar_selected_day, fn ($q) => $q->whereDate('issued_at', $this->calendar_selected_day))
                ->when(! $this->calendar_selected_day, function ($q): void {
                    $start = Carbon::create($this->calendar_year, $this->calendar_month, 1)->startOfDay();
                    $end = $start->copy()->endOfMonth();
                    $q->whereDate('issued_at', '>=', $start->toDateString())
                        ->whereDate('issued_at', '<=', $end->toDateString());
                });
        }

        $calendarYearTiles = $this->layout === 'month'
            ? $this->calendarYearTiles($companyId)
            : [];
        $calendarWeeks = $this->layout === 'month'
            ? $this->calendarWeeksForMonth($companyId)
            : [];
        $calendarMonthTitle = $this->layout === 'month'
            ? Carbon::create($this->calendar_year, $this->calendar_month, 1)
                ->locale(app()->getLocale())
                ->translatedFormat('F Y')
            : '';
        $calendarWeekdayLabels = $this->layout === 'month'
            ? collect(range(0, 6))->map(function (int $i): string {
                return Carbon::now()
                    ->locale(app()->getLocale())
                    ->startOfWeek(Carbon::MONDAY)
                    ->addDays($i)
                    ->minDayName;
            })->all()
            : [];

        return view('livewire.invoices.index', [
            'invoices' => $query->paginate(20),
            'previewInvoice' => $previewInvoice,
            'calendarYearTiles' => $calendarYearTiles,
            'calendarWeeks' => $calendarWeeks,
            'calendarMonthTitle' => $calendarMonthTitle,
            'calendarWeekdayLabels' => $calendarWeekdayLabels,
            'pdfQpdfAvailable' => $pdfSplit->qpdfAvailable(),
        ]);
    }
}
