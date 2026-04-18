<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvoicePdfRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_streams_pdf_for_same_company(): void
    {
        $this->seed(\Database\Seeders\CurrencySeeder::class);
        $eur = Currency::query()->where('code', 'EUR')->firstOrFail();

        $user = User::factory()->create();
        $company = Company::query()->create([
            'name' => 'Test Co',
            'country_code' => 'DE',
            'default_locale' => 'de',
            'base_currency_id' => $eur->id,
        ]);
        $user->companies()->syncWithoutDetaching([$company->id]);
        $user->forceFill(['current_company_id' => $company->id])->save();

        Storage::disk('local')->put('invoices/'.$company->id.'/2026/04/test.pdf', '%PDF-1.4 test');

        $invoice = Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_number' => 'T-1',
            'issued_at' => now()->toDateString(),
            'due_at' => null,
            'amount' => 10,
            'currency_code' => 'EUR',
            'status' => 'received',
            'pdf_path' => 'invoices/'.$company->id.'/2026/04/test.pdf',
            'metadata' => [],
        ]);

        $response = $this->actingAs($user)->get(route('invoices.pdf', $invoice));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_forbids_other_company(): void
    {
        $this->seed(\Database\Seeders\CurrencySeeder::class);
        $eur = Currency::query()->where('code', 'EUR')->firstOrFail();

        $user = User::factory()->create();
        $a = Company::query()->create([
            'name' => 'A',
            'country_code' => 'DE',
            'default_locale' => 'de',
            'base_currency_id' => $eur->id,
        ]);
        $b = Company::query()->create([
            'name' => 'B',
            'country_code' => 'DE',
            'default_locale' => 'de',
            'base_currency_id' => $eur->id,
        ]);
        $user->companies()->syncWithoutDetaching([$a->id]);
        $user->forceFill(['current_company_id' => $a->id])->save();

        Storage::disk('local')->put('invoices/'.$b->id.'/2026/04/x.pdf', '%PDF-1.4 test');

        $invoice = Invoice::query()->create([
            'company_id' => $b->id,
            'portal_id' => null,
            'invoice_number' => 'X',
            'issued_at' => now()->toDateString(),
            'due_at' => null,
            'amount' => 1,
            'currency_code' => 'EUR',
            'status' => 'received',
            'pdf_path' => 'invoices/'.$b->id.'/2026/04/x.pdf',
            'metadata' => [],
        ]);

        $this->actingAs($user)->get(route('invoices.pdf', $invoice))->assertForbidden();
    }
}
