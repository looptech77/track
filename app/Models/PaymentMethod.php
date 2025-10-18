<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'icon',
        'color',
        'is_active',
        'requires_reference',
        'processing_fee_percentage',
        'processing_fee_fixed',
        'settings',
        'sort_order'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'requires_reference' => 'boolean',
        'processing_fee_percentage' => 'decimal:2',
        'processing_fee_fixed' => 'decimal:2',
        'settings' => 'array'
    ];

    // Relationships
    public function paymentTransactions()
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    // Methods
    public function calculateProcessingFee($amount)
    {
        $percentageFee = ($amount * $this->processing_fee_percentage) / 100;
        return $percentageFee + $this->processing_fee_fixed;
    }

    public function getTotalAmount($amount)
    {
        return $amount + $this->calculateProcessingFee($amount);
    }

    public function isCash()
    {
        return $this->type === 'cash';
    }

    public function isCard()
    {
        return $this->type === 'card';
    }

    public function isDigitalWallet()
    {
        return $this->type === 'digital_wallet';
    }

    public function isBankTransfer()
    {
        return $this->type === 'bank_transfer';
    }
}
