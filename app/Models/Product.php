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
        'track_stock',
        'reorder_point',
        'reorder_quantity',
        'auto_reorder',
        'lead_time_days',
        'safety_stock',
        'average_daily_sales',
        'last_reorder_check',
        'demand_forecast',
        'primary_supplier_id',
        'supplier_cost',
        'supplier_sku',
        'minimum_order_quantity'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'cost' => 'decimal:2',
        'supplier_cost' => 'decimal:2',
        'lead_time_days' => 'decimal:2',
        'safety_stock' => 'decimal:2',
        'average_daily_sales' => 'decimal:4',
        'is_active' => 'boolean',
        'track_stock' => 'boolean',
        'auto_generate_barcode' => 'boolean',
        'auto_reorder' => 'boolean',
        'last_reorder_check' => 'datetime',
        'demand_forecast' => 'array'
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function primarySupplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'primary_supplier_id');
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

    public function needsReorder(): bool
    {
        return $this->track_stock && $this->auto_reorder && $this->stock_quantity <= $this->reorder_point;
    }

    public function calculateOptimalReorderPoint(): int
    {
        // Reorder Point = (Average Daily Sales × Lead Time) + Safety Stock
        $leadTimeDemand = $this->average_daily_sales * $this->lead_time_days;
        return (int) ceil($leadTimeDemand + $this->safety_stock);
    }

    public function calculateOptimalReorderQuantity(): int
    {
        // Economic Order Quantity (EOQ) simplified
        // For now, use a simple calculation based on average sales and lead time
        $monthlyDemand = $this->average_daily_sales * 30;
        $optimalQuantity = max($monthlyDemand, $this->minimum_order_quantity);
        
        return (int) ceil($optimalQuantity);
    }

    public function updateAverageDailySales(): void
    {
        // Calculate average daily sales over the last 30 days
        $thirtyDaysAgo = now()->subDays(30);
        
        $totalSold = $this->saleItems()
            ->whereHas('sale', function ($query) use ($thirtyDaysAgo) {
                $query->where('created_at', '>=', $thirtyDaysAgo);
            })
            ->sum('quantity');
        
        $this->average_daily_sales = $totalSold / 30;
        $this->save();
    }

    public function generateDemandForecast(): array
    {
        // Simple demand forecasting based on historical sales
        $forecast = [];
        $periods = [7, 14, 30, 60, 90]; // Days to forecast
        
        foreach ($periods as $days) {
            $historicalData = $this->saleItems()
                ->whereHas('sale', function ($query) use ($days) {
                    $query->where('created_at', '>=', now()->subDays($days));
                })
                ->sum('quantity');
            
            $dailyAverage = $historicalData / $days;
            $forecast["{$days}_days"] = [
                'historical_sales' => $historicalData,
                'daily_average' => round($dailyAverage, 2),
                'projected_demand' => round($dailyAverage * $days, 0)
            ];
        }
        
        $this->demand_forecast = $forecast;
        $this->save();
        
        return $forecast;
    }

    public function getReorderRecommendation(): array
    {
        if (!$this->needsReorder()) {
            return [
                'needs_reorder' => false,
                'current_stock' => $this->stock_quantity,
                'reorder_point' => $this->reorder_point
            ];
        }

        $optimalReorderPoint = $this->calculateOptimalReorderPoint();
        $optimalReorderQuantity = $this->calculateOptimalReorderQuantity();
        
        return [
            'needs_reorder' => true,
            'current_stock' => $this->stock_quantity,
            'reorder_point' => $this->reorder_point,
            'optimal_reorder_point' => $optimalReorderPoint,
            'recommended_quantity' => $optimalReorderQuantity,
            'supplier' => $this->primarySupplier,
            'estimated_cost' => $this->supplier_cost * $optimalReorderQuantity,
            'lead_time_days' => $this->lead_time_days,
            'urgency' => $this->getReorderUrgency()
        ];
    }

    public function getReorderUrgency(): string
    {
        $stockRatio = $this->stock_quantity / max($this->reorder_point, 1);
        
        if ($stockRatio <= 0.25) {
            return 'critical';
        } elseif ($stockRatio <= 0.5) {
            return 'high';
        } elseif ($stockRatio <= 0.75) {
            return 'medium';
        } else {
            return 'low';
        }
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
