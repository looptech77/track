<?php

namespace App\Listeners;

use App\Events\LowStockAlert;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Notification;

class SendLowStockNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(LowStockAlert $event): void
    {
        // Get users who should receive low stock notifications
        $users = User::whereHas('roles', function ($query) {
            $query->whereIn('name', ['admin', 'manager', 'inventory-manager']);
        })->orWhereHas('permissions', function ($query) {
            $query->where('name', 'receive stock alerts');
        })->get();

        // Also notify users assigned to this store
        $storeUsers = $event->store->users()->get();
        $users = $users->merge($storeUsers)->unique('id');

        Notification::send($users, new LowStockNotification($event));
    }

    public function failed(LowStockAlert $event, \Throwable $exception): void
    {
        \Log::error('Failed to send low stock notification', [
            'product_id' => $event->product->id,
            'store_id' => $event->store->id,
            'exception' => $exception->getMessage(),
        ]);
    }
}