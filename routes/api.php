<?php

/**
 * API & Webhooks (stateless / Sanctum).
 *
 * - Öffentlich (throttled): Inbound-E-Mail-Webhook
 * - `auth:sanctum` + Präfix `v1`: REST für Companies, Portals, Invoices
 *
 * @see docs/BACKEND.md
 */
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\PortalController;
use App\Http\Controllers\Webhooks\InboundEmailController;
use Illuminate\Support\Facades\Route;

Route::post('webhooks/inbound-email', InboundEmailController::class)
    ->middleware('throttle:60,1');

Route::middleware('auth:sanctum')->prefix('v1')->group(function (): void {
    Route::apiResource('companies', CompanyController::class)->names([
        'index' => 'api.v1.companies.index',
        'store' => 'api.v1.companies.store',
        'show' => 'api.v1.companies.show',
        'update' => 'api.v1.companies.update',
        'destroy' => 'api.v1.companies.destroy',
    ]);
    Route::get('portals', [PortalController::class, 'index']);
    Route::post('portals', [PortalController::class, 'store']);
    Route::get('portals/{portal}', [PortalController::class, 'show']);
    Route::patch('portals/{portal}', [PortalController::class, 'update']);
    Route::delete('portals/{portal}', [PortalController::class, 'destroy']);
    Route::get('invoices', [InvoiceController::class, 'index']);
    Route::get('invoices/{invoice}', [InvoiceController::class, 'show']);
});
