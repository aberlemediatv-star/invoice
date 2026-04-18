<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\InvoiceDirection;
use App\Http\Controllers\Controller;
use App\Models\Portal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PortalController extends Controller
{
    private function authorizeCompany(Request $request, int $companyId): void
    {
        abort_unless($request->user()->companies()->where('companies.id', $companyId)->exists(), 403);
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'company_id' => ['required', 'exists:companies,id'],
        ]);

        $companyId = $request->integer('company_id');
        $this->authorizeCompany($request, $companyId);

        $portals = Portal::query()
            ->where('company_id', $companyId)
            ->orderBy('display_name')
            ->get();

        return response()->json($portals);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'collector_key' => ['required', 'string', 'max:64'],
            'invoice_direction' => ['nullable', Rule::enum(InvoiceDirection::class)],
            'display_name' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'schedule_cron' => ['nullable', 'string', 'max:64'],
            'credentials_encrypted' => ['nullable', 'array'],
        ]);

        $this->authorizeCompany($request, (int) $data['company_id']);

        $portal = Portal::query()->create($data);

        return response()->json($portal, 201);
    }

    public function show(Request $request, Portal $portal): JsonResponse
    {
        $this->authorizeCompany($request, $portal->company_id);

        return response()->json($portal->load('company'));
    }

    public function update(Request $request, Portal $portal): JsonResponse
    {
        $this->authorizeCompany($request, $portal->company_id);

        $data = $request->validate([
            'collector_key' => ['sometimes', 'string', 'max:64'],
            'invoice_direction' => ['sometimes', Rule::enum(InvoiceDirection::class)],
            'display_name' => ['sometimes', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'schedule_cron' => ['nullable', 'string', 'max:64'],
            'credentials_encrypted' => ['nullable', 'array'],
        ]);

        $portal->update($data);

        return response()->json($portal->fresh());
    }

    public function destroy(Request $request, Portal $portal): JsonResponse
    {
        $this->authorizeCompany($request, $portal->company_id);

        $portal->delete();

        return response()->json(null, 204);
    }
}
