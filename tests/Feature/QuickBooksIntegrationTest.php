<?php

namespace Tests\Feature;

use App\Enums\InvoiceDirection;
use App\Models\Company;
use App\Models\Currency;
use App\Models\IntegrationSetting;
use App\Models\Invoice;
use App\Models\QuickbooksConnection;
use App\Models\User;
use App\Services\QuickBooks\QuickBooksService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class QuickBooksIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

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

    public function test_index_page_renders_for_authenticated_user(): void
    {
        [$user] = $this->userWithCompany();

        $response = $this->actingAs($user)->get(route('integrations.quickbooks.index'));

        $response->assertOk();
        $response->assertViewIs('integrations.quickbooks');
    }

    public function test_connect_redirects_to_intuit_when_configured(): void
    {
        [$user] = $this->userWithCompany();

        config([
            'quickbooks.client_id' => 'test-client-id',
            'quickbooks.client_secret' => 'test-secret',
        ]);

        $response = $this->actingAs($user)->get(route('integrations.quickbooks.connect'));

        $response->assertRedirect();
        $this->assertStringContainsString('appcenter.intuit.com', $response->headers->get('Location'));
        $this->assertStringContainsString('test-client-id', $response->headers->get('Location'));
    }

    public function test_callback_exchanges_code_for_tokens_and_stores_connection(): void
    {
        [$user, $company] = $this->userWithCompany();

        config([
            'quickbooks.client_id' => 'test-client-id',
            'quickbooks.client_secret' => 'test-secret',
            'quickbooks.redirect_uri' => 'http://localhost/integrations/quickbooks/callback',
        ]);

        Http::fake([
            'oauth.platform.intuit.com/*' => Http::response([
                'access_token' => 'real-access-token',
                'refresh_token' => 'real-refresh-token',
                'expires_in' => 3600,
                'token_type' => 'bearer',
            ], 200),
        ]);

        $nonce = 'test-nonce-abc';
        session()->put('qb_oauth', [
            'nonce' => $nonce,
            'company_id' => $company->id,
        ]);

        $response = $this->actingAs($user)->get(route('integrations.quickbooks.callback', [
            'state' => $nonce.'|'.$company->id,
            'code' => 'auth-code-123',
            'realmId' => 'realm-456',
        ]));

        $response->assertRedirect(route('integrations.quickbooks.index'));

        $connection = QuickbooksConnection::query()
            ->where('company_id', $company->id)
            ->where('realm_id', 'realm-456')
            ->first();

        $this->assertNotNull($connection);
        $this->assertSame('real-access-token', $connection->access_token);
        $this->assertSame('real-refresh-token', $connection->refresh_token);
        $this->assertNotNull($connection->token_expires_at);
    }

    public function test_disconnect_removes_connection(): void
    {
        [$user, $company] = $this->userWithCompany();

        QuickbooksConnection::query()->create([
            'company_id' => $company->id,
            'realm_id' => 'realm-789',
            'access_token' => 'tok',
            'refresh_token' => 'ref',
            'token_expires_at' => now()->addHour(),
            'metadata' => [],
        ]);

        $this->actingAs($user)->post(route('integrations.quickbooks.disconnect'));

        $this->assertNull(
            QuickbooksConnection::query()->where('company_id', $company->id)->first()
        );
    }

    public function test_push_invoice_sends_bill_to_quickbooks(): void
    {
        [$user, $company] = $this->userWithCompany();

        config([
            'quickbooks.client_id' => 'test-id',
            'quickbooks.client_secret' => 'test-secret',
            'quickbooks.environment' => 'sandbox',
        ]);

        $connection = QuickbooksConnection::query()->create([
            'company_id' => $company->id,
            'realm_id' => 'realm-push',
            'access_token' => 'valid-access',
            'refresh_token' => 'valid-refresh',
            'token_expires_at' => now()->addHour(),
            'metadata' => [],
        ]);

        $invoice = Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_direction' => InvoiceDirection::Eingang,
            'supplier_name' => 'Acme GmbH',
            'invoice_number' => 'QBO-TEST-1',
            'issued_at' => '2026-04-10',
            'due_at' => '2026-05-10',
            'amount' => 42.50,
            'currency_code' => 'EUR',
            'status' => 'received',
            'content_hash' => hash('sha256', 'qbo-test'),
            'pdf_path' => null,
            'metadata' => [],
        ]);

        Http::fake([
            'sandbox-quickbooks.api.intuit.com/*' => Http::response([
                'Bill' => [
                    'Id' => '999',
                    'DocNumber' => 'QBO-TEST-1',
                ],
            ], 200),
        ]);

        $response = $this->actingAs($user)
            ->post(route('integrations.quickbooks.push', $invoice));

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $invoice->refresh();
        $this->assertSame('999', $invoice->metadata['qb_bill_id']);
        $this->assertNotNull($invoice->metadata['qb_synced_at']);
    }

    public function test_push_rejects_already_synced_invoice(): void
    {
        [$user, $company] = $this->userWithCompany();

        QuickbooksConnection::query()->create([
            'company_id' => $company->id,
            'realm_id' => 'realm-x',
            'access_token' => 'tok',
            'refresh_token' => 'ref',
            'token_expires_at' => now()->addHour(),
            'metadata' => [],
        ]);

        $invoice = Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_direction' => InvoiceDirection::Eingang,
            'supplier_name' => 'B',
            'invoice_number' => 'DUP-QBO',
            'issued_at' => '2026-04-10',
            'amount' => 10,
            'currency_code' => 'EUR',
            'status' => 'received',
            'content_hash' => hash('sha256', 'dup-qbo'),
            'pdf_path' => null,
            'metadata' => ['qb_bill_id' => '123'],
        ]);

        $response = $this->actingAs($user)
            ->post(route('integrations.quickbooks.push', $invoice));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_token_refresh_is_called_when_expired(): void
    {
        config([
            'quickbooks.client_id' => 'test-id',
            'quickbooks.client_secret' => 'test-secret',
            'quickbooks.environment' => 'sandbox',
        ]);

        Http::fake([
            'oauth.platform.intuit.com/*' => Http::response([
                'access_token' => 'refreshed-token',
                'refresh_token' => 'new-refresh',
                'expires_in' => 3600,
            ], 200),
        ]);

        [$user, $company] = $this->userWithCompany();

        $connection = QuickbooksConnection::query()->create([
            'company_id' => $company->id,
            'realm_id' => 'realm-refresh',
            'access_token' => 'old-token',
            'refresh_token' => 'old-refresh',
            'token_expires_at' => now()->subMinutes(5),
            'metadata' => [],
        ]);

        $qb = app(QuickBooksService::class);
        $qb->refreshAccessToken($connection);

        $connection->refresh();
        $this->assertSame('refreshed-token', $connection->access_token);
        $this->assertSame('new-refresh', $connection->refresh_token);
    }

    public function test_admin_can_save_quickbooks_credentials_from_page(): void
    {
        [$user] = $this->userWithCompany('admin');

        $response = $this->actingAs($user)
            ->post(route('integrations.quickbooks.settings'), [
                'qb_client_id' => 'my-client-id-123',
                'qb_client_secret' => 'my-secret-456',
                'qb_redirect_uri' => 'http://localhost/integrations/quickbooks/callback',
                'qb_environment' => 'sandbox',
            ]);

        $response->assertRedirect(route('integrations.quickbooks.index'));
        $response->assertSessionHas('status');

        $this->assertSame('my-client-id-123', IntegrationSetting::query()
            ->where('config_key', 'quickbooks.client_id')->value('value'));
        $this->assertSame('my-secret-456', IntegrationSetting::query()
            ->where('config_key', 'quickbooks.client_secret')->value('value'));
    }

    public function test_non_admin_cannot_save_quickbooks_credentials(): void
    {
        [$user] = $this->userWithCompany('viewer');

        $response = $this->actingAs($user)
            ->post(route('integrations.quickbooks.settings'), [
                'qb_client_id' => 'hack',
            ]);

        $response->assertForbidden();
    }
}
