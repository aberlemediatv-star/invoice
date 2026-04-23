<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class InvoiceZipDownloadController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        if ((int) $request->user()->current_company_id !== (int) $data['company_id']) {
            abort(403);
        }

        $q = Invoice::query()->where('company_id', $data['company_id']);

        if (! empty($data['from'])) {
            $q->whereDate('issued_at', '>=', $data['from']);
        }
        if (! empty($data['to'])) {
            $q->whereDate('issued_at', '<=', $data['to']);
        }

        $filename = 'invoices-'.$data['company_id'].'-'.now()->format('Y-m-d-His').'.zip';

        return response()->streamDownload(function () use ($q): void {
            $zip = new ZipArchive;
            $tmp = tempnam(sys_get_temp_dir(), 'zip');
            if ($zip->open($tmp, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
                @unlink($tmp);

                return;
            }

            $csvHandle = fopen('php://temp', 'r+');
            fputcsv($csvHandle, ['invoice_number', 'issued_at', 'amount', 'currency_code', 'pdf_path']);
            foreach ($q->orderBy('issued_at')->cursor() as $inv) {
                fputcsv($csvHandle, [
                    (string) $inv->invoice_number,
                    $inv->issued_at->format('Y-m-d'),
                    $inv->amount ?? '',
                    (string) $inv->currency_code,
                    (string) ($inv->pdf_path ?? ''),
                ]);
                if ($inv->pdf_path && Storage::disk('local')->exists($inv->pdf_path)) {
                    $zip->addFile(
                        Storage::disk('local')->path($inv->pdf_path),
                        'inv-'.$inv->id.'-'.basename($inv->pdf_path)
                    );
                }
            }
            rewind($csvHandle);
            $zip->addFromString('manifest.csv', stream_get_contents($csvHandle));
            fclose($csvHandle);
            $zip->close();

            readfile($tmp);
            @unlink($tmp);
        }, $filename, [
            'Content-Type' => 'application/zip',
        ]);
    }
}
