<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HeldSale extends Model
{
    protected $fillable = [
        'user_id',
        'store_id',
        'sale_data',
    ];

    protected $casts = [
        'sale_data' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    // Accessor methods to extract data from sale_data JSON field
    public function getItemsAttribute()
    {
        $cart = $this->sale_data['cart'] ?? [];
        return array_values($cart); // Convert associative array to indexed array
    }

    public function getTotalAmountAttribute()
    {
        $cart = $this->sale_data['cart'] ?? [];
        $subtotal = 0;
        
        foreach ($cart as $item) {
            $subtotal += floatval($item['total'] ?? 0);
        }
        
        $discount = floatval($this->sale_data['discount_amount'] ?? 0);
        $tax = floatval($this->sale_data['tax_amount'] ?? 0);
        
        return $subtotal - $discount + $tax;
    }

    public function getCustomerNameAttribute()
    {
        // If customer_id exists in sale_data, we could fetch the customer name
        // For now, return null to use the default 'Walk-in Customer'
        return null;
    }

    public function getCustomerPhoneAttribute()
    {
        // Similar to customer name, return null for now
        return null;
    }

    public function getDiscountAmountAttribute()
    {
        return floatval($this->sale_data['discount_amount'] ?? 0);
    }
}
