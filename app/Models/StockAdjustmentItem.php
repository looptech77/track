<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockAdjustmentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'stock_adjustment_id',
        'product_id',
        'current_quantity',
        'adjustment_quantity',
        'new_quantity',
        'notes'
    ];

    protected $casts = [
        'current_quantity' => 'integer',
        'adjustment_quantity' => 'integer',
        'new_quantity' => 'integer',
    ];

    // Relationships
    public function stockAdjustment()
    {
        return $this->belongsTo(StockAdjustment::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // Accessors
    public function getAdjustmentTypeAttribute()
    {
        if ($this->adjustment_quantity > 0) {
            return 'increase';
        } elseif ($this->adjustment_quantity < 0) {
            return 'decrease';
        }
        return 'no_change';
    }
}