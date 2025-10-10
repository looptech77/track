<?php

namespace Database\Seeders;

use App\Models\StockIn;
use App\Models\StockInItem;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class StockInSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = Supplier::all();
        $products = Product::all();
        $users = User::all();

        if ($suppliers->isEmpty() || $products->isEmpty() || $users->isEmpty()) {
            return;
        }

        $stockIns = [
            [
                'supplier_id' => $suppliers->first()->id,
                'user_id' => $users->first()->id,
                'status' => 'received',
                'notes' => 'Monthly inventory restock',
                'received_date' => now()->subDays(5),
                'created_at' => now()->subDays(7)
            ],
            [
                'supplier_id' => $suppliers->skip(1)->first()->id,
                'user_id' => $users->first()->id,
                'status' => 'pending',
                'notes' => 'Electronics order pending delivery',
                'received_date' => null,
                'created_at' => now()->subDays(3)
            ],
            [
                'supplier_id' => $suppliers->skip(2)->first()->id,
                'user_id' => $users->first()->id,
                'status' => 'received',
                'notes' => 'Office supplies delivery',
                'received_date' => now()->subDays(10),
                'created_at' => now()->subDays(12)
            ],
            [
                'supplier_id' => $suppliers->first()->id,
                'user_id' => $users->first()->id,
                'status' => 'cancelled',
                'notes' => 'Order cancelled due to supplier issues',
                'received_date' => null,
                'created_at' => now()->subDays(15)
            ]
        ];

        foreach ($stockIns as $stockInData) {
            $stockIn = StockIn::create($stockInData);
            
            // Add random stock in items
            $randomProducts = $products->random(rand(2, 5));
            $totalAmount = 0;
            
            foreach ($randomProducts as $product) {
                $quantity = rand(10, 100);
                $unitCost = $product->cost ?? rand(5, 50);
                $totalCost = $quantity * $unitCost;
                $totalAmount += $totalCost;
                
                StockInItem::create([
                    'stock_in_id' => $stockIn->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'total_cost' => $totalCost
                ]);
            }
            
            // Update the total amount
            $stockIn->update(['total_amount' => $totalAmount]);
        }
    }
}