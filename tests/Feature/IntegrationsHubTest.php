<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Currency;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntegrationsHubTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_integrations_hub_renders_for_user_with_company(): void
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
        $user->companies()->syncWithoutDetaching([$company->id]);
        $user->forceFill(['current_company_id' => $company->id])->save();

        $response = $this->actingAs($user)->get(route('integrations.index'));

        $response->assertOk();
        $response->assertViewIs('integrations.index');
        $response->assertSee('QuickBooks', false);
        $response->assertSee('BuchhaltungsButler', false);
        $response->assertSee('Bexio', false);
        $response->assertSee('Visma eAccounting', false);
    }

    public function test_integrations_hub_renders_for_user_without_current_company(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('integrations.index'));

        $response->assertOk();
        $response->assertViewIs('integrations.index');
        $response->assertSee('Select a company first', false);
    }
}
