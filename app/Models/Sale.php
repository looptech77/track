<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $fillable = [
        'sale_number',
        'customer_id',
        'user_id',
        'subtotal',
        'tax_amount',
        'discount_amount',
        'total_amount',
        'paid_amount',
        'change_amount',
        'payment_method',
        'status',
        'notes'
    ,
        'store_id'
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'change_amount' => 'decimal:2'
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($sale) {
            if (!$sale->sale_number) {
                $sale->sale_number = 'SALE-' . date('Ymd') . '-' . str_pad(Sale::whereDate('created_at', today())->count() + 1, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function paymentTransactions()
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    // Payment-related methods
    public function getTotalPaid()
    {
        return $this->paymentTransactions()->completed()->sum('amount');
    }

    public function getRemainingBalance()
    {
        return $this->total - $this->getTotalPaid();
    }

    public function isFullyPaid()
    {
        return $this->getRemainingBalance() <= 0;
    }

    public function hasMultiplePayments()
    {
        return $this->paymentTransactions()->completed()->count() > 1;
    }

    public function getPaymentSummary()
    {
        return $this->paymentTransactions()
            ->with('paymentMethod')
            ->completed()
            ->get()
            ->groupBy('payment_method_id')
            ->map(function ($transactions) {
                return [
                    'method' => $transactions->first()->paymentMethod,
                    'total_amount' => $transactions->sum('amount'),
                    'transaction_count' => $transactions->count()
                ];
            });
    }
}
