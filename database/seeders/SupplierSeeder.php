<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = [
            [
                'name' => 'Tech Solutions Inc.',
                'email' => 'contact@techsolutions.com',
                'phone' => '+1-555-0101',
                'address' => '123 Tech Street',
                'city' => 'San Francisco',
                'state' => 'CA',
                'zip' => '94105',
                'country' => 'USA',
                'contact_person' => 'John Smith',
                'tax_number' => 'TAX123456',
                'is_active' => true,
                'notes' => 'Primary technology supplier'
            ],
            [
                'name' => 'Global Electronics Ltd.',
                'email' => 'sales@globalelectronics.com',
                'phone' => '+1-555-0202',
                'address' => '456 Electronics Ave',
                'city' => 'New York',
                'state' => 'NY',
                'zip' => '10001',
                'country' => 'USA',
                'contact_person' => 'Sarah Johnson',
                'tax_number' => 'TAX789012',
                'is_active' => true,
                'notes' => 'Electronics and accessories supplier'
            ],
            [
                'name' => 'Office Supplies Co.',
                'email' => 'orders@officesupplies.com',
                'phone' => '+1-555-0303',
                'address' => '789 Office Blvd',
                'city' => 'Chicago',
                'state' => 'IL',
                'zip' => '60601',
                'country' => 'USA',
                'contact_person' => 'Mike Davis',
                'tax_number' => 'TAX345678',
                'is_active' => true,
                'notes' => 'Office supplies and stationery'
            ],
            [
                'name' => 'Fashion Forward Inc.',
                'email' => 'wholesale@fashionforward.com',
                'phone' => '+1-555-0404',
                'address' => '321 Fashion District',
                'city' => 'Los Angeles',
                'state' => 'CA',
                'zip' => '90210',
                'country' => 'USA',
                'contact_person' => 'Lisa Wilson',
                'tax_number' => 'TAX901234',
                'is_active' => false,
                'notes' => 'Fashion and apparel supplier - currently inactive'
            ],
            [
                'name' => 'Home & Garden Supplies',
                'email' => 'info@homegardenplus.com',
                'phone' => '+1-555-0505',
                'address' => '654 Garden Way',
                'city' => 'Seattle',
                'state' => 'WA',
                'zip' => '98101',
                'country' => 'USA',
                'contact_person' => 'Robert Brown',
                'tax_number' => 'TAX567890',
                'is_active' => true,
                'notes' => 'Home improvement and garden supplies'
            ]
        ];

        foreach ($suppliers as $supplier) {
            Supplier::create($supplier);
        }
    }
}