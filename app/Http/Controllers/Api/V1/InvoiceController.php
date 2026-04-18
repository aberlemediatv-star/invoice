<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $companyId = $request->integer('company_id');
        abort_unless($request->user()->companies()->where('companies.id', $companyId)->exists(), 403);

        $q = Invoice::query()->where('company_id', $companyId);

        if ($request->filled('from')) {
            $q->whereDate('issued_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $q->whereDate('issued_at', '<=', $request->date('to'));
        }

        return response()->json($q->orderByDesc('issued_at')->paginate(50));
    }

    public function show(Request $request, Invoice $invoice): JsonResponse
    {
        abort_unless(
            $invoice->company_id && $request->user()->companies()->where('companies.id', $invoice->company_id)->exists(),
            403
        );

        return response()->json($invoice->load(['company', 'portal']));
    }
}
