<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $companies = $request->user()
            ->companies()
            ->with('baseCurrency')
            ->orderBy('name')
            ->get();

        return response()->json($companies);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'country_code' => ['required', 'string', 'size:2'],
            'default_locale' => ['required', 'string', 'max:5'],
            'base_currency_id' => ['nullable', 'exists:currencies,id'],
        ]);

        $company = Company::query()->create($data);
        $request->user()->companies()->attach($company);

        return response()->json($company->load('baseCurrency'), 201);
    }

    public function show(Request $request, Company $company): JsonResponse
    {
        abort_unless($request->user()->companies()->where('companies.id', $company->id)->exists(), 403);

        return response()->json($company->load('baseCurrency'));
    }

    public function update(Request $request, Company $company): JsonResponse
    {
        abort_unless($request->user()->companies()->where('companies.id', $company->id)->exists(), 403);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'country_code' => ['sometimes', 'string', 'size:2'],
            'default_locale' => ['sometimes', 'string', 'max:5'],
            'base_currency_id' => ['nullable', 'exists:currencies,id'],
        ]);

        $company->update($data);

        return response()->json($company->fresh()->load('baseCurrency'));
    }

    public function destroy(Request $request, Company $company): JsonResponse
    {
        abort_unless($request->user()->companies()->where('companies.id', $company->id)->exists(), 403);

        $company->delete();

        return response()->json(null, 204);
    }
}
