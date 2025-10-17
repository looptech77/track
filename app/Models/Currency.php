<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'symbol',
        'exchange_rate',
        'is_base',
        'is_active',
        'decimal_places'
    ];

    protected $casts = [
        'exchange_rate' => 'decimal:6',
        'is_base' => 'boolean',
        'is_active' => 'boolean',
        'decimal_places' => 'integer'
    ];

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public static function getBaseCurrency()
    {
        return static::where('is_base', true)->first();
    }

    public static function getActiveCurrencies()
    {
        return static::where('is_active', true)->orderBy('code')->get();
    }

    public function convertFromBase($amount)
    {
        if ($this->is_base) {
            return $amount;
        }
        
        return $amount * $this->exchange_rate;
    }

    public function convertToBase($amount)
    {
        if ($this->is_base) {
            return $amount;
        }
        
        return $amount / $this->exchange_rate;
    }

    public function formatAmount($amount)
    {
        return $this->symbol . number_format($amount, $this->decimal_places);
    }

    public function getFormattedExchangeRateAttribute()
    {
        return number_format($this->exchange_rate, 6);
    }

    // Scope for active currencies
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Scope for base currency
    public function scopeBase($query)
    {
        return $query->where('is_base', true);
    }
}