<?php

namespace App\Events;

use App\Models\Sale;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SaleCreated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Sale $sale
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('store.' . $this->sale->store_id),
            new PrivateChannel('user.' . $this->sale->user_id),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->sale->id,
            'total' => $this->sale->total,
            'customer' => $this->sale->customer?->name,
            'items_count' => $this->sale->items->count(),
            'created_at' => $this->sale->created_at->toISOString(),
            'payment_status' => $this->sale->payment_status,
        ];
    }

    public function broadcastAs(): string
    {
        return 'sale.created';
    }
}