<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'title',
        'message',
        'data',
        'user_id',
        'is_read',
        'is_email_sent',
        'email_sent_at',
        'priority',
        'expires_at'
    ];

    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
        'is_email_sent' => 'boolean',
        'email_sent_at' => 'datetime',
        'expires_at' => 'datetime'
    ];

    const TYPE_LOW_STOCK = 'low_stock';
    const TYPE_OUT_OF_STOCK = 'out_of_stock';
    const TYPE_ORDER_CREATED = 'order_created';
    const TYPE_ORDER_APPROVED = 'order_approved';
    const TYPE_ORDER_RECEIVED = 'order_received';
    const TYPE_SALE_COMPLETED = 'sale_completed';
    const TYPE_PAYMENT_RECEIVED = 'payment_received';
    const TYPE_SYSTEM_ALERT = 'system_alert';

    const PRIORITY_LOW = 'low';
    const PRIORITY_MEDIUM = 'medium';
    const PRIORITY_HIGH = 'high';
    const PRIORITY_URGENT = 'urgent';

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function markAsRead()
    {
        $this->update(['is_read' => true]);
    }

    public function markEmailSent()
    {
        $this->update([
            'is_email_sent' => true,
            'email_sent_at' => now()
        ]);
    }

    public function getPriorityBadgeAttribute()
    {
        return match($this->priority) {
            self::PRIORITY_URGENT => 'danger',
            self::PRIORITY_HIGH => 'warning',
            self::PRIORITY_MEDIUM => 'info',
            default => 'secondary'
        };
    }

    public function getTypeBadgeAttribute()
    {
        return match($this->type) {
            self::TYPE_LOW_STOCK, self::TYPE_OUT_OF_STOCK => 'warning',
            self::TYPE_ORDER_CREATED, self::TYPE_ORDER_APPROVED => 'info',
            self::TYPE_ORDER_RECEIVED => 'success',
            self::TYPE_SALE_COMPLETED, self::TYPE_PAYMENT_RECEIVED => 'success',
            self::TYPE_SYSTEM_ALERT => 'danger',
            default => 'secondary'
        };
    }

    public function getFormattedTypeAttribute()
    {
        return match($this->type) {
            self::TYPE_LOW_STOCK => 'Low Stock Alert',
            self::TYPE_OUT_OF_STOCK => 'Out of Stock Alert',
            self::TYPE_ORDER_CREATED => 'Order Created',
            self::TYPE_ORDER_APPROVED => 'Order Approved',
            self::TYPE_ORDER_RECEIVED => 'Order Received',
            self::TYPE_SALE_COMPLETED => 'Sale Completed',
            self::TYPE_PAYMENT_RECEIVED => 'Payment Received',
            self::TYPE_SYSTEM_ALERT => 'System Alert',
            default => ucfirst(str_replace('_', ' ', $this->type))
        };
    }

    // Scopes
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    public function scopeNotExpired($query)
    {
        return $query->where(function($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        });
    }

    public function scopeEmailNotSent($query)
    {
        return $query->where('is_email_sent', false);
    }

    public static function getTypes()
    {
        return [
            self::TYPE_LOW_STOCK => 'Low Stock Alert',
            self::TYPE_OUT_OF_STOCK => 'Out of Stock Alert',
            self::TYPE_ORDER_CREATED => 'Order Created',
            self::TYPE_ORDER_APPROVED => 'Order Approved',
            self::TYPE_ORDER_RECEIVED => 'Order Received',
            self::TYPE_SALE_COMPLETED => 'Sale Completed',
            self::TYPE_PAYMENT_RECEIVED => 'Payment Received',
            self::TYPE_SYSTEM_ALERT => 'System Alert'
        ];
    }

    public static function getPriorities()
    {
        return [
            self::PRIORITY_LOW => 'Low',
            self::PRIORITY_MEDIUM => 'Medium',
            self::PRIORITY_HIGH => 'High',
            self::PRIORITY_URGENT => 'Urgent'
        ];
    }
}