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
                'notes' => 'Primary technology supplier',
                'default_lead_time_days' => 5.0,
                'minimum_order_amount' => 500.00,
                'payment_terms' => 'Net 30',
                'preferred_categories' => json_encode(['Electronics', 'Technology']),
                'auto_order_enabled' => true,
                'status' => 'active'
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
                'notes' => 'Electronics and accessories supplier',
                'default_lead_time_days' => 7.0,
                'minimum_order_amount' => 1000.00,
                'payment_terms' => 'Net 45',
                'preferred_categories' => json_encode(['Electronics', 'Accessories']),
                'auto_order_enabled' => true,
                'status' => 'active'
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
                'notes' => 'Office supplies and stationery',
                'default_lead_time_days' => 3.0,
                'minimum_order_amount' => 200.00,
                'payment_terms' => 'Net 15',
                'preferred_categories' => json_encode(['Office Supplies', 'Stationery']),
                'auto_order_enabled' => true,
                'status' => 'active'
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
                'notes' => 'Fashion and apparel supplier - currently inactive',
                'default_lead_time_days' => 14.0,
                'minimum_order_amount' => 2000.00,
                'payment_terms' => 'Net 60',
                'preferred_categories' => json_encode(['Fashion', 'Apparel']),
                'auto_order_enabled' => false,
                'status' => 'inactive'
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
                'notes' => 'Home improvement and garden supplies',
                'default_lead_time_days' => 10.0,
                'minimum_order_amount' => 750.00,
                'payment_terms' => 'Net 30',
                'preferred_categories' => json_encode(['Home & Garden', 'Tools']),
                'auto_order_enabled' => true,
                'status' => 'active'
            ]
        ];

        foreach ($suppliers as $supplier) {
            Supplier::create($supplier);
        }
    }
}