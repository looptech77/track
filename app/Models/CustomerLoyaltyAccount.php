<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CustomerLoyaltyAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'loyalty_tier_id',
        'loyalty_card_number',
        'points_balance',
        'lifetime_points',
        'lifetime_spending',
        'current_tier_spending',
        'tier_achieved_date',
        'last_activity_date',
        'is_active'
    ];

    protected $casts = [
        'lifetime_spending' => 'decimal:2',
        'current_tier_spending' => 'decimal:2',
        'tier_achieved_date' => 'date',
        'last_activity_date' => 'date',
        'is_active' => 'boolean'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($account) {
            if (!$account->loyalty_card_number) {
                $account->loyalty_card_number = static::generateCardNumber();
            }
        });
    }

    /**
     * Get the customer that owns this loyalty account
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the loyalty tier for this account
     */
    public function loyaltyTier(): BelongsTo
    {
        return $this->belongsTo(LoyaltyTier::class);
    }

    /**
     * Get the points transactions for this account
     */
    public function pointsTransactions(): HasMany
    {
        return $this->hasMany(LoyaltyPointsTransaction::class);
    }

    /**
     * Get the reward redemptions for this account
     */
    public function rewardRedemptions(): HasMany
    {
        return $this->hasMany(LoyaltyRewardRedemption::class);
    }

    /**
     * Generate a unique loyalty card number
     */
    public static function generateCardNumber()
    {
        do {
            $cardNumber = 'LC' . str_pad(mt_rand(1, 99999999), 8, '0', STR_PAD_LEFT);
        } while (static::where('loyalty_card_number', $cardNumber)->exists());

        return $cardNumber;
    }

    /**
     * Add points to the account
     */
    public function addPoints($points, $description, $saleId = null, $expiresAt = null, $processedBy = null)
    {
        $this->increment('points_balance', $points);
        $this->increment('lifetime_points', $points);
        $this->update(['last_activity_date' => now()]);

        return $this->pointsTransactions()->create([
            'sale_id' => $saleId,
            'type' => 'earned',
            'points' => $points,
            'description' => $description,
            'processed_by' => $processedBy,
            'expires_at' => $expiresAt
        ]);
    }

    /**
     * Redeem points from the account
     */
    public function redeemPoints($points, $description, $saleId = null, $processedBy = null)
    {
        if ($this->points_balance < $points) {
            throw new \Exception('Insufficient points balance');
        }

        $this->decrement('points_balance', $points);
        $this->update(['last_activity_date' => now()]);

        return $this->pointsTransactions()->create([
            'sale_id' => $saleId,
            'type' => 'redeemed',
            'points' => -$points,
            'description' => $description,
            'processed_by' => $processedBy
        ]);
    }

    /**
     * Add spending and check for tier upgrades
     */
    public function addSpending($amount)
    {
        $this->increment('lifetime_spending', $amount);
        $this->increment('current_tier_spending', $amount);
        $this->update(['last_activity_date' => now()]);

        $this->checkTierUpgrade();
    }

    /**
     * Check if customer qualifies for tier upgrade
     */
    public function checkTierUpgrade()
    {
        $nextTier = LoyaltyTier::active()
            ->where('min_spending', '>', $this->loyaltyTier->min_spending)
            ->where('min_spending', '<=', $this->lifetime_spending)
            ->orderBy('min_spending', 'desc')
            ->first();

        if ($nextTier) {
            $this->update([
                'loyalty_tier_id' => $nextTier->id,
                'tier_achieved_date' => now(),
                'current_tier_spending' => $this->lifetime_spending - $nextTier->min_spending
            ]);

            // Award bonus points for tier upgrade
            $bonusPoints = 100 * $nextTier->points_multiplier;
            $this->addPoints(
                $bonusPoints,
                "Tier upgrade bonus to {$nextTier->name}",
                null,
                now()->addYear()
            );

            return $nextTier;
        }

        return null;
    }

    /**
     * Calculate points earned for a purchase
     */
    public function calculatePointsForPurchase($amount)
    {
        $basePoints = floor($amount); // 1 point per dollar
        return $basePoints * $this->loyaltyTier->points_multiplier;
    }

    /**
     * Get available rewards for this account
     */
    public function getAvailableRewards()
    {
        return LoyaltyReward::active()
            ->where('points_required', '<=', $this->points_balance)
            ->where(function ($query) {
                $query->whereNull('applicable_tiers')
                    ->orWhereJsonContains('applicable_tiers', $this->loyalty_tier_id);
            })
            ->where(function ($query) {
                $query->whereNull('valid_from')
                    ->orWhere('valid_from', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('valid_until')
                    ->orWhere('valid_until', '>=', now());
            })
            ->orderBy('points_required')
            ->get();
    }

    /**
     * Get points expiring soon
     */
    public function getExpiringPoints($days = 30)
    {
        return $this->pointsTransactions()
            ->where('type', 'earned')
            ->where('expires_at', '<=', now()->addDays($days))
            ->where('expires_at', '>', now())
            ->sum('points');
    }
}
