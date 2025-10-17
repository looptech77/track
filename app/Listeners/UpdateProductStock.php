<?php

namespace App\Listeners;

use App\Events\LowStockAlert;
use App\Events\SaleCreated;
use App\Models\StockMovement;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class UpdateProductStock implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(SaleCreated $event): void
    {
        $sale = $event->sale;

        foreach ($sale->items as $item) {
            $product = $item->product;
            $store = $sale->store;

            // Update stock
            $stockMovement = StockMovement::create([
                'product_id' => $product->id,
                'store_id' => $store->id,
                'type' => 'sale',
                'quantity' => -$item->quantity,
                'reference_type' => 'sale',
                'reference_id' => $sale->id,
                'notes' => "Sale #{$sale->id}",
                'user_id' => $sale->user_id,
            ]);

            // Check for low stock
            $currentStock = $product->getCurrentStock($store->id);
            if ($product->min_stock && $currentStock <= $product->min_stock) {
                event(new LowStockAlert($product, $store, $currentStock, $product->min_stock));
            }
        }
    }

    public function failed(SaleCreated $event, \Throwable $exception): void
    {
        \Log::error('Failed to update product stock for sale: ' . $event->sale->id, [
            'exception' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString()
        ]);
    }
}