<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoyaltyTier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'min_spending',
        'points_multiplier',
        'discount_percentage',
        'benefits',
        'color',
        'icon',
        'is_active',
        'sort_order'
    ];

    protected $casts = [
        'min_spending' => 'decimal:2',
        'points_multiplier' => 'decimal:2',
        'discount_percentage' => 'decimal:2',
        'benefits' => 'array',
        'is_active' => 'boolean'
    ];

    /**
     * Get the customer loyalty accounts for this tier
     */
    public function customerLoyaltyAccounts(): HasMany
    {
        return $this->hasMany(CustomerLoyaltyAccount::class);
    }

    /**
     * Scope for active tiers
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for ordering by sort order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('min_spending');
    }

    /**
     * Get the next tier based on spending
     */
    public function getNextTier()
    {
        return static::active()
            ->where('min_spending', '>', $this->min_spending)
            ->orderBy('min_spending')
            ->first();
    }

    /**
     * Check if a customer qualifies for this tier
     */
    public function customerQualifies($lifetimeSpending)
    {
        return $lifetimeSpending >= $this->min_spending;
    }

    /**
     * Get formatted benefits list
     */
    public function getFormattedBenefitsAttribute()
    {
        if (!$this->benefits) {
            return [];
        }

        return collect($this->benefits)->map(function ($benefit) {
            return [
                'icon' => $benefit['icon'] ?? 'bi-check-circle',
                'text' => $benefit['text'] ?? $benefit
            ];
        });
    }
}
