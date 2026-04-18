<?php

namespace Tests\Feature;

use App\Enums\AccountingOauthProvider;
use App\Enums\InvoiceDirection;
use App\Models\AccountingOauthConnection;
use App\Models\Company;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AccountingOauthIntegrationTest extends TestCase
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

    public function test_xero_accounting_page_renders(): void
    {
        [$user] = $this->userWithCompany();

        $response = $this->actingAs($user)->get(route('integrations.accounting.index', ['provider' => 'xero']));

        $response->assertOk();
        $response->assertViewIs('integrations.accounting-oauth');
    }

    public function test_unknown_accounting_provider_returns_404(): void
    {
        [$user] = $this->userWithCompany();

        $this->actingAs($user)->get('/integrations/accounting/unknown')->assertNotFound();
    }

    public function test_bexio_accounting_page_renders(): void
    {
        [$user] = $this->userWithCompany();

        $this->actingAs($user)
            ->get(route('integrations.accounting.index', ['provider' => 'bexio']))
            ->assertOk()
            ->assertViewIs('integrations.accounting-oauth');
    }

    public function test_myob_accounting_page_renders(): void
    {
        [$user] = $this->userWithCompany();

        $this->actingAs($user)
            ->get(route('integrations.accounting.index', ['provider' => 'myob']))
            ->assertOk()
            ->assertViewIs('integrations.accounting-oauth');
    }

    public function test_lexware_office_accounting_page_renders(): void
    {
        [$user] = $this->userWithCompany();

        $this->actingAs($user)
            ->get(route('integrations.accounting.index', ['provider' => 'lexware_office']))
            ->assertOk()
            ->assertViewIs('integrations.accounting-oauth');
    }

    public function test_xero_push_invoice_updates_metadata(): void
    {
        [$user, $company] = $this->userWithCompany();

        config([
            'accounting_oauth.xero.client_id' => 'cid',
            'accounting_oauth.xero.client_secret' => 'sec',
            'accounting_oauth.xero.redirect_uri' => 'http://localhost/cb',
        ]);

        AccountingOauthConnection::query()->create([
            'company_id' => $company->id,
            'provider' => AccountingOauthProvider::Xero,
            'external_account_id' => 'tenant-xyz',
            'access_token' => 'tok',
            'refresh_token' => 'ref',
            'token_expires_at' => now()->addHour(),
            'metadata' => [],
        ]);

        $invoice = Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_direction' => InvoiceDirection::Eingang,
            'supplier_name' => 'Vendor SA',
            'invoice_number' => 'X-99',
            'issued_at' => '2026-04-10',
            'due_at' => '2026-05-01',
            'amount' => 50,
            'currency_code' => 'EUR',
            'status' => 'received',
            'content_hash' => hash('sha256', 'xero-push'),
            'pdf_path' => null,
            'metadata' => [],
        ]);

        Http::fake([
            'api.xero.com/api.xro/2.0/Invoices' => Http::response([
                'Invoices' => [['InvoiceID' => 'inv-remote-1']],
            ], 200),
        ]);

        $response = $this->actingAs($user)
            ->post(route('integrations.accounting.push', ['provider' => 'xero', 'invoice' => $invoice]));

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $invoice->refresh();
        $this->assertSame('inv-remote-1', $invoice->metadata['xero_invoice_id']);
    }
}
