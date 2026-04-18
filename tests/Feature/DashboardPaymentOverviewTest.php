<?php

namespace Tests\Feature;

use App\Enums\InvoiceDirection;
use App\Livewire\Dashboard\PaymentOverview;
use App\Models\Company;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardPaymentOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_overdue_count_for_current_company(): void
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

        Invoice::query()->create([
            'company_id' => $company->id,
            'portal_id' => null,
            'invoice_direction' => InvoiceDirection::Eingang,
            'supplier_name' => 'S',
            'invoice_number' => 'O-1',
            'issued_at' => now()->subDays(30)->toDateString(),
            'due_at' => now()->subDays(3)->toDateString(),
            'amount' => 1,
            'currency_code' => 'EUR',
            'status' => 'received',
            'content_hash' => hash('sha256', 'o-1'),
            'pdf_path' => null,
            'metadata' => [],
        ]);

        Livewire::actingAs($user)
            ->test(PaymentOverview::class)
            ->assertViewHas('overdueCount', 1)
            ->assertSee('O-1');
    }
}
