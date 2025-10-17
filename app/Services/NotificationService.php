<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    public function createNotification(
        string $type,
        string $title,
        string $message,
        array $data = [],
        ?User $user = null,
        string $priority = Notification::PRIORITY_MEDIUM,
        ?\DateTime $expiresAt = null
    ): Notification {
        return Notification::create([
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data,
            'user_id' => $user?->id,
            'priority' => $priority,
            'expires_at' => $expiresAt
        ]);
    }

    public function notifyLowStock(Product $product, ?User $user = null): void
    {
        $title = "Low Stock Alert: {$product->name}";
        $message = "Product '{$product->name}' is running low on stock. Current quantity: {$product->stock_quantity}, Minimum level: {$product->min_stock_level}";
        
        $data = [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'current_stock' => $product->stock_quantity,
            'min_stock_level' => $product->min_stock_level,
            'sku' => $product->sku
        ];

        $notification = $this->createNotification(
            Notification::TYPE_LOW_STOCK,
            $title,
            $message,
            $data,
            $user,
            Notification::PRIORITY_HIGH
        );

        $this->sendEmailNotification($notification);
    }

    public function notifyOutOfStock(Product $product, ?User $user = null): void
    {
        $title = "Out of Stock Alert: {$product->name}";
        $message = "Product '{$product->name}' is out of stock. Immediate restocking required.";
        
        $data = [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku
        ];

        $notification = $this->createNotification(
            Notification::TYPE_OUT_OF_STOCK,
            $title,
            $message,
            $data,
            $user,
            Notification::PRIORITY_URGENT
        );

        $this->sendEmailNotification($notification);
    }

    public function notifyOrderCreated(PurchaseOrder $order, ?User $user = null): void
    {
        $title = "Purchase Order Created: {$order->order_number}";
        $message = "A new purchase order has been created for {$order->supplier->name}. Total amount: \${$order->total_amount}";
        
        $data = [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'supplier_name' => $order->supplier->name,
            'total_amount' => $order->total_amount,
            'status' => $order->status
        ];

        $notification = $this->createNotification(
            Notification::TYPE_ORDER_CREATED,
            $title,
            $message,
            $data,
            $user,
            Notification::PRIORITY_MEDIUM
        );

        $this->sendEmailNotification($notification);
    }

    public function notifyOrderApproved(PurchaseOrder $order, ?User $user = null): void
    {
        $title = "Purchase Order Approved: {$order->order_number}";
        $message = "Purchase order {$order->order_number} has been approved and is ready for processing.";
        
        $data = [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'supplier_name' => $order->supplier->name,
            'total_amount' => $order->total_amount,
            'approved_by' => $order->approved_by,
            'approved_at' => $order->approved_at
        ];

        $notification = $this->createNotification(
            Notification::TYPE_ORDER_APPROVED,
            $title,
            $message,
            $data,
            $user,
            Notification::PRIORITY_MEDIUM
        );

        $this->sendEmailNotification($notification);
    }

    public function notifyOrderReceived(PurchaseOrder $order, ?User $user = null): void
    {
        $title = "Purchase Order Received: {$order->order_number}";
        $message = "Purchase order {$order->order_number} has been fully received and inventory has been updated.";
        
        $data = [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'supplier_name' => $order->supplier->name,
            'total_amount' => $order->total_amount,
            'received_at' => $order->received_at
        ];

        $notification = $this->createNotification(
            Notification::TYPE_ORDER_RECEIVED,
            $title,
            $message,
            $data,
            $user,
            Notification::PRIORITY_LOW
        );

        $this->sendEmailNotification($notification);
    }

    public function sendEmailNotification(Notification $notification): void
    {
        try {
            if (!$notification->user || !$notification->user->email) {
                Log::warning('Cannot send email notification: No user or email address', [
                    'notification_id' => $notification->id
                ]);
                return;
            }

            // Simple email sending - in production, you'd use proper mail templates
            Mail::raw($notification->message, function ($message) use ($notification) {
                $message->to($notification->user->email, $notification->user->name)
                       ->subject($notification->title);
            });
            
            $notification->markEmailSent();
            
        } catch (\Exception $e) {
            Log::error('Failed to send email notification', [
                'notification_id' => $notification->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    public function checkLowStockProducts(): void
    {
        $lowStockProducts = Product::where('track_stock', true)
            ->whereRaw('stock_quantity <= min_stock_level')
            ->where('stock_quantity', '>', 0)
            ->get();

        foreach ($lowStockProducts as $product) {
            // Check if we already sent a notification for this product recently
            $recentNotification = Notification::where('type', Notification::TYPE_LOW_STOCK)
                ->where('data->product_id', $product->id)
                ->where('created_at', '>=', now()->subHours(24))
                ->exists();

            if (!$recentNotification) {
                // Notify managers and admins
                $managers = User::whereIn('role', ['admin', 'manager'])->get();
                foreach ($managers as $manager) {
                    $this->notifyLowStock($product, $manager);
                }
            }
        }
    }

    public function getUnreadNotificationsForUser(User $user): \Illuminate\Database\Eloquent\Collection
    {
        return Notification::forUser($user->id)
            ->unread()
            ->notExpired()
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
    }

    public function markAllAsReadForUser(User $user): void
    {
        Notification::forUser($user->id)
            ->unread()
            ->update(['is_read' => true]);
    }
}