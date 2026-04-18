<?php

namespace Tests\Feature;

use App\Enums\InvoiceDirection;
use App\Models\BuchhaltungsbutlerConnection;
use App\Models\Company;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BuchhaltungsButlerIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * @return array{0: User, 1: Company}
     */
    private function userWithCompany(string $role = 'admin'): array
    {
        $this->seed(\Database\Seeders\CurrencySeeder::class);
        $eur = Currency::query()->where('code', 'EUR')->firstOrFail();

        $user = User::factory()->create();
        $user->assignRole($role);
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

    public function test_index_page_renders(): void
    {
        [$user] = $this->userWithCompany();

        $response = $this->actingAs($user)->get(route('integrations.buchhaltungsbutler.index'));

        $response->assertOk();
        $response->assertViewIs('integrations.buchhaltungsbutler');
    }

    public function test_index_does_not_error_when_connections_table_is_missing(): void
    {
        [$user] = $this->userWithCompany();

        Schema::drop('buchhaltungsbutler_connections');

        $response = $this->actingAs($user)->get(route('integrations.buchhaltungsbutler.index'));

        $response->assertOk();
        $response->assertViewHas('migrationRequired', true);
        $response->assertSee('php artisan migrate', false);
    }

    public function test_admin_can_save_connection(): void
    {
        [$user, $company] = $this->userWithCompany('admin');

        $response = $this->actingAs($user)->post(route('integrations.buchhaltungsbutler.save'), [
            'bb_api_client' => 'client-1',
            'bb_api_secret' => 'secret-1',
            'bb_api_key' => 'key-1',
        ]);

        $response->assertRedirect(route('integrations.buchhaltungsbutler.index'));
        $response->assertSessionHas('status');

        $row = BuchhaltungsbutlerConnection::query()->where('company_id', $company->id)->first();
        $this->assertNotNull($row);
        $this->assertSame('client-1', $row->api_client);
    }

    public function test_non_admin_cannot_save_connection(): void
    {
        [$user] = $this->userWithCompany('viewer');

        $response = $this->actingAs($user)->post(route('integrations.buchhaltungsbutler.save'), [
            'bb_api_client' => 'c',
            'bb_api_secret' => 's',
            'bb_api_key' => 'k',
        ]);

        $response->assertForbidden();
    }

    public function test_upload_push_stores_metadata(): void
    {
        [$user, $company] = $this->userWithCompany();

        Storage::fake('local');
        Storage::disk('local')->put('invoices/bb-test.pdf', '%PDF-1.4 test');

        BuchhaltungsbutlerConnection::query()->create([
            'company_id' => $company->id,
            'api_client' => 'api-client',
            'api_secret' => 'api-secret',
            'api_key' => 'cust-key',
            'metadata' => [],
        ]);

        $invoice = Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_direction' => InvoiceDirection::Eingang,
            'supplier_name' => 'Lieferant GmbH',
            'invoice_number' => 'BB-UP-1',
            'issued_at' => '2026-04-10',
            'due_at' => '2026-05-10',
            'amount' => 19.99,
            'currency_code' => 'EUR',
            'status' => 'received',
            'content_hash' => hash('sha256', 'bb-upload-test'),
            'pdf_path' => 'invoices/bb-test.pdf',
            'metadata' => [],
        ]);

        \Illuminate\Support\Facades\Http::fake([
            'webapp.buchhaltungsbutler.de/api/v1/receipts/upload' => \Illuminate\Support\Facades\Http::response([
                'success' => true,
                'message' => '',
                'id_by_customer' => 'bb-999',
                'filename' => 'stored-name',
            ], 200),
        ]);

        $response = $this->actingAs($user)
            ->post(route('integrations.buchhaltungsbutler.push', $invoice));

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $invoice->refresh();
        $this->assertSame('bb-999', $invoice->metadata['bb_id_by_customer']);
        $this->assertSame('stored-name', $invoice->metadata['bb_receipt_filename']);
        $this->assertNotNull($invoice->metadata['bb_synced_at'] ?? null);
    }

    public function test_push_rejects_without_pdf(): void
    {
        [$user, $company] = $this->userWithCompany();

        BuchhaltungsbutlerConnection::query()->create([
            'company_id' => $company->id,
            'api_client' => 'c',
            'api_secret' => 's',
            'api_key' => 'k',
            'metadata' => [],
        ]);

        $invoice = Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_direction' => InvoiceDirection::Eingang,
            'supplier_name' => 'X',
            'invoice_number' => 'NO-PDF',
            'issued_at' => '2026-04-10',
            'amount' => 10,
            'currency_code' => 'EUR',
            'status' => 'received',
            'content_hash' => hash('sha256', 'no-pdf'),
            'pdf_path' => null,
            'metadata' => [],
        ]);

        $response = $this->actingAs($user)
            ->post(route('integrations.buchhaltungsbutler.push', $invoice));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_disconnect_removes_connection(): void
    {
        [$user, $company] = $this->userWithCompany();

        BuchhaltungsbutlerConnection::query()->create([
            'company_id' => $company->id,
            'api_client' => 'c',
            'api_secret' => 's',
            'api_key' => 'k',
            'metadata' => [],
        ]);

        $this->actingAs($user)->post(route('integrations.buchhaltungsbutler.disconnect'));

        $this->assertNull(
            BuchhaltungsbutlerConnection::query()->where('company_id', $company->id)->first()
        );
    }
}
