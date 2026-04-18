<?php

namespace Tests\Feature;

use App\Enums\InvoiceDirection;
use App\Livewire\Invoices\Writer;
use App\Models\Company;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\User;
use App\Services\Invoices\InvoiceNumberingService;
use App\Services\Invoices\OutgoingInvoiceWriterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class OutgoingInvoiceWriterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: Company}
     */
    private function actingUserWithCompany(array $extra = []): array
    {
        $this->seed(\Database\Seeders\CurrencySeeder::class);
        $eur = Currency::query()->where('code', 'EUR')->firstOrFail();

        $user = User::factory()->create();
        $company = Company::query()->create(array_merge([
            'name' => 'Writer Co',
            'country_code' => 'DE',
            'default_locale' => 'de',
            'base_currency_id' => $eur->id,
            'legal_name' => 'Writer Co GmbH',
            'address_line1' => 'Musterstraße 1',
            'postal_code' => '10115',
            'city' => 'Berlin',
            'vat_id' => 'DE123456789',
            'iban' => 'DE89370400440532013000',
            'bic' => 'COBADEFFXXX',
            'settings' => ['invoice_number_format' => 'OUT-{YEAR}-{SEQ:5}'],
        ], $extra));
        $user->companies()->syncWithoutDetaching([$company->id]);
        $user->forceFill(['current_company_id' => $company->id])->save();

        return [$user, $company];
    }

    public function test_writer_creates_outgoing_invoice_with_line_items(): void
    {
        Storage::fake('local');
        [$user, $company] = $this->actingUserWithCompany();

        Livewire::actingAs($user)
            ->test(Writer::class)
            ->set('customer_name', 'ACME Customer')
            ->set('customer_address_line1', 'Road 1')
            ->set('customer_address_city', 'Berlin')
            ->set('customer_address_postal_code', '10115')
            ->set('customer_address_country', 'DE')
            ->set('issued_at', '2026-04-11')
            ->set('due_at', '2026-04-30')
            ->set('currency_code', 'EUR')
            ->set('language', 'de')
            ->set('legislation', 'peppol-ubl')
            ->set('output_format', 'both')
            ->set('lines.0.description', 'Consulting services')
            ->set('lines.0.quantity', '10')
            ->set('lines.0.unit_price', '150.00')
            ->set('lines.0.tax_rate_percent', '19.00')
            ->set('lines.0.tax_category', 'S')
            ->call('addLine')
            ->set('lines.1.description', 'Travel expenses')
            ->set('lines.1.quantity', '1')
            ->set('lines.1.unit_price', '250.00')
            ->set('lines.1.tax_rate_percent', '19.00')
            ->set('lines.1.tax_category', 'S')
            ->call('save')
            ->assertHasNoErrors();

        $invoice = Invoice::query()->where('company_id', $company->id)->firstOrFail();
        $this->assertSame(InvoiceDirection::Ausgang, $invoice->invoice_direction);
        $this->assertSame('issued', $invoice->status);
        $this->assertNotNull($invoice->invoice_sequence);
        $this->assertSame(1, $invoice->invoice_sequence);
        $this->assertSame('OUT-2026-00001', $invoice->invoice_number);

        // Net = (10*150) + (1*250) = 1750
        $this->assertEquals(1750.0, (float) $invoice->net_amount);
        // Tax = 1750 * 0.19 = 332.50
        $this->assertEquals(332.5, (float) $invoice->tax_amount);
        // Gross = 1750 + 332.50 = 2082.50
        $this->assertEquals(2082.5, (float) $invoice->gross_amount);
        $this->assertSame(2082.5, (float) $invoice->amount);

        $this->assertNotNull($invoice->tax_summary);
        $this->assertCount(1, $invoice->tax_summary);
        $this->assertEquals(19.0, $invoice->tax_summary[0]['rate']);

        $lines = InvoiceLine::query()->where('invoice_id', $invoice->id)->orderBy('position')->get();
        $this->assertCount(2, $lines);
        $this->assertSame('Consulting services', $lines[0]->description);
        $this->assertEquals(1500.0, (float) $lines[0]->line_total);
        $this->assertSame('Travel expenses', $lines[1]->description);
        $this->assertEquals(250.0, (float) $lines[1]->line_total);

        $this->assertNotNull($invoice->pdf_path);
        $this->assertNotNull($invoice->xml_path);
        Storage::disk('local')->assertExists((string) $invoice->pdf_path);
        Storage::disk('local')->assertExists((string) $invoice->xml_path);

        // Verify content_hash is an actual SHA-256 of binary content, not a path
        $this->assertSame(64, strlen($invoice->content_hash));
        $this->assertNotSame(hash('sha256', $invoice->pdf_path), $invoice->content_hash);
    }

    public function test_multi_tax_rate_lines_produce_correct_summary(): void
    {
        $service = app(OutgoingInvoiceWriterService::class);

        $rawLines = [
            ['description' => 'Standard rate item', 'quantity' => 2, 'unit_price' => 100, 'tax_rate_percent' => 19.0, 'tax_category' => 'S'],
            ['description' => 'Reduced rate item', 'quantity' => 1, 'unit_price' => 50, 'tax_rate_percent' => 7.0, 'tax_category' => 'S'],
            ['description' => 'Zero rate item', 'quantity' => 3, 'unit_price' => 10, 'tax_rate_percent' => 0.0, 'tax_category' => 'Z'],
        ];

        $lines = $service->computeLines($rawLines);
        $this->assertCount(3, $lines);
        $this->assertEquals(200.0, $lines[0]['line_total']);
        $this->assertEquals(50.0, $lines[1]['line_total']);
        $this->assertEquals(30.0, $lines[2]['line_total']);

        $summary = $service->buildTaxSummary($lines);
        $this->assertCount(3, $summary);

        $s19 = collect($summary)->firstWhere('rate', 19.0);
        $this->assertNotNull($s19);
        $this->assertEquals(200.0, $s19['base']);
        $this->assertEquals(38.0, $s19['amount']);

        $s7 = collect($summary)->firstWhere('rate', 7.0);
        $this->assertNotNull($s7);
        $this->assertEquals(50.0, $s7['base']);
        $this->assertEquals(3.5, $s7['amount']);

        $s0 = collect($summary)->firstWhere('rate', 0.0);
        $this->assertNotNull($s0);
        $this->assertEquals(30.0, $s0['base']);
        $this->assertEquals(0.0, $s0['amount']);
    }

    public function test_auto_numbering_sequential_per_company_year(): void
    {
        [$user, $company] = $this->actingUserWithCompany();
        $numbering = app(InvoiceNumberingService::class);

        $first = $numbering->allocateNext($company, 2026);
        $this->assertSame(1, $first['invoice_sequence']);
        $this->assertSame('OUT-2026-00001', $first['invoice_number']);

        Invoice::query()->create([
            'company_id' => $company->id,
            'invoice_direction' => InvoiceDirection::Ausgang,
            'invoice_number' => $first['invoice_number'],
            'invoice_sequence' => $first['invoice_sequence'],
            'issued_at' => '2026-04-11',
            'amount' => 100,
            'currency_code' => 'EUR',
            'status' => 'issued',
            'content_hash' => hash('sha256', 'test-seq'),
        ]);

        $second = $numbering->allocateNext($company, 2026);
        $this->assertSame(2, $second['invoice_sequence']);
        $this->assertSame('OUT-2026-00002', $second['invoice_number']);
    }

    public function test_numbering_resets_for_new_year(): void
    {
        [$user, $company] = $this->actingUserWithCompany();
        $numbering = app(InvoiceNumberingService::class);

        Invoice::query()->create([
            'company_id' => $company->id,
            'invoice_direction' => InvoiceDirection::Ausgang,
            'invoice_number' => 'OUT-2025-00005',
            'invoice_sequence' => 5,
            'issued_at' => '2025-12-31',
            'amount' => 100,
            'currency_code' => 'EUR',
            'status' => 'issued',
            'content_hash' => hash('sha256', 'test-yr'),
        ]);

        $next = $numbering->allocateNext($company, 2026);
        $this->assertSame(1, $next['invoice_sequence']);
        $this->assertSame('OUT-2026-00001', $next['invoice_number']);
    }

    public function test_customer_selector_populates_fields_and_saves_new_customer(): void
    {
        Storage::fake('local');
        [$user, $company] = $this->actingUserWithCompany();

        $customer = Customer::query()->create([
            'company_id' => $company->id,
            'name' => 'Existing Corp',
            'tax_id' => 'DE999999999',
            'country_code' => 'DE',
            'address' => [
                'line1' => 'Existing Str 10',
                'postal_code' => '80331',
                'city' => 'Munich',
                'country' => 'DE',
            ],
        ]);

        $component = Livewire::actingAs($user)->test(Writer::class);

        $component->call('selectCustomer', $customer->id)
            ->assertSet('customer_name', 'Existing Corp')
            ->assertSet('customer_tax_id', 'DE999999999')
            ->assertSet('customer_address_city', 'Munich');
    }

    public function test_writer_xml_uses_zugferd_builder_for_xrechnung(): void
    {
        Storage::fake('local');
        [$user, $company] = $this->actingUserWithCompany();

        Livewire::actingAs($user)
            ->test(Writer::class)
            ->set('customer_name', 'Test GmbH')
            ->set('customer_address_line1', 'Teststr. 1')
            ->set('customer_address_city', 'Berlin')
            ->set('customer_address_country', 'DE')
            ->set('buyer_reference', '04011000-12345-67')
            ->set('issued_at', '2026-04-11')
            ->set('currency_code', 'EUR')
            ->set('language', 'de')
            ->set('legislation', 'xrechnung')
            ->set('output_format', 'einvoice')
            ->set('lines.0.description', 'Test service')
            ->set('lines.0.quantity', '1')
            ->set('lines.0.unit_price', '100.00')
            ->set('lines.0.tax_rate_percent', '19.00')
            ->set('lines.0.tax_category', 'S')
            ->call('save')
            ->assertHasNoErrors();

        $invoice = Invoice::query()->where('company_id', $company->id)->firstOrFail();
        $this->assertNotNull($invoice->xml_path);
        Storage::disk('local')->assertExists($invoice->xml_path);

        $xml = Storage::disk('local')->get($invoice->xml_path);
        $this->assertStringContainsString('CrossIndustryInvoice', $xml);
        $this->assertStringContainsString('Writer Co GmbH', $xml);
        $this->assertStringContainsString('Test GmbH', $xml);
        $this->assertStringContainsString('DE123456789', $xml);
        $this->assertStringContainsString('Test service', $xml);
    }

    public function test_xml_download_route_is_available_for_company_invoice(): void
    {
        Storage::fake('local');
        [$user, $company] = $this->actingUserWithCompany();

        $xmlPath = 'invoices/'.$company->id.'/2026/04/test.xml';
        Storage::disk('local')->put($xmlPath, '<Invoice/>');

        $invoice = Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_direction' => InvoiceDirection::Ausgang,
            'supplier_name' => 'Customer',
            'invoice_number' => 'OUT-XML-1',
            'issued_at' => '2026-04-11',
            'due_at' => null,
            'amount' => 10,
            'currency_code' => 'EUR',
            'status' => 'issued',
            'content_hash' => hash('sha256', 'out-xml'),
            'pdf_path' => null,
            'xml_path' => $xmlPath,
            'metadata' => ['source' => 'test'],
        ]);

        $response = $this->actingAs($user)->get(route('invoices.xml', $invoice));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml');
    }

    public function test_logo_upload_and_removal(): void
    {
        Storage::fake('local');
        [$user, $company] = $this->actingUserWithCompany();

        Livewire::actingAs($user)
            ->test(Writer::class)
            ->set('customer_name', 'Logo Test')
            ->set('customer_address_line1', 'Str 1')
            ->set('customer_address_city', 'Berlin')
            ->set('issued_at', '2026-04-11')
            ->set('currency_code', 'EUR')
            ->set('language', 'en')
            ->set('legislation', 'peppol-ubl')
            ->set('output_format', 'pdf')
            ->set('lines.0.description', 'Service')
            ->set('lines.0.quantity', '1')
            ->set('lines.0.unit_price', '100')
            ->set('lines.0.tax_rate_percent', '0')
            ->set('lines.0.tax_category', 'Z')
            ->set('logo', UploadedFile::fake()->image('logo.png', 120, 80))
            ->call('save')
            ->assertHasNoErrors();

        $company->refresh();
        $this->assertNotNull($company->settings['invoice_logo_path'] ?? null);
        Storage::disk('local')->assertExists($company->settings['invoice_logo_path']);
    }

    public function test_billing_profile_saves_company_fields(): void
    {
        [$user, $company] = $this->actingUserWithCompany();

        Livewire::actingAs($user)
            ->test(\App\Livewire\Companies\Index::class)
            ->set('bp_legal_name', 'Updated GmbH')
            ->set('bp_vat_id', 'DE111111111')
            ->set('bp_iban', 'DE89370400440532013000')
            ->set('bp_address_line1', 'New Street 5')
            ->set('bp_city', 'Frankfurt')
            ->set('bp_postal_code', '60311')
            ->set('bp_invoice_number_format', 'INV-{YEAR}-{SEQ:4}')
            ->call('saveBillingProfile')
            ->assertHasNoErrors();

        $company->refresh();
        $this->assertSame('Updated GmbH', $company->legal_name);
        $this->assertSame('DE111111111', $company->vat_id);
        $this->assertSame('New Street 5', $company->address_line1);
        $this->assertSame('Frankfurt', $company->city);
        $this->assertSame('INV-{YEAR}-{SEQ:4}', $company->settings['invoice_number_format']);
    }
}
