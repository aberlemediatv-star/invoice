<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;

class InvoicePdfController extends Controller
{
    public function __invoke(Request $request, Invoice $invoice): BinaryFileResponse
    {
        if ((int) $request->user()->current_company_id !== (int) $invoice->company_id) {
            abort(403);
        }

        if ($invoice->pdf_path === null || $invoice->pdf_path === '') {
            abort(404);
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($invoice->pdf_path)) {
            abort(404);
        }

        $base = basename($invoice->pdf_path);
        $disposition = HeaderUtils::makeDisposition(
            HeaderUtils::DISPOSITION_INLINE,
            $base,
            Str::ascii($base)
        );

        return response()->file($disk->path($invoice->pdf_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition,
        ]);
    }
}
