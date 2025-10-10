<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SampleDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create Categories
        $categories = [
            ['name' => 'Electronics', 'description' => 'Electronic devices and accessories'],
            ['name' => 'Clothing', 'description' => 'Apparel and fashion items'],
            ['name' => 'Food & Beverages', 'description' => 'Food items and drinks'],
            ['name' => 'Books', 'description' => 'Books and educational materials'],
            ['name' => 'Home & Garden', 'description' => 'Home improvement and garden supplies'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }

        // Create Products
        $products = [
            // Electronics
            ['name' => 'Smartphone', 'sku' => 'ELE001', 'category_id' => 1, 'price' => 599.99, 'cost' => 400.00, 'stock_quantity' => 25, 'min_stock_level' => 5],
            ['name' => 'Laptop', 'sku' => 'ELE002', 'category_id' => 1, 'price' => 999.99, 'cost' => 700.00, 'stock_quantity' => 15, 'min_stock_level' => 3],
            ['name' => 'Headphones', 'sku' => 'ELE003', 'category_id' => 1, 'price' => 79.99, 'cost' => 50.00, 'stock_quantity' => 50, 'min_stock_level' => 10],
            ['name' => 'Tablet', 'sku' => 'ELE004', 'category_id' => 1, 'price' => 299.99, 'cost' => 200.00, 'stock_quantity' => 20, 'min_stock_level' => 5],
            
            // Clothing
            ['name' => 'T-Shirt', 'sku' => 'CLO001', 'category_id' => 2, 'price' => 19.99, 'cost' => 10.00, 'stock_quantity' => 100, 'min_stock_level' => 20],
            ['name' => 'Jeans', 'sku' => 'CLO002', 'category_id' => 2, 'price' => 49.99, 'cost' => 25.00, 'stock_quantity' => 75, 'min_stock_level' => 15],
            ['name' => 'Sneakers', 'sku' => 'CLO003', 'category_id' => 2, 'price' => 89.99, 'cost' => 50.00, 'stock_quantity' => 40, 'min_stock_level' => 8],
            
            // Food & Beverages
            ['name' => 'Coffee', 'sku' => 'FOO001', 'category_id' => 3, 'price' => 12.99, 'cost' => 8.00, 'stock_quantity' => 200, 'min_stock_level' => 50],
            ['name' => 'Energy Drink', 'sku' => 'FOO002', 'category_id' => 3, 'price' => 2.99, 'cost' => 1.50, 'stock_quantity' => 150, 'min_stock_level' => 30],
            ['name' => 'Chocolate Bar', 'sku' => 'FOO003', 'category_id' => 3, 'price' => 1.99, 'cost' => 1.00, 'stock_quantity' => 300, 'min_stock_level' => 100],
            
            // Books
            ['name' => 'Programming Book', 'sku' => 'BOO001', 'category_id' => 4, 'price' => 39.99, 'cost' => 20.00, 'stock_quantity' => 30, 'min_stock_level' => 5],
            ['name' => 'Novel', 'sku' => 'BOO002', 'category_id' => 4, 'price' => 14.99, 'cost' => 8.00, 'stock_quantity' => 60, 'min_stock_level' => 10],
            
            // Home & Garden
            ['name' => 'Plant Pot', 'sku' => 'HOM001', 'category_id' => 5, 'price' => 9.99, 'cost' => 5.00, 'stock_quantity' => 80, 'min_stock_level' => 15],
            ['name' => 'Garden Tool Set', 'sku' => 'HOM002', 'category_id' => 5, 'price' => 29.99, 'cost' => 15.00, 'stock_quantity' => 25, 'min_stock_level' => 5],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }

        // Create Customers
        $customers = [
            ['name' => 'John Doe', 'email' => 'john@example.com', 'phone' => '555-0101', 'address' => '123 Main St, City, State'],
            ['name' => 'Jane Smith', 'email' => 'jane@example.com', 'phone' => '555-0102', 'address' => '456 Oak Ave, City, State'],
            ['name' => 'Bob Johnson', 'email' => 'bob@example.com', 'phone' => '555-0103', 'address' => '789 Pine Rd, City, State'],
            ['name' => 'Alice Brown', 'email' => 'alice@example.com', 'phone' => '555-0104', 'address' => '321 Elm St, City, State'],
            ['name' => 'Charlie Wilson', 'email' => 'charlie@example.com', 'phone' => '555-0105', 'address' => '654 Maple Dr, City, State'],
            ['name' => 'Diana Davis', 'email' => 'diana@example.com', 'phone' => '555-0106', 'address' => '987 Cedar Ln, City, State'],
            ['name' => 'Frank Miller', 'email' => 'frank@example.com', 'phone' => '555-0107', 'address' => '147 Birch Way, City, State'],
            ['name' => 'Grace Taylor', 'email' => 'grace@example.com', 'phone' => '555-0108', 'address' => '258 Spruce St, City, State'],
        ];

        foreach ($customers as $customer) {
            Customer::create($customer);
        }
    }
}
