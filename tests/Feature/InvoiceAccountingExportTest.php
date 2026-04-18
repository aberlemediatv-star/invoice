<?php

namespace Tests\Feature;

use App\Enums\InvoiceDirection;
use App\Models\Company;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceAccountingExportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: Company}
     */
    private function actingUserWithCompany(): array
    {
        $this->seed(CurrencySeeder::class);
        $eur = Currency::query()->where('code', 'EUR')->firstOrFail();

        $user = User::factory()->create();
        $company = Company::query()->create([
            'name' => 'Export Co',
            'country_code' => 'DE',
            'default_locale' => 'de',
            'base_currency_id' => $eur->id,
        ]);
        $user->companies()->syncWithoutDetaching([$company->id]);
        $user->forceFill(['current_company_id' => $company->id])->save();

        Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_direction' => InvoiceDirection::Eingang,
            'supplier_name' => 'ACME GmbH',
            'invoice_number' => 'INV-7',
            'issued_at' => '2026-03-15',
            'due_at' => '2026-04-01',
            'amount' => 123.45,
            'currency_code' => 'EUR',
            'status' => 'received',
            'content_hash' => hash('sha256', 'x'),
            'pdf_path' => 'invoices/test.pdf',
            'metadata' => [],
        ]);

        return [$user, $company];
    }

    public function test_xero_csv_download_contains_header_and_row(): void
    {
        [$user] = $this->actingUserWithCompany();

        $response = $this->actingAs($user)->get(route('exports.invoices.accounting', [
            'format' => 'xero',
        ]));

        $response->assertOk();
        $this->assertTrue($response->headers->contains('Content-Type', 'text/csv; charset=UTF-8'));
        $body = $response->streamedContent();
        $this->assertStringContainsString('ContactName', $body);
        $this->assertStringContainsString('ACME GmbH', $body);
        $this->assertStringContainsString('INV-7', $body);
    }

    public function test_lexware_csv_download_contains_header_and_row(): void
    {
        [$user] = $this->actingUserWithCompany();

        $response = $this->actingAs($user)->get(route('exports.invoices.accounting', [
            'format' => 'lexware',
        ]));

        $response->assertOk();
        $body = $response->streamedContent();
        $this->assertStringContainsString('Kreditor', $body);
        $this->assertStringContainsString('ACME GmbH', $body);
        $this->assertStringContainsString('INV-7', $body);
    }

    public function test_sage_intacct_and_quickbooks_desktop_csv_download(): void
    {
        [$user] = $this->actingUserWithCompany();

        $this->actingAs($user)->get(route('exports.invoices.accounting', ['format' => 'sage_intacct']))
            ->assertOk();
        $this->actingAs($user)->get(route('exports.invoices.accounting', ['format' => 'quickbooks_desktop']))
            ->assertOk();

        $intacct = $this->actingAs($user)->get(route('exports.invoices.accounting', ['format' => 'sage_intacct']));
        $this->assertStringContainsString('Vendor name', $intacct->streamedContent());

        $qbd = $this->actingAs($user)->get(route('exports.invoices.accounting', ['format' => 'quickbooks_desktop']));
        $this->assertStringContainsString('Vendor', $qbd->streamedContent());
        $this->assertStringContainsString('Bill date', $qbd->streamedContent());
    }

    public function test_unknown_accounting_format_returns_404(): void
    {
        [$user] = $this->actingUserWithCompany();

        $this->actingAs($user)->get('/exports/invoices/accounting/unknown-tool')->assertNotFound();
    }

    public function test_datev_route_still_works(): void
    {
        [$user] = $this->actingUserWithCompany();

        $response = $this->actingAs($user)->get(route('exports.invoices.datev'));

        $response->assertOk();
        $this->assertStringContainsString('invoice_number', $response->streamedContent());
    }
}
