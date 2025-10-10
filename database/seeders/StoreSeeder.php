<?php

namespace Database\Seeders;

use App\Models\Store;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class StoreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $stores = [
            [
                'name' => 'Main Store',
                'code' => 'MAIN',
                'address' => '123 Main Street',
                'city' => 'New York',
                'state' => 'NY',
                'zip_code' => '10001',
                'phone' => '+1-555-0123',
                'email' => 'main@trackpos.com',
                'manager_name' => 'John Smith',
                'tax_rate' => 8.25,
                'is_active' => true,
                'is_default' => true,
            ],
            [
                'name' => 'Downtown Branch',
                'code' => 'DOWN',
                'address' => '456 Downtown Ave',
                'city' => 'New York',
                'state' => 'NY',
                'zip_code' => '10002',
                'phone' => '+1-555-0124',
                'email' => 'downtown@trackpos.com',
                'manager_name' => 'Sarah Johnson',
                'tax_rate' => 8.25,
                'is_active' => true,
                'is_default' => false,
            ],
            [
                'name' => 'Uptown Store',
                'code' => 'UP',
                'address' => '789 Uptown Blvd',
                'city' => 'New York',
                'state' => 'NY',
                'zip_code' => '10003',
                'phone' => '+1-555-0125',
                'email' => 'uptown@trackpos.com',
                'manager_name' => 'Mike Davis',
                'tax_rate' => 8.25,
                'is_active' => true,
                'is_default' => false,
            ],
            [
                'name' => 'West Side Location',
                'code' => 'WEST',
                'address' => '321 West Side Dr',
                'city' => 'New York',
                'state' => 'NY',
                'zip_code' => '10004',
                'phone' => '+1-555-0126',
                'email' => 'westside@trackpos.com',
                'manager_name' => 'Lisa Wilson',
                'tax_rate' => 8.25,
                'is_active' => false, // Inactive store for testing
                'is_default' => false,
            ]
        ];

        foreach ($stores as $store) {
            Store::create($store);
        }
    }
}
