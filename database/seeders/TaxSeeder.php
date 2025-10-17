<?php

namespace Database\Seeders;

use App\Models\Tax;
use Illuminate\Database\Seeder;

class TaxSeeder extends Seeder
{
    public function run(): void
    {
        $taxes = [
            [
                'name' => 'Sales Tax',
                'rate' => 8.25,
                'type' => 'percentage',
                'is_active' => true,
                'is_inclusive' => false,
                'description' => 'Standard sales tax applied to most products',
                'applies_to' => ['products']
            ],
            [
                'name' => 'VAT',
                'rate' => 20.00,
                'type' => 'percentage',
                'is_active' => true,
                'is_inclusive' => true,
                'description' => 'Value Added Tax (inclusive)',
                'applies_to' => ['all']
            ],
            [
                'name' => 'Service Tax',
                'rate' => 15.00,
                'type' => 'percentage',
                'is_active' => true,
                'is_inclusive' => false,
                'description' => 'Tax applied to services',
                'applies_to' => ['services']
            ],
            [
                'name' => 'Luxury Tax',
                'rate' => 25.00,
                'type' => 'percentage',
                'is_active' => true,
                'is_inclusive' => false,
                'description' => 'Additional tax for luxury items',
                'applies_to' => ['products']
            ],
            [
                'name' => 'Environmental Fee',
                'rate' => 2.50,
                'type' => 'fixed',
                'is_active' => true,
                'is_inclusive' => false,
                'description' => 'Fixed environmental fee per item',
                'applies_to' => ['products']
            ],
            [
                'name' => 'GST',
                'rate' => 10.00,
                'type' => 'percentage',
                'is_active' => true,
                'is_inclusive' => true,
                'description' => 'Goods and Services Tax',
                'applies_to' => ['all']
            ],
            [
                'name' => 'Import Duty',
                'rate' => 12.50,
                'type' => 'percentage',
                'is_active' => false,
                'is_inclusive' => false,
                'description' => 'Tax on imported goods',
                'applies_to' => ['products']
            ],
            [
                'name' => 'Shipping Tax',
                'rate' => 5.00,
                'type' => 'percentage',
                'is_active' => true,
                'is_inclusive' => false,
                'description' => 'Tax applied to shipping costs',
                'applies_to' => ['shipping']
            ]
        ];

        foreach ($taxes as $tax) {
            Tax::firstOrCreate(
                ['name' => $tax['name']],
                $tax
            );
        }
    }
}