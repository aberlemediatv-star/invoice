<?php

namespace Database\Seeders;

use App\Models\Currency;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€', 'decimal_places' => 2],
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'decimal_places' => 2],
            ['code' => 'GBP', 'name' => 'British Pound', 'symbol' => '£', 'decimal_places' => 2],
            ['code' => 'JPY', 'name' => 'Japanese Yen', 'symbol' => '¥', 'decimal_places' => 0],
            ['code' => 'CAD', 'name' => 'Canadian Dollar', 'symbol' => 'CA$', 'decimal_places' => 2],
            ['code' => 'AUD', 'name' => 'Australian Dollar', 'symbol' => 'A$', 'decimal_places' => 2],
            ['code' => 'CHF', 'name' => 'Swiss Franc', 'symbol' => 'CHF', 'decimal_places' => 2],
            ['code' => 'CNY', 'name' => 'Chinese Yuan', 'symbol' => 'CN¥', 'decimal_places' => 2],
            ['code' => 'HKD', 'name' => 'Hong Kong Dollar', 'symbol' => 'HK$', 'decimal_places' => 2],
            ['code' => 'SGD', 'name' => 'Singapore Dollar', 'symbol' => 'S$', 'decimal_places' => 2],
            ['code' => 'NZD', 'name' => 'New Zealand Dollar', 'symbol' => 'NZ$', 'decimal_places' => 2],
            ['code' => 'SEK', 'name' => 'Swedish Krona', 'symbol' => 'kr', 'decimal_places' => 2],
            ['code' => 'NOK', 'name' => 'Norwegian Krone', 'symbol' => 'kr', 'decimal_places' => 2],
            ['code' => 'DKK', 'name' => 'Danish Krone', 'symbol' => 'kr', 'decimal_places' => 2],
            ['code' => 'PLN', 'name' => 'Polish Zloty', 'symbol' => 'zl', 'decimal_places' => 2],
            ['code' => 'CZK', 'name' => 'Czech Koruna', 'symbol' => 'Kc', 'decimal_places' => 2],
            ['code' => 'HUF', 'name' => 'Hungarian Forint', 'symbol' => 'Ft', 'decimal_places' => 2],
            ['code' => 'RON', 'name' => 'Romanian Leu', 'symbol' => 'lei', 'decimal_places' => 2],
            ['code' => 'BGN', 'name' => 'Bulgarian Lev', 'symbol' => 'lv', 'decimal_places' => 2],
            ['code' => 'TRY', 'name' => 'Turkish Lira', 'symbol' => 'TRY', 'decimal_places' => 2],
            ['code' => 'RUB', 'name' => 'Russian Ruble', 'symbol' => 'RUB', 'decimal_places' => 2],
            ['code' => 'UAH', 'name' => 'Ukrainian Hryvnia', 'symbol' => 'UAH', 'decimal_places' => 2],
            ['code' => 'ILS', 'name' => 'Israeli New Shekel', 'symbol' => 'NIS', 'decimal_places' => 2],
            ['code' => 'AED', 'name' => 'UAE Dirham', 'symbol' => 'AED', 'decimal_places' => 2],
            ['code' => 'SAR', 'name' => 'Saudi Riyal', 'symbol' => 'SAR', 'decimal_places' => 2],
            ['code' => 'QAR', 'name' => 'Qatari Riyal', 'symbol' => 'QAR', 'decimal_places' => 2],
            ['code' => 'KWD', 'name' => 'Kuwaiti Dinar', 'symbol' => 'KWD', 'decimal_places' => 3],
            ['code' => 'BHD', 'name' => 'Bahraini Dinar', 'symbol' => 'BHD', 'decimal_places' => 3],
            ['code' => 'OMR', 'name' => 'Omani Rial', 'symbol' => 'OMR', 'decimal_places' => 3],
            ['code' => 'INR', 'name' => 'Indian Rupee', 'symbol' => 'INR', 'decimal_places' => 2],
            ['code' => 'PKR', 'name' => 'Pakistani Rupee', 'symbol' => 'PKR', 'decimal_places' => 2],
            ['code' => 'IDR', 'name' => 'Indonesian Rupiah', 'symbol' => 'IDR', 'decimal_places' => 2],
            ['code' => 'MYR', 'name' => 'Malaysian Ringgit', 'symbol' => 'MYR', 'decimal_places' => 2],
            ['code' => 'PHP', 'name' => 'Philippine Peso', 'symbol' => 'PHP', 'decimal_places' => 2],
            ['code' => 'VND', 'name' => 'Vietnamese Dong', 'symbol' => 'VND', 'decimal_places' => 0],
            ['code' => 'THB', 'name' => 'Thai Baht', 'symbol' => '฿', 'decimal_places' => 2],
            ['code' => 'KRW', 'name' => 'South Korean Won', 'symbol' => 'KRW', 'decimal_places' => 0],
            ['code' => 'TWD', 'name' => 'New Taiwan Dollar', 'symbol' => 'NT$', 'decimal_places' => 2],
            ['code' => 'MXN', 'name' => 'Mexican Peso', 'symbol' => 'MX$', 'decimal_places' => 2],
            ['code' => 'BRL', 'name' => 'Brazilian Real', 'symbol' => 'R$', 'decimal_places' => 2],
            ['code' => 'ARS', 'name' => 'Argentine Peso', 'symbol' => 'ARS', 'decimal_places' => 2],
            ['code' => 'CLP', 'name' => 'Chilean Peso', 'symbol' => 'CLP', 'decimal_places' => 0],
            ['code' => 'COP', 'name' => 'Colombian Peso', 'symbol' => 'COP', 'decimal_places' => 2],
            ['code' => 'PEN', 'name' => 'Peruvian Sol', 'symbol' => 'PEN', 'decimal_places' => 2],
            ['code' => 'UYU', 'name' => 'Uruguayan Peso', 'symbol' => 'UYU', 'decimal_places' => 2],
            ['code' => 'ZAR', 'name' => 'South African Rand', 'symbol' => 'ZAR', 'decimal_places' => 2],
            ['code' => 'NGN', 'name' => 'Nigerian Naira', 'symbol' => 'NGN', 'decimal_places' => 2],
            ['code' => 'EGP', 'name' => 'Egyptian Pound', 'symbol' => 'EGP', 'decimal_places' => 2],
            ['code' => 'KES', 'name' => 'Kenyan Shilling', 'symbol' => 'KES', 'decimal_places' => 2],
            ['code' => 'MAD', 'name' => 'Moroccan Dirham', 'symbol' => 'MAD', 'decimal_places' => 2],
            ['code' => 'KZT', 'name' => 'Kazakhstani Tenge', 'symbol' => 'KZT', 'decimal_places' => 2],
            ['code' => 'GEL', 'name' => 'Georgian Lari', 'symbol' => 'GEL', 'decimal_places' => 2],
            ['code' => 'ISK', 'name' => 'Icelandic Krona', 'symbol' => 'ISK', 'decimal_places' => 0],
        ];

        foreach ($rows as $row) {
            Currency::query()->updateOrCreate(
                ['code' => $row['code']],
                $row + ['is_active' => true]
            );
        }
    }
}
