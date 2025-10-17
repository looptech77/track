<?php

namespace App\Events;

use App\Models\Product;
use App\Models\Store;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LowStockAlert implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Product $product,
        public Store $store,
        public int $currentStock,
        public int $minStock
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('store.' . $this->store->id),
            new Channel('low-stock-alerts'),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
            'product_sku' => $this->product->sku,
            'store_id' => $this->store->id,
            'store_name' => $this->store->name,
            'current_stock' => $this->currentStock,
            'min_stock' => $this->minStock,
            'shortage' => $this->minStock - $this->currentStock,
            'timestamp' => now()->toISOString(),
        ];
    }

    public function broadcastAs(): string
    {
        return 'stock.low';
    }
}