<?php

namespace Tests\Feature;

use App\Enums\InvoiceDirection;
use App\Jobs\ProcessUploadedInvoiceJob;
use App\Models\Company;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\Invoice;
use App\Models\User;
use App\Services\EInvoice\EInvoiceAnalyzer;
use App\Services\Invoices\InvoiceImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProcessUploadedInvoiceJobTest extends TestCase
{
    use RefreshDatabase;

    private function seedCompanyWithUser(): array
    {
        $this->seed(\Database\Seeders\CurrencySeeder::class);
        $eur = Currency::query()->where('code', 'EUR')->firstOrFail();

        $user = User::factory()->create();
        $company = Company::query()->create([
            'name' => 'Upload Co',
            'country_code' => 'DE',
            'default_locale' => 'de',
            'base_currency_id' => $eur->id,
        ]);
        $user->companies()->syncWithoutDetaching([$company->id]);
        $user->forceFill(['current_company_id' => $company->id])->save();

        return [$user, $company];
    }

    public function test_removes_upload_file_after_successful_import(): void
    {
        Storage::fake('local');
        [, $company] = $this->seedCompanyWithUser();

        $pdf = "%PDF-1.1\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n".uniqid('', true);
        $path = 'uploads/'.$company->id.'/invoice-'.uniqid().'.pdf';
        Storage::disk('local')->put($path, $pdf);

        (new ProcessUploadedInvoiceJob($company->id, 'local', $path))
            ->handle(app(InvoiceImporter::class), app(EInvoiceAnalyzer::class));

        Storage::disk('local')->assertMissing($path);
        $this->assertSame(1, Invoice::query()->where('company_id', $company->id)->count());
        $invoice = Invoice::query()->where('company_id', $company->id)->firstOrFail();
        Storage::disk('local')->assertExists((string) $invoice->pdf_path);
    }

    public function test_removes_upload_file_when_duplicate_skipped(): void
    {
        Storage::fake('local');
        [, $company] = $this->seedCompanyWithUser();

        $pdf = "%PDF-1.1\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n".uniqid('', true);
        $hash = hash('sha256', $pdf);

        Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_direction' => InvoiceDirection::Eingang,
            'supplier_name' => null,
            'invoice_number' => 'existing',
            'issued_at' => '2026-01-01',
            'due_at' => null,
            'amount' => null,
            'currency_code' => 'EUR',
            'status' => 'received',
            'content_hash' => $hash,
            'pdf_path' => 'invoices/'.$company->id.'/2026/01/x.pdf',
            'metadata' => [],
        ]);

        $uploadPath = 'uploads/'.$company->id.'/dup.pdf';
        Storage::disk('local')->put($uploadPath, $pdf);

        (new ProcessUploadedInvoiceJob($company->id, 'local', $uploadPath))
            ->handle(app(InvoiceImporter::class), app(EInvoiceAnalyzer::class));

        Storage::disk('local')->assertMissing($uploadPath);
        $this->assertSame(1, Invoice::query()->where('company_id', $company->id)->count());
    }

    public function test_xml_upload_is_imported_as_xml_path(): void
    {
        Storage::fake('local');
        [, $company] = $this->seedCompanyWithUser();

        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<Invoice>
  <ID>INV-XML-1</ID>
  <AccountingSupplierParty>
    <Party>
      <PartyName>
        <Name>XML Vendor GmbH</Name>
      </PartyName>
    </Party>
  </AccountingSupplierParty>
</Invoice>
XML;
        $path = 'uploads/'.$company->id.'/invoice-xml-'.uniqid().'.xml';
        Storage::disk('local')->put($path, $xml);

        (new ProcessUploadedInvoiceJob($company->id, 'local', $path))
            ->handle(app(InvoiceImporter::class), app(EInvoiceAnalyzer::class));

        Storage::disk('local')->assertMissing($path);
        $invoice = Invoice::query()->where('company_id', $company->id)->firstOrFail();
        $this->assertNull($invoice->pdf_path);
        $this->assertNotNull($invoice->xml_path);
        Storage::disk('local')->assertExists((string) $invoice->xml_path);
    }

    public function test_eu_xml_due_date_is_saved_to_invoice_due_at(): void
    {
        Storage::fake('local');
        [, $company] = $this->seedCompanyWithUser();

        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"
         xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"
         xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
  <cbc:CustomizationID>urn:cen.eu:en16931:2017#compliant#nlcius</cbc:CustomizationID>
  <cbc:ProfileID>urn:fdc:peppol.eu:2017:poacc:billing:01:1.0</cbc:ProfileID>
  <cbc:ID>NL-INV-DUE-1</cbc:ID>
  <cbc:IssueDate>2026-04-10</cbc:IssueDate>
  <cac:PaymentMeans>
    <cbc:PaymentDueDate>2026-05-10</cbc:PaymentDueDate>
  </cac:PaymentMeans>
  <cac:AccountingSupplierParty>
    <cac:Party>
      <cac:PartyName><cbc:Name>Amsterdam Supplies BV</cbc:Name></cac:PartyName>
    </cac:Party>
  </cac:AccountingSupplierParty>
  <cac:LegalMonetaryTotal>
    <cbc:PayableAmount currencyID="EUR">999.99</cbc:PayableAmount>
  </cac:LegalMonetaryTotal>
</Invoice>
XML;
        $path = 'uploads/'.$company->id.'/invoice-nlcius-'.uniqid().'.xml';
        Storage::disk('local')->put($path, $xml);

        (new ProcessUploadedInvoiceJob($company->id, 'local', $path))
            ->handle(app(InvoiceImporter::class), app(EInvoiceAnalyzer::class));

        $invoice = Invoice::query()->where('company_id', $company->id)->latest('id')->firstOrFail();
        $this->assertSame('2026-05-10', $invoice->due_at?->toDateString());
        $this->assertSame('eu', $invoice->metadata['region'] ?? null);
        $this->assertSame('NL', $invoice->metadata['country'] ?? null);
    }

    public function test_import_stores_historical_base_currency_conversion_snapshot(): void
    {
        Storage::fake('local');
        [, $company] = $this->seedCompanyWithUser();

        ExchangeRate::query()->create([
            'base_code' => 'USD',
            'quote_code' => 'EUR',
            'rate' => 0.9000000000,
            'rate_date' => '2026-04-10',
            'source' => 'frankfurter',
        ]);

        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"
         xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"
         xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
  <cbc:CustomizationID>urn:cen.eu:en16931:2017#compliant#nlcius</cbc:CustomizationID>
  <cbc:ProfileID>urn:fdc:peppol.eu:2017:poacc:billing:01:1.0</cbc:ProfileID>
  <cbc:ID>NL-INV-FX-1</cbc:ID>
  <cbc:IssueDate>2026-04-10</cbc:IssueDate>
  <cac:AccountingSupplierParty>
    <cac:Party>
      <cac:PartyName><cbc:Name>FX Vendor BV</cbc:Name></cac:PartyName>
    </cac:Party>
  </cac:AccountingSupplierParty>
  <cac:LegalMonetaryTotal>
    <cbc:PayableAmount currencyID="USD">100.00</cbc:PayableAmount>
  </cac:LegalMonetaryTotal>
</Invoice>
XML;
        $path = 'uploads/'.$company->id.'/invoice-fx-'.uniqid().'.xml';
        Storage::disk('local')->put($path, $xml);

        (new ProcessUploadedInvoiceJob($company->id, 'local', $path))
            ->handle(app(InvoiceImporter::class), app(EInvoiceAnalyzer::class));

        $invoice = Invoice::query()->where('company_id', $company->id)->latest('id')->firstOrFail();
        $this->assertSame('USD', $invoice->currency_code);
        $this->assertSame('EUR', $invoice->base_currency_code);
        $this->assertEqualsWithDelta(90.0, (float) $invoice->base_amount, 0.0001);
        $this->assertEqualsWithDelta(0.9, (float) $invoice->fx_rate, 0.0000000001);
        $this->assertSame('2026-04-10', $invoice->fx_rate_date?->toDateString());
    }
}
