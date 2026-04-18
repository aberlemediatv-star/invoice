<?php

namespace Tests\Feature;

use App\Enums\InvoiceDirection;
use App\Livewire\Invoices\Index;
use App\Models\Company;
use App\Models\Currency;
use App\Jobs\ExtractInvoicePreviewOcrJob;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class InvoicesIndexLivewireTest extends TestCase
{
    use RefreshDatabase;

    private function userWithCompany(): array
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

        return [$user, $company];
    }

    public function test_save_editing_updates_invoice_and_refreshes_split_form(): void
    {
        [$user, $company] = $this->userWithCompany();

        $invoice = Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_direction' => InvoiceDirection::Eingang,
            'supplier_name' => 'Old GmbH',
            'invoice_number' => 'R-100',
            'issued_at' => '2026-04-01',
            'due_at' => null,
            'amount' => 99.5,
            'currency_code' => 'EUR',
            'status' => 'received',
            'content_hash' => hash('sha256', 'a'),
            'pdf_path' => null,
            'metadata' => [],
        ]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('layout', 'split')
            ->call('selectPreview', $invoice->id)
            ->set('edit_supplier_name', 'New GmbH')
            ->set('edit_invoice_number', 'R-100')
            ->set('edit_issued_at', '2026-04-01')
            ->set('edit_amount', '100,50')
            ->set('edit_currency_code', 'EUR')
            ->set('edit_invoice_direction', InvoiceDirection::Eingang->value)
            ->call('saveEditing')
            ->assertHasNoErrors();

        $invoice->refresh();
        $this->assertSame('New GmbH', $invoice->supplier_name);
        $this->assertEqualsWithDelta(100.5, (float) $invoice->amount, 0.001);
    }

    public function test_save_editing_rejects_duplicate_number_and_date(): void
    {
        [$user, $company] = $this->userWithCompany();

        Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_direction' => InvoiceDirection::Eingang,
            'supplier_name' => 'A',
            'invoice_number' => 'DUP-1',
            'issued_at' => '2026-04-10',
            'due_at' => null,
            'amount' => 10,
            'currency_code' => 'EUR',
            'status' => 'received',
            'content_hash' => hash('sha256', 'b'),
            'pdf_path' => null,
            'metadata' => [],
        ]);

        $other = Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_direction' => InvoiceDirection::Eingang,
            'supplier_name' => 'B',
            'invoice_number' => 'OTHER',
            'issued_at' => '2026-04-11',
            'due_at' => null,
            'amount' => 20,
            'currency_code' => 'EUR',
            'status' => 'received',
            'content_hash' => hash('sha256', 'c'),
            'pdf_path' => null,
            'metadata' => [],
        ]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('layout', 'list')
            ->call('startEditing', $other->id)
            ->set('edit_invoice_number', 'DUP-1')
            ->set('edit_issued_at', '2026-04-10')
            ->call('saveEditing')
            ->assertHasErrors(['edit_invoice_number']);
    }

    public function test_poll_ocr_preview_result_applies_cached_text(): void
    {
        [$user, $company] = $this->userWithCompany();

        $invoice = Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_direction' => InvoiceDirection::Eingang,
            'supplier_name' => null,
            'invoice_number' => 'R-200',
            'issued_at' => '2026-04-02',
            'due_at' => null,
            'amount' => null,
            'currency_code' => 'EUR',
            'status' => 'received',
            'content_hash' => hash('sha256', 'poll-ocr'),
            'pdf_path' => 'invoices/'.$company->id.'/2026/04/x.pdf',
            'metadata' => [],
        ]);

        $token = '10000000-0000-4000-8000-000000000002';
        Cache::put(ExtractInvoicePreviewOcrJob::cacheKeyForToken($token), [
            'ready' => true,
            'user_id' => $user->id,
            'company_id' => $company->id,
            'invoice_id' => $invoice->id,
            'text' => 'Acme GmbH Rechnung RE-999 vom 02.04.2026 Betrag 42,00 EUR Zusatzwort',
            'ocr_available' => true,
            'error' => null,
        ], 600);

        $lw = Livewire::actingAs($user)
            ->test(Index::class)
            ->set('layout', 'split')
            ->set('previewId', $invoice->id)
            ->set('ocr_poll_token', $token)
            ->call('pollOcrPreviewResult');

        $lw->assertSet('ocr_poll_token', null)
            ->assertSet('showOcrResult', true);

        $this->assertStringContainsString('Acme', (string) $lw->get('ocrText'));
        $this->assertFalse(Cache::has(ExtractInvoicePreviewOcrJob::cacheKeyForToken($token)));
    }

    public function test_payment_focus_overdue_filters_list(): void
    {
        [$user, $company] = $this->userWithCompany();

        Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_direction' => InvoiceDirection::Eingang,
            'supplier_name' => 'S1',
            'invoice_number' => 'PAST-DUE',
            'issued_at' => now()->subDays(20)->toDateString(),
            'due_at' => now()->subDays(5)->toDateString(),
            'amount' => 10,
            'currency_code' => 'EUR',
            'status' => 'received',
            'content_hash' => hash('sha256', 'past-due'),
            'pdf_path' => null,
            'metadata' => [],
        ]);

        Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_direction' => InvoiceDirection::Eingang,
            'supplier_name' => 'S2',
            'invoice_number' => 'FUTURE-DUE',
            'issued_at' => now()->subDays(2)->toDateString(),
            'due_at' => now()->addDays(20)->toDateString(),
            'amount' => 20,
            'currency_code' => 'EUR',
            'status' => 'received',
            'content_hash' => hash('sha256', 'future-due'),
            'pdf_path' => null,
            'metadata' => [],
        ]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('payment_focus', 'overdue')
            ->assertSee('PAST-DUE')
            ->assertDontSee('FUTURE-DUE');
    }

    public function test_month_layout_includes_calendar_payload(): void
    {
        [$user, $company] = $this->userWithCompany();

        Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_direction' => InvoiceDirection::Eingang,
            'supplier_name' => 'Cal',
            'invoice_number' => 'CAL-1',
            'issued_at' => '2026-03-15',
            'due_at' => null,
            'amount' => 12.34,
            'currency_code' => 'EUR',
            'status' => 'received',
            'content_hash' => hash('sha256', 'cal-1'),
            'pdf_path' => null,
            'metadata' => [],
        ]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('layout', 'month')
            ->set('calendar_year', 2026)
            ->set('calendar_month', 3)
            ->assertViewHas('calendarYearTiles')
            ->assertViewHas('calendarWeeks')
            ->assertSee('CAL-1');
    }

    public function test_mark_invoice_paid_sets_payment_status(): void
    {
        [$user, $company] = $this->userWithCompany();

        $invoice = Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_direction' => InvoiceDirection::Eingang,
            'supplier_name' => 'X',
            'invoice_number' => 'PAY-1',
            'issued_at' => '2026-04-01',
            'due_at' => '2026-04-15',
            'amount' => 50,
            'currency_code' => 'EUR',
            'status' => 'received',
            'content_hash' => hash('sha256', 'pay-1'),
            'pdf_path' => null,
            'metadata' => [],
        ]);

        $this->assertSame('unpaid', $invoice->payment_status);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('markInvoicePaid', $invoice->id);

        $invoice->refresh();
        $this->assertSame('paid', $invoice->payment_status);
        $this->assertNotNull($invoice->paid_at);
    }
}
