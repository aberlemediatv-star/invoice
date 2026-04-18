<?php

namespace App\Http\Controllers\Export;

use App\Models\Invoice;
use App\Services\Export\AccountingCsvExportRegistry;
use App\Services\Export\Contracts\AccountingCsvExporter;
use App\Services\Export\DatevExporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceExportController extends Controller
{
    public function datevCsv(Request $request, DatevExporter $exporter): StreamedResponse
    {
        return $this->streamAccountingCsv($request, $exporter);
    }

    public function accountingCsv(Request $request, string $format): StreamedResponse
    {
        $exporter = AccountingCsvExportRegistry::resolve($format);

        return $this->streamAccountingCsv($request, $exporter);
    }

    private function streamAccountingCsv(Request $request, AccountingCsvExporter $exporter): StreamedResponse
    {
        $companyId = $request->user()->current_company_id;
        abort_unless($companyId, 403);

        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $invoices = $this->invoicesForExport($request, $companyId);
        $csv = $exporter->toCsv($invoices);
        $filename = $exporter->fileStem().'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(
            fn () => print $csv,
            $filename,
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }

    /**
     * @return Collection<int, Invoice>
     */
    private function invoicesForExport(Request $request, int $companyId): Collection
    {
        $from = $request->query('from');
        $to = $request->query('to');

        return Invoice::query()
            ->where('company_id', $companyId)
            ->when($from, fn ($q) => $q->whereDate('issued_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('issued_at', '<=', $to))
            ->orderBy('issued_at')
            ->get();
    }

    public function jsonBulk(Request $request): JsonResponse
    {
        $companyId = $request->user()->current_company_id;
        abort_unless($companyId, 403);

        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = $request->query('from');
        $to = $request->query('to');

        $invoices = Invoice::query()
            ->where('company_id', $companyId)
            ->when($from, fn ($q) => $q->whereDate('issued_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('issued_at', '<=', $to))
            ->orderBy('issued_at')
            ->get(['id', 'invoice_number', 'issued_at', 'due_at', 'amount', 'currency_code', 'supplier_name', 'status', 'payment_status']);

        return response()->json($invoices);
    }
}
