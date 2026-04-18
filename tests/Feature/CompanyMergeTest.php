<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\Portal;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Companies\CompanyMergeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class CompanyMergeTest extends TestCase
{
    use RefreshDatabase;

    private function seedCurrency(): Currency
    {
        $this->seed(\Database\Seeders\CurrencySeeder::class);

        return Currency::query()->where('code', 'THB')->firstOrFail();
    }

    public function test_merges_thailand_companies_and_moves_invoices(): void
    {
        $thb = $this->seedCurrency();
        $user = User::factory()->create();

        $source = Company::query()->create([
            'name' => 'Source TH',
            'country_code' => 'TH',
            'default_locale' => 'th',
            'base_currency_id' => $thb->id,
        ]);
        $target = Company::query()->create([
            'name' => 'Target TH',
            'country_code' => 'TH',
            'default_locale' => 'th',
            'base_currency_id' => $thb->id,
        ]);

        $user->companies()->syncWithoutDetaching([$source->id, $target->id]);
        $user->forceFill(['current_company_id' => $source->id])->save();

        $portalS = Portal::query()->create([
            'company_id' => $source->id,
            'collector_key' => 'ais_th',
            'display_name' => 'AIS',
            'is_active' => true,
        ]);

        Invoice::query()->create([
            'company_id' => $source->id,
            'portal_id' => $portalS->id,
            'invoice_number' => 'INV-1',
            'issued_at' => now()->toDateString(),
            'due_at' => null,
            'amount' => 100,
            'currency_code' => 'THB',
            'status' => 'received',
        ]);

        app(CompanyMergeService::class)->mergeCompanies($source, $target, $user);

        $this->assertDatabaseMissing('companies', ['id' => $source->id]);
        $this->assertDatabaseHas('invoices', ['company_id' => $target->id, 'invoice_number' => 'INV-1']);
        $this->assertDatabaseHas('portals', ['company_id' => $target->id, 'collector_key' => 'ais_th']);
        $user->refresh();
        $this->assertSame($target->id, $user->current_company_id);
    }

    public function test_merges_non_thailand_companies_e_g_regus_or_eu(): void
    {
        $this->seed(\Database\Seeders\CurrencySeeder::class);
        $eur = Currency::query()->where('code', 'EUR')->firstOrFail();
        $user = User::factory()->create();

        $source = Company::query()->create([
            'name' => 'Regus Berlin',
            'country_code' => 'DE',
            'default_locale' => 'de',
            'base_currency_id' => $eur->id,
        ]);
        $target = Company::query()->create([
            'name' => 'Regus Munich',
            'country_code' => 'DE',
            'default_locale' => 'de',
            'base_currency_id' => $eur->id,
        ]);

        $user->companies()->syncWithoutDetaching([$source->id, $target->id]);

        Invoice::query()->create([
            'company_id' => $source->id,
            'invoice_number' => 'DE-1',
            'issued_at' => now()->toDateString(),
            'due_at' => null,
            'amount' => 200,
            'currency_code' => 'EUR',
            'status' => 'received',
        ]);

        app(CompanyMergeService::class)->mergeCompanies($source, $target, $user);

        $this->assertDatabaseMissing('companies', ['id' => $source->id]);
        $this->assertDatabaseHas('invoices', ['company_id' => $target->id, 'invoice_number' => 'DE-1']);
    }

    public function test_rejects_when_actor_not_member_of_both_companies(): void
    {
        $thb = $this->seedCurrency();
        $user = User::factory()->create();

        $source = Company::query()->create([
            'name' => 'Only source',
            'country_code' => 'TH',
            'default_locale' => 'th',
            'base_currency_id' => $thb->id,
        ]);
        $target = Company::query()->create([
            'name' => 'Only target',
            'country_code' => 'TH',
            'default_locale' => 'th',
            'base_currency_id' => $thb->id,
        ]);

        $user->companies()->syncWithoutDetaching([$source->id]);

        $this->expectException(InvalidArgumentException::class);
        app(CompanyMergeService::class)->mergeCompanies($source, $target, $user);
    }

    public function test_merges_duplicate_suppliers_by_name(): void
    {
        $thb = $this->seedCurrency();
        $user = User::factory()->create();

        $source = Company::query()->create([
            'name' => 'S',
            'country_code' => 'TH',
            'default_locale' => 'th',
            'base_currency_id' => $thb->id,
        ]);
        $target = Company::query()->create([
            'name' => 'T',
            'country_code' => 'TH',
            'default_locale' => 'th',
            'base_currency_id' => $thb->id,
        ]);

        $user->companies()->syncWithoutDetaching([$source->id, $target->id]);

        $supT = Supplier::query()->create([
            'company_id' => $target->id,
            'name' => 'Same Vendor',
        ]);
        $supS = Supplier::query()->create([
            'company_id' => $source->id,
            'name' => 'Same Vendor',
        ]);

        $inv = Invoice::query()->create([
            'company_id' => $source->id,
            'supplier_id' => $supS->id,
            'invoice_number' => 'INV-S',
            'issued_at' => now()->toDateString(),
            'due_at' => null,
            'amount' => 50,
            'currency_code' => 'THB',
            'status' => 'received',
        ]);

        app(CompanyMergeService::class)->mergeCompanies($source, $target, $user);

        $inv->refresh();
        $this->assertSame($supT->id, $inv->supplier_id);
        $this->assertSame($target->id, $inv->company_id);
        $this->assertDatabaseMissing('suppliers', ['id' => $supS->id]);
    }

    public function test_merges_portals_with_same_collector_key(): void
    {
        $thb = $this->seedCurrency();
        $user = User::factory()->create();

        $source = Company::query()->create([
            'name' => 'S',
            'country_code' => 'TH',
            'default_locale' => 'th',
            'base_currency_id' => $thb->id,
        ]);
        $target = Company::query()->create([
            'name' => 'T',
            'country_code' => 'TH',
            'default_locale' => 'th',
            'base_currency_id' => $thb->id,
        ]);

        $user->companies()->syncWithoutDetaching([$source->id, $target->id]);

        $pS = Portal::query()->create([
            'company_id' => $source->id,
            'collector_key' => 'lazada_th',
            'display_name' => 'Lazada S',
            'is_active' => true,
        ]);
        $pT = Portal::query()->create([
            'company_id' => $target->id,
            'collector_key' => 'lazada_th',
            'display_name' => 'Lazada T',
            'is_active' => true,
        ]);

        $inv = Invoice::query()->create([
            'company_id' => $source->id,
            'portal_id' => $pS->id,
            'invoice_number' => 'INV-P',
            'issued_at' => now()->toDateString(),
            'due_at' => null,
            'amount' => 10,
            'currency_code' => 'THB',
            'status' => 'received',
        ]);

        app(CompanyMergeService::class)->mergeCompanies($source, $target, $user);

        $inv->refresh();
        $this->assertSame($pT->id, $inv->portal_id);
        $this->assertDatabaseMissing('portals', ['id' => $pS->id]);
    }
}
