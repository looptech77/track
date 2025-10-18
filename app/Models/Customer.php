<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Customer extends Model
{
    use HasFactory;
    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'date_of_birth',
        'gender',
        'total_spent',
        'total_orders',
        'is_active',
        'store_id',
        'birthday',
        'preferred_contact',
        'preferences',
        'loyalty_opt_in'
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'birthday' => 'date',
        'total_spent' => 'decimal:2',
        'is_active' => 'boolean',
        'loyalty_opt_in' => 'boolean',
        'preferences' => 'array'
    ];

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function loyaltyAccount(): HasOne
    {
        return $this->hasOne(CustomerLoyaltyAccount::class);
    }
}
