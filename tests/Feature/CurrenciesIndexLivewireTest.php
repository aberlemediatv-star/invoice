<?php

namespace Tests\Feature;

use App\Livewire\Currencies\Index;
use App\Models\ExchangeRate;
use App\Models\IntegrationSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class CurrenciesIndexLivewireTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_save_rate_settings_from_currencies_tab(): void
    {
        $this->seed(\Database\Seeders\CurrencySeeder::class);
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('rates_base_code', 'USD')
            ->set('sync_frequency', 'hourly')
            ->call('saveRateSettings')
            ->assertHasNoErrors();

        $base = IntegrationSetting::query()->where('config_key', 'currency.default_base')->firstOrFail();
        $frequency = IntegrationSetting::query()->where('config_key', 'currency.sync_frequency')->firstOrFail();

        $this->assertSame('USD', $base->value);
        $this->assertSame('hourly', $frequency->value);
    }

    public function test_sync_now_fetches_and_persists_latest_rates_for_selected_base(): void
    {
        $this->seed(\Database\Seeders\CurrencySeeder::class);
        $user = User::factory()->create();

        Http::fake([
            'https://api.frankfurter.dev/v1/latest*' => Http::response([
                'amount' => 1,
                'base' => 'USD',
                'date' => '2026-04-11',
                'rates' => [
                    'EUR' => 0.91,
                    'GBP' => 0.78,
                ],
            ], 200),
        ]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('rates_base_code', 'USD')
            ->call('syncRatesNow')
            ->assertHasNoErrors();

        $this->assertTrue(
            ExchangeRate::query()
                ->where('base_code', 'USD')
                ->where('quote_code', 'EUR')
                ->whereDate('rate_date', '2026-04-11')
                ->where('source', 'frankfurter')
                ->exists()
        );
        $this->assertTrue(
            ExchangeRate::query()
                ->where('base_code', 'USD')
                ->where('quote_code', 'GBP')
                ->whereDate('rate_date', '2026-04-11')
                ->where('source', 'frankfurter')
                ->exists()
        );
    }

    public function test_sync_now_can_be_run_twice_without_unique_constraint_error(): void
    {
        $this->seed(\Database\Seeders\CurrencySeeder::class);
        $user = User::factory()->create();

        Http::fake([
            'https://api.frankfurter.dev/v1/latest*' => Http::response([
                'amount' => 1,
                'base' => 'EUR',
                'date' => '2026-04-10',
                'rates' => [
                    'AUD' => 1.6561,
                    'USD' => 1.08,
                ],
            ], 200),
        ]);

        $component = Livewire::actingAs($user)
            ->test(Index::class)
            ->set('rates_base_code', 'EUR');

        $component->call('syncRatesNow')->assertHasNoErrors();
        $component->call('syncRatesNow')->assertHasNoErrors();

        $this->assertSame(2, ExchangeRate::query()->where('base_code', 'EUR')->whereDate('rate_date', '2026-04-10')->count());
    }
}
