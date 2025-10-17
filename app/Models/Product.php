<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;
    protected $fillable = [
        'name',
        'sku',
        'description',
        'category_id',
        'supplier_id',
        'store_id',
        'price',
        'cost',
        'stock_quantity',
        'min_stock_level',
        'barcode',
        'barcode_type',
        'auto_generate_barcode',
        'image',
        'is_active',
        'track_stock'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'cost' => 'decimal:2',
        'is_active' => 'boolean',
        'track_stock' => 'boolean',
        'auto_generate_barcode' => 'boolean'
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function stockInItems(): HasMany
    {
        return $this->hasMany(StockInItem::class);
    }

    public function productLocations(): HasMany
    {
        return $this->hasMany(ProductLocation::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function taxes()
    {
        return $this->belongsToMany(Tax::class, 'product_taxes');
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    public function isLowStock(): bool
    {
        return $this->track_stock && $this->stock_quantity <= $this->min_stock_level;
    }

    // Query scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForStore($query, $storeId)
    {
        return $query->where('store_id', $storeId);
    }

    public function generateBarcode()
    {
        if (!$this->barcode && $this->auto_generate_barcode) {
            $this->barcode = $this->generateUniqueBarcode();
            $this->save();
        }
        return $this->barcode;
    }

    private function generateUniqueBarcode()
    {
        do {
            $barcode = $this->generateBarcodeByType();
        } while (static::where('barcode', $barcode)->exists());

        return $barcode;
    }

    private function generateBarcodeByType()
    {
        switch ($this->barcode_type) {
            case 'EAN13':
                return $this->generateEAN13();
            case 'UPC':
                return $this->generateUPC();
            case 'CODE39':
                return $this->generateCODE39();
            default:
                return $this->generateCODE128();
        }
    }

    private function generateEAN13()
    {
        $code = str_pad(mt_rand(100000000000, 999999999999), 12, '0', STR_PAD_LEFT);
        return $code . $this->calculateEAN13CheckDigit($code);
    }

    private function generateUPC()
    {
        $code = str_pad(mt_rand(10000000000, 99999999999), 11, '0', STR_PAD_LEFT);
        return $code . $this->calculateUPCCheckDigit($code);
    }

    private function generateCODE39()
    {
        return 'P' . str_pad($this->id, 8, '0', STR_PAD_LEFT);
    }

    private function generateCODE128()
    {
        return 'PRD' . str_pad($this->id, 10, '0', STR_PAD_LEFT);
    }

    private function calculateEAN13CheckDigit($code)
    {
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += $code[$i] * (($i % 2 == 0) ? 1 : 3);
        }
        return (10 - ($sum % 10)) % 10;
    }

    private function calculateUPCCheckDigit($code)
    {
        $sum = 0;
        for ($i = 0; $i < 11; $i++) {
            $sum += $code[$i] * (($i % 2 == 0) ? 3 : 1);
        }
        return (10 - ($sum % 10)) % 10;
    }

    protected static function boot()
    {
        parent::boot();

        static::created(function ($product) {
            if ($product->auto_generate_barcode) {
                $product->generateBarcode();
            }
        });
    }
}
