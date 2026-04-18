<?php

namespace Tests\Unit;

use App\Enums\InvoiceDirection;
use App\Jobs\ExtractInvoicePreviewOcrJob;
use App\Models\Company;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\User;
use App\Services\Invoices\PdfInvoiceTextExtractor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class ExtractInvoicePreviewOcrJobTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_stores_extracted_text_in_cache(): void
    {
        $this->seed(\Database\Seeders\CurrencySeeder::class);
        $eur = Currency::query()->where('code', 'EUR')->firstOrFail();

        $user = User::factory()->create();
        $company = Company::query()->create([
            'name' => 'Co',
            'country_code' => 'DE',
            'default_locale' => 'de',
            'base_currency_id' => $eur->id,
        ]);

        Storage::fake('local');
        $pdfPath = 'invoices/'.$company->id.'/2026/04/doc.pdf';
        Storage::disk('local')->put($pdfPath, '%PDF-1.4');

        $invoice = Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_direction' => InvoiceDirection::Eingang,
            'supplier_name' => null,
            'invoice_number' => 'INV-1',
            'issued_at' => '2026-04-01',
            'due_at' => null,
            'amount' => null,
            'currency_code' => 'EUR',
            'status' => 'received',
            'content_hash' => hash('sha256', 'x'),
            'pdf_path' => $pdfPath,
            'metadata' => [],
        ]);

        $extractor = Mockery::mock(PdfInvoiceTextExtractor::class);
        $extractor->shouldReceive('extractText')->once()->with('%PDF-1.4', false, null)->andReturn('one two three four five six');
        $extractor->shouldReceive('ocrAvailable')->andReturn(true);

        $token = '00000000-0000-4000-8000-000000000001';
        (new ExtractInvoicePreviewOcrJob($token, $user->id, $company->id, $invoice->id, null))
            ->handle($extractor);

        $payload = Cache::get(ExtractInvoicePreviewOcrJob::cacheKeyForToken($token));
        $this->assertNotNull($payload);
        $this->assertTrue($payload['ready']);
        $this->assertSame('one two three four five six', $payload['text']);
        $this->assertSame($invoice->id, $payload['invoice_id']);
        $this->assertSame($user->id, $payload['user_id']);
        $this->assertSame($company->id, $payload['company_id']);
    }
}
