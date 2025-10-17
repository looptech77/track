<?php

namespace Database\Seeders;

use App\Models\Currency;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        $currencies = [
            [
                'code' => 'USD',
                'name' => 'US Dollar',
                'symbol' => '$',
                'exchange_rate' => 1.000000,
                'is_base' => true,
                'is_active' => true,
                'decimal_places' => 2
            ],
            [
                'code' => 'EUR',
                'name' => 'Euro',
                'symbol' => '€',
                'exchange_rate' => 0.850000,
                'is_base' => false,
                'is_active' => true,
                'decimal_places' => 2
            ],
            [
                'code' => 'GBP',
                'name' => 'British Pound Sterling',
                'symbol' => '£',
                'exchange_rate' => 0.730000,
                'is_base' => false,
                'is_active' => true,
                'decimal_places' => 2
            ],
            [
                'code' => 'JPY',
                'name' => 'Japanese Yen',
                'symbol' => '¥',
                'exchange_rate' => 110.000000,
                'is_base' => false,
                'is_active' => true,
                'decimal_places' => 0
            ],
            [
                'code' => 'CAD',
                'name' => 'Canadian Dollar',
                'symbol' => 'C$',
                'exchange_rate' => 1.250000,
                'is_base' => false,
                'is_active' => true,
                'decimal_places' => 2
            ],
            [
                'code' => 'AUD',
                'name' => 'Australian Dollar',
                'symbol' => 'A$',
                'exchange_rate' => 1.350000,
                'is_base' => false,
                'is_active' => true,
                'decimal_places' => 2
            ],
            [
                'code' => 'CHF',
                'name' => 'Swiss Franc',
                'symbol' => 'CHF',
                'exchange_rate' => 0.920000,
                'is_base' => false,
                'is_active' => true,
                'decimal_places' => 2
            ],
            [
                'code' => 'CNY',
                'name' => 'Chinese Yuan',
                'symbol' => '¥',
                'exchange_rate' => 6.450000,
                'is_base' => false,
                'is_active' => true,
                'decimal_places' => 2
            ],
            [
                'code' => 'INR',
                'name' => 'Indian Rupee',
                'symbol' => '₹',
                'exchange_rate' => 74.500000,
                'is_base' => false,
                'is_active' => true,
                'decimal_places' => 2
            ],
            [
                'code' => 'BRL',
                'name' => 'Brazilian Real',
                'symbol' => 'R$',
                'exchange_rate' => 5.200000,
                'is_base' => false,
                'is_active' => true,
                'decimal_places' => 2
            ]
        ];

        foreach ($currencies as $currency) {
            Currency::firstOrCreate(
                ['code' => $currency['code']],
                $currency
            );
        }
    }
}