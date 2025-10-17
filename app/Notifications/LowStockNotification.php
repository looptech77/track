<?php

namespace App\Notifications;

use App\Events\LowStockAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\DatabaseMessage;
use Illuminate\Notifications\Notification;

class LowStockNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public LowStockAlert $alert
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database', 'broadcast'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Low Stock Alert - ' . $this->alert->product->name)
            ->line('Product "' . $this->alert->product->name . '" is running low on stock.')
            ->line('Store: ' . $this->alert->store->name)
            ->line('Current Stock: ' . $this->alert->currentStock)
            ->line('Minimum Stock: ' . $this->alert->minStock)
            ->line('Shortage: ' . ($this->alert->minStock - $this->alert->currentStock))
            ->action('View Product', url('/products/' . $this->alert->product->id))
            ->line('Please restock this item as soon as possible.');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'low_stock',
            'product_id' => $this->alert->product->id,
            'product_name' => $this->alert->product->name,
            'product_sku' => $this->alert->product->sku,
            'store_id' => $this->alert->store->id,
            'store_name' => $this->alert->store->name,
            'current_stock' => $this->alert->currentStock,
            'min_stock' => $this->alert->minStock,
            'shortage' => $this->alert->minStock - $this->alert->currentStock,
            'message' => "Low stock alert for {$this->alert->product->name} at {$this->alert->store->name}",
        ];
    }

    public function toBroadcast(object $notifiable): array
    {
        return [
            'type' => 'low_stock',
            'title' => 'Low Stock Alert',
            'message' => "Product '{$this->alert->product->name}' is running low on stock at {$this->alert->store->name}",
            'data' => $this->toDatabase($notifiable),
        ];
    }
}