<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'date',
        'location_id',
        'reason',
        'notes',
        'store_id',
        'created_by'
    ];

    protected $casts = [
        'date' => 'date',
    ];

    const REASON_DAMAGED = 'damaged';
    const REASON_EXPIRED = 'expired';
    const REASON_LOST = 'lost';
    const REASON_FOUND = 'found';
    const REASON_CORRECTION = 'correction';
    const REASON_OTHER = 'other';

    // Relationships
    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items()
    {
        return $this->hasMany(StockAdjustmentItem::class);
    }

    // Scopes
    public function scopeForStore($query, $storeId)
    {
        return $query->where('store_id', $storeId);
    }

    public function scopeByReason($query, $reason)
    {
        return $query->where('reason', $reason);
    }

    // Accessors
    public function getTotalProductsAttribute()
    {
        return $this->items()->count();
    }

    public function getTotalAdjustmentAttribute()
    {
        return $this->items()->sum('adjustment_quantity');
    }

    // Methods
    public static function generateCode()
    {
        $prefix = 'STA_';
        $randomString = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789'), 0, 10);
        return $prefix . $randomString;
    }

    public static function getReasons()
    {
        return [
            self::REASON_DAMAGED => 'Damaged',
            self::REASON_EXPIRED => 'Expired',
            self::REASON_LOST => 'Lost',
            self::REASON_FOUND => 'Found',
            self::REASON_CORRECTION => 'Correction',
            self::REASON_OTHER => 'Other',
        ];
    }
}