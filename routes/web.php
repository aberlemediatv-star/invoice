<?php

/**
 * Web-Routen — Backend-Übersicht: docs/BACKEND.md
 *
 * Abschnitte:
 *  1. Öffentlich (Startseite, Legal)
 *  2. App (auth + verified)
 *  3. Admin
 *  4. Exporte & Integrationen (Hub: /integrations)
 *  5. Cloud-Import
 *  6. Profil
 *  7. Auth (Breeze)
 */

use App\Http\Controllers\CloudImportOAuthController;
use App\Http\Controllers\Export\InvoiceExportController;
use App\Enums\AccountingOauthProvider;
use App\Http\Controllers\Integrations\AccountingOauthController;
use App\Http\Controllers\Integrations\BuchhaltungsButlerController;
use App\Http\Controllers\Integrations\IntegrationsHubController;
use App\Http\Controllers\Integrations\QuickBooksOAuthController;
use App\Http\Controllers\InvoicePdfController;
use App\Http\Controllers\InvoiceXmlController;
use App\Http\Controllers\InvoiceZipDownloadController;
use Illuminate\Support\Facades\Route;

// ─── 1. Öffentlich ──────────────────────────────────────────────────

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return view('welcome');
});

Route::view('/privacy', 'legal.privacy')->name('legal.privacy');
Route::view('/terms', 'legal.terms')->name('legal.terms');
Route::view('/dpa', 'legal.dpa')->name('legal.dpa');
Route::view('/imprint', 'legal.imprint')->name('legal.imprint');

// ─── 2. App-Seiten (auth + verified) ───────────────────────────────

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('companies', 'pages.companies')
    ->middleware(['auth', 'verified'])
    ->name('companies.index');

Route::view('currencies', 'pages.currencies')
    ->middleware(['auth', 'verified'])
    ->name('currencies.index');

Route::view('portals', 'pages.portals')
    ->middleware(['auth', 'verified'])
    ->name('portals.index');

Route::view('invoices', 'pages.invoices')
    ->middleware(['auth', 'verified'])
    ->name('invoices.index');

Route::view('invoices/outgoing', 'pages.invoices-outgoing')
    ->middleware(['auth', 'verified'])
    ->name('invoices.outgoing');

Route::view('invoices/upload', 'pages.invoice-upload')
    ->middleware(['auth', 'verified'])
    ->name('invoices.upload');

Route::view('suppliers', 'pages.suppliers')
    ->middleware(['auth', 'verified'])
    ->name('suppliers.index');

Route::view('customers', 'pages.customers')
    ->middleware(['auth', 'verified'])
    ->name('customers.index');

Route::view('reports/tax', 'pages.reports-tax')
    ->middleware(['auth', 'verified'])
    ->name('reports.tax');

Route::get('invoices/download-zip', InvoiceZipDownloadController::class)
    ->middleware(['auth', 'verified'])
    ->name('invoices.zip');

Route::get('invoices/{invoice}/pdf', InvoicePdfController::class)
    ->middleware(['auth', 'verified'])
    ->name('invoices.pdf');

Route::get('invoices/{invoice}/xml', InvoiceXmlController::class)
    ->middleware(['auth', 'verified'])
    ->name('invoices.xml');

// ─── 3. Admin ───────────────────────────────────────────────────────

Route::view('admin/integration-api-keys', 'pages.admin-integration-api-keys')
    ->middleware(['auth', 'verified', 'role:admin|super-admin'])
    ->name('admin.integration-api-keys');

Route::view('admin/translation-modules', 'pages.admin-translation-modules')
    ->middleware(['auth', 'verified', 'role:admin|super-admin'])
    ->name('admin.translation-modules');

// ─── 4. Exporte & Integrationen ─────────────────────────────────────

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('exports/invoices/datev', [InvoiceExportController::class, 'datevCsv'])->name('exports.invoices.datev');
    Route::get('exports/invoices/accounting/{format}', [InvoiceExportController::class, 'accountingCsv'])
        ->where('format', 'xero|lexoffice|lexware|sage|sage_intacct|sage_50|sage_200|quickbooks_desktop|freeagent|moneybird|bexio|universal')
        ->name('exports.invoices.accounting');
    Route::get('exports/invoices/json', [InvoiceExportController::class, 'jsonBulk'])->name('exports.invoices.json');

    Route::get('integrations', [IntegrationsHubController::class, 'index'])->name('integrations.index');
    Route::get('integrations/quickbooks', [QuickBooksOAuthController::class, 'index'])->name('integrations.quickbooks.index');
    Route::get('integrations/quickbooks/connect', [QuickBooksOAuthController::class, 'connect'])->name('integrations.quickbooks.connect');
    Route::get('integrations/quickbooks/callback', [QuickBooksOAuthController::class, 'callback'])->name('integrations.quickbooks.callback');
    Route::post('integrations/quickbooks/settings', [QuickBooksOAuthController::class, 'saveSettings'])->name('integrations.quickbooks.settings');
    Route::post('integrations/quickbooks/disconnect', [QuickBooksOAuthController::class, 'disconnect'])->name('integrations.quickbooks.disconnect');
    Route::post('integrations/quickbooks/push/{invoice}', [QuickBooksOAuthController::class, 'pushInvoice'])->name('integrations.quickbooks.push');

    Route::get('integrations/buchhaltungsbutler', [BuchhaltungsButlerController::class, 'index'])->name('integrations.buchhaltungsbutler.index');
    Route::post('integrations/buchhaltungsbutler/save', [BuchhaltungsButlerController::class, 'saveConnection'])->name('integrations.buchhaltungsbutler.save');
    Route::post('integrations/buchhaltungsbutler/disconnect', [BuchhaltungsButlerController::class, 'disconnect'])->name('integrations.buchhaltungsbutler.disconnect');
    Route::post('integrations/buchhaltungsbutler/push/{invoice}', [BuchhaltungsButlerController::class, 'pushInvoice'])->name('integrations.buchhaltungsbutler.push');

    Route::get('integrations/accounting/{provider}', [AccountingOauthController::class, 'index'])
        ->whereIn('provider', AccountingOauthProvider::routeValues())
        ->name('integrations.accounting.index');
    Route::get('integrations/accounting/{provider}/connect', [AccountingOauthController::class, 'connect'])
        ->whereIn('provider', AccountingOauthProvider::routeValues())
        ->name('integrations.accounting.connect');
    Route::get('integrations/accounting/{provider}/callback', [AccountingOauthController::class, 'callback'])
        ->whereIn('provider', AccountingOauthProvider::routeValues())
        ->name('integrations.accounting.callback');
    Route::post('integrations/accounting/{provider}/settings', [AccountingOauthController::class, 'saveSettings'])
        ->whereIn('provider', AccountingOauthProvider::routeValues())
        ->name('integrations.accounting.settings');
    Route::post('integrations/accounting/{provider}/disconnect', [AccountingOauthController::class, 'disconnect'])
        ->whereIn('provider', AccountingOauthProvider::routeValues())
        ->name('integrations.accounting.disconnect');
    Route::post('integrations/accounting/{provider}/push/{invoice}', [AccountingOauthController::class, 'pushInvoice'])
        ->whereIn('provider', AccountingOauthProvider::routeValues())
        ->name('integrations.accounting.push');
});

// ─── 5. Cloud-Import (Dropbox, Google, OneDrive, Box) ───────────────

Route::middleware(['auth', 'verified'])->prefix('cloud-import')->name('cloud-import.')->group(function (): void {
    Route::get('/', [CloudImportOAuthController::class, 'index'])->name('index');
    Route::get('oauth/{provider}', [CloudImportOAuthController::class, 'redirect'])->name('redirect');
    Route::get('oauth/{provider}/callback', [CloudImportOAuthController::class, 'callback'])->name('callback');
    Route::post('connections/{connection}/sync', [CloudImportOAuthController::class, 'sync'])->name('sync');
    Route::post('connections/{connection}/export', [CloudImportOAuthController::class, 'export'])->name('export');
    Route::delete('connections/{connection}', [CloudImportOAuthController::class, 'destroy'])->name('destroy');
});

// ─── 6. Profil ──────────────────────────────────────────────────────

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

// ─── 7. Auth (Breeze) ──────────────────────────────────────────────

require __DIR__.'/auth.php';
