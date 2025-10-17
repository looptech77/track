<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'location_id',
        'type',
        'quantity',
        'reason',
        'reference_type',
        'reference_id',
        'user_id',
        'notes',
        'cost_per_unit',
        'total_cost'
    ];

    protected $casts = [
        'quantity' => 'integer',
        'cost_per_unit' => 'decimal:2',
        'total_cost' => 'decimal:2'
    ];

    const TYPE_IN = 'in';
    const TYPE_OUT = 'out';
    const TYPE_TRANSFER = 'transfer';
    const TYPE_ADJUSTMENT = 'adjustment';

    const REASON_PURCHASE = 'purchase';
    const REASON_SALE = 'sale';
    const REASON_TRANSFER = 'transfer';
    const REASON_ADJUSTMENT = 'adjustment';
    const REASON_RETURN = 'return';
    const REASON_DAMAGE = 'damage';
    const REASON_THEFT = 'theft';
    const REASON_EXPIRED = 'expired';
    const REASON_COUNT = 'count';

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reference()
    {
        return $this->morphTo();
    }

    public function getFormattedTypeAttribute()
    {
        return ucfirst($this->type);
    }

    public function getFormattedReasonAttribute()
    {
        return ucfirst(str_replace('_', ' ', $this->reason));
    }

    public function getImpactAttribute()
    {
        return $this->type === self::TYPE_IN ? '+' . $this->quantity : '-' . $this->quantity;
    }

    // Scopes
    public function scopeForProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }

    public function scopeForLocation($query, $locationId)
    {
        return $query->where('location_id', $locationId);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByReason($query, $reason)
    {
        return $query->where('reason', $reason);
    }

    public function scopeInDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    public static function getTypes()
    {
        return [
            self::TYPE_IN => 'Stock In',
            self::TYPE_OUT => 'Stock Out',
            self::TYPE_TRANSFER => 'Transfer',
            self::TYPE_ADJUSTMENT => 'Adjustment'
        ];
    }

    public static function getReasons()
    {
        return [
            self::REASON_PURCHASE => 'Purchase',
            self::REASON_SALE => 'Sale',
            self::REASON_TRANSFER => 'Transfer',
            self::REASON_ADJUSTMENT => 'Adjustment',
            self::REASON_RETURN => 'Return',
            self::REASON_DAMAGE => 'Damage',
            self::REASON_THEFT => 'Theft',
            self::REASON_EXPIRED => 'Expired',
            self::REASON_COUNT => 'Stock Count'
        ];
    }
}