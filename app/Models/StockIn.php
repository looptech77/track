<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockIn extends Model
{
    protected $fillable = [
        'reference_number',
        'supplier_id',
        'user_id',
        'total_amount',
        'status',
        'notes',
        'received_date'
    ,
        'store_id'
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'received_date' => 'date'
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function stockInItems(): HasMany
    {
        return $this->hasMany(StockInItem::class);
    }

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($stockIn) {
            if (!$stockIn->reference_number) {
                $stockIn->reference_number = 'SI-' . date('Ymd') . '-' . str_pad(StockIn::whereDate('created_at', today())->count() + 1, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}