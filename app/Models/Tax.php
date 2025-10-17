<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tax extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'rate',
        'type',
        'is_active',
        'is_inclusive',
        'description',
        'applies_to'
    ];

    protected $casts = [
        'rate' => 'decimal:4',
        'is_active' => 'boolean',
        'is_inclusive' => 'boolean',
        'applies_to' => 'array'
    ];

    const TYPE_PERCENTAGE = 'percentage';
    const TYPE_FIXED = 'fixed';

    const APPLIES_TO_PRODUCTS = 'products';
    const APPLIES_TO_SERVICES = 'services';
    const APPLIES_TO_SHIPPING = 'shipping';
    const APPLIES_TO_ALL = 'all';

    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_taxes');
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'category_taxes');
    }

    public function calculateTax($amount)
    {
        if ($this->type === self::TYPE_PERCENTAGE) {
            return $amount * ($this->rate / 100);
        } else {
            return $this->rate;
        }
    }

    public function calculateTaxInclusiveAmount($amount)
    {
        if ($this->is_inclusive) {
            if ($this->type === self::TYPE_PERCENTAGE) {
                return $amount / (1 + ($this->rate / 100));
            } else {
                return $amount - $this->rate;
            }
        }
        
        return $amount;
    }

    public function calculateTaxExclusiveAmount($amount)
    {
        if (!$this->is_inclusive) {
            return $amount + $this->calculateTax($amount);
        }
        
        return $amount;
    }

    public function getFormattedRateAttribute()
    {
        if ($this->type === self::TYPE_PERCENTAGE) {
            return number_format($this->rate, 2) . '%';
        } else {
            return '$' . number_format($this->rate, 2);
        }
    }

    public function getTypeDisplayAttribute()
    {
        return match($this->type) {
            self::TYPE_PERCENTAGE => 'Percentage',
            self::TYPE_FIXED => 'Fixed Amount',
            default => ucfirst($this->type)
        };
    }

    public function getAppliesToDisplayAttribute()
    {
        if (empty($this->applies_to)) {
            return 'All Items';
        }
        
        return implode(', ', array_map('ucfirst', $this->applies_to));
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopePercentage($query)
    {
        return $query->where('type', self::TYPE_PERCENTAGE);
    }

    public function scopeFixed($query)
    {
        return $query->where('type', self::TYPE_FIXED);
    }

    public function scopeInclusive($query)
    {
        return $query->where('is_inclusive', true);
    }

    public function scopeExclusive($query)
    {
        return $query->where('is_inclusive', false);
    }

    public static function getTypes()
    {
        return [
            self::TYPE_PERCENTAGE => 'Percentage',
            self::TYPE_FIXED => 'Fixed Amount'
        ];
    }

    public static function getAppliesTo()
    {
        return [
            self::APPLIES_TO_ALL => 'All Items',
            self::APPLIES_TO_PRODUCTS => 'Products Only',
            self::APPLIES_TO_SERVICES => 'Services Only',
            self::APPLIES_TO_SHIPPING => 'Shipping Only'
        ];
    }
}