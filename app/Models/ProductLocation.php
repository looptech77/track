<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductLocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'location_id',
        'quantity',
        'reserved_quantity',
        'min_stock_level',
        'max_stock_level',
        'reorder_point',
        'bin_location',
        'last_counted_at',
        'last_movement_at'
    ];

    protected $casts = [
        'quantity' => 'integer',
        'reserved_quantity' => 'integer',
        'min_stock_level' => 'integer',
        'max_stock_level' => 'integer',
        'reorder_point' => 'integer',
        'last_counted_at' => 'datetime',
        'last_movement_at' => 'datetime'
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function getAvailableQuantityAttribute()
    {
        return $this->quantity - $this->reserved_quantity;
    }

    public function getIsLowStockAttribute()
    {
        return $this->quantity <= $this->min_stock_level;
    }

    public function getIsOverstockAttribute()
    {
        return $this->max_stock_level > 0 && $this->quantity > $this->max_stock_level;
    }

    public function getNeedsReorderAttribute()
    {
        return $this->reorder_point > 0 && $this->quantity <= $this->reorder_point;
    }

    public function getStockStatusAttribute()
    {
        if ($this->is_low_stock) {
            return 'low';
        } elseif ($this->is_overstock) {
            return 'overstock';
        } elseif ($this->needs_reorder) {
            return 'reorder';
        }
        return 'normal';
    }

    public function getStockStatusBadgeAttribute()
    {
        switch ($this->stock_status) {
            case 'low':
                return 'danger';
            case 'overstock':
                return 'warning';
            case 'reorder':
                return 'info';
            default:
                return 'success';
        }
    }

    public function adjustQuantity($adjustment, $reason = null)
    {
        $this->quantity += $adjustment;
        $this->last_movement_at = now();
        $this->save();

        // Log the adjustment
        StockMovement::create([
            'product_id' => $this->product_id,
            'location_id' => $this->location_id,
            'type' => $adjustment > 0 ? 'in' : 'out',
            'quantity' => abs($adjustment),
            'reason' => $reason,
            'reference_type' => 'adjustment',
            'user_id' => auth()->id()
        ]);
    }

    public function reserveQuantity($quantity)
    {
        if ($this->available_quantity >= $quantity) {
            $this->reserved_quantity += $quantity;
            $this->save();
            return true;
        }
        return false;
    }

    public function releaseReservedQuantity($quantity)
    {
        $releaseAmount = min($quantity, $this->reserved_quantity);
        $this->reserved_quantity -= $releaseAmount;
        $this->save();
        return $releaseAmount;
    }

    public function fulfillReservation($quantity)
    {
        $fulfillAmount = min($quantity, $this->reserved_quantity);
        $this->reserved_quantity -= $fulfillAmount;
        $this->quantity -= $fulfillAmount;
        $this->last_movement_at = now();
        $this->save();
        return $fulfillAmount;
    }

    // Scopes
    public function scopeLowStock($query)
    {
        return $query->whereRaw('quantity <= min_stock_level');
    }

    public function scopeOverstock($query)
    {
        return $query->whereRaw('max_stock_level > 0 AND quantity > max_stock_level');
    }

    public function scopeNeedsReorder($query)
    {
        return $query->whereRaw('reorder_point > 0 AND quantity <= reorder_point');
    }

    public function scopeForLocation($query, $locationId)
    {
        return $query->where('location_id', $locationId);
    }

    public function scopeForProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }
}