<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Currency;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(CurrencySeeder::class);
        $this->call(RolePermissionSeeder::class);

        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'locale' => 'en',
        ]);

        $eur = Currency::query()->where('code', 'EUR')->firstOrFail();

        $company = Company::query()->create([
            'name' => 'Demo Company',
            'country_code' => 'DE',
            'default_locale' => 'en',
            'base_currency_id' => $eur->id,
        ]);

        $user->forceFill(['current_company_id' => $company->id])->save();
        $user->companies()->syncWithoutDetaching([$company->id]);
        $user->assignRole('super-admin');
    }
}
