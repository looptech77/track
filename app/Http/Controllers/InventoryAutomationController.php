<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class InventoryAutomationController extends Controller
{
    public function index()
    {
        $reorderRecommendations = $this->getReorderRecommendations();
        $automationStats = $this->getAutomationStats();
        $recentAutomatedOrders = $this->getRecentAutomatedOrders();
        
        return view('inventory.automation.index', compact(
            'reorderRecommendations',
            'automationStats',
            'recentAutomatedOrders'
        ));
    }
    
    public function getReorderRecommendations()
    {
        return Product::with(['primarySupplier', 'category'])
            ->where('track_stock', true)
            ->where('auto_reorder', true)
            ->where('stock_quantity', '<=', DB::raw('reorder_point'))
            ->get()
            ->map(function ($product) {
                return array_merge(
                    $product->toArray(),
                    $product->getReorderRecommendation()
                );
            })
            ->sortBy(function ($item) {
                $urgencyOrder = ['critical' => 1, 'high' => 2, 'medium' => 3, 'low' => 4];
                return $urgencyOrder[$item['urgency']] ?? 5;
            });
    }
    
    public function getAutomationStats()
    {
        $totalProducts = Product::where('track_stock', true)->count();
        $autoReorderEnabled = Product::where('auto_reorder', true)->count();
        $needsReorder = Product::where('track_stock', true)
            ->where('stock_quantity', '<=', DB::raw('reorder_point'))
            ->count();
        $criticalStock = Product::where('track_stock', true)
            ->where('stock_quantity', '<=', DB::raw('reorder_point * 0.25'))
            ->count();
        
        $automatedOrdersThisMonth = PurchaseOrder::where('is_automated', true)
            ->whereMonth('created_at', now()->month)
            ->count();
        
        $automatedOrdersValue = PurchaseOrder::where('is_automated', true)
            ->whereMonth('created_at', now()->month)
            ->sum('total_amount');
        
        return [
            'total_products' => $totalProducts,
            'auto_reorder_enabled' => $autoReorderEnabled,
            'needs_reorder' => $needsReorder,
            'critical_stock' => $criticalStock,
            'automated_orders_this_month' => $automatedOrdersThisMonth,
            'automated_orders_value' => $automatedOrdersValue,
            'automation_coverage' => $totalProducts > 0 ? round(($autoReorderEnabled / $totalProducts) * 100, 1) : 0
        ];
    }
    
    public function getRecentAutomatedOrders()
    {
        return PurchaseOrder::with(['supplier', 'purchaseOrderItems.product'])
            ->where('is_automated', true)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
    }
    
    public function generateAutomatedOrders()
    {
        $recommendations = $this->getReorderRecommendations();
        $generatedOrders = [];
        
        // Group recommendations by supplier
        $supplierGroups = $recommendations->groupBy('primary_supplier_id');
        
        foreach ($supplierGroups as $supplierId => $products) {
            if (!$supplierId) continue;
            
            $supplier = Supplier::find($supplierId);
            if (!$supplier || !$supplier->auto_order_enabled) continue;
            
            $order = $this->createAutomatedPurchaseOrder($supplier, $products);
            if ($order) {
                $generatedOrders[] = $order;
            }
        }
        
        return response()->json([
            'success' => true,
            'message' => count($generatedOrders) . ' automated purchase orders generated',
            'orders' => $generatedOrders
        ]);
    }
    
    private function createAutomatedPurchaseOrder(Supplier $supplier, $products)
    {
        try {
            DB::beginTransaction();
            
            $order = PurchaseOrder::create([
                'po_number' => $this->generatePONumber(),
                'supplier_id' => $supplier->id,
                'user_id' => auth()->id(),
                'store_id' => auth()->user()->store_id ?? 1,
                'status' => 'pending',
                'order_date' => now()->toDateString(),
                'expected_date' => now()->addDays($supplier->default_lead_time_days)->toDateString(),
                'is_automated' => true,
                'automation_trigger' => [
                    'type' => 'reorder_point_reached',
                    'triggered_at' => now(),
                    'products_count' => $products->count(),
                    'total_estimated_cost' => $products->sum('estimated_cost')
                ]
            ]);
            
            $totalAmount = 0;
            
            foreach ($products as $productData) {
                $product = Product::find($productData['id']);
                if (!$product) continue;
                
                $quantity = $productData['recommended_quantity'];
                $unitCost = $product->supplier_cost ?? $product->cost;
                $totalCost = $quantity * $unitCost;
                
                PurchaseOrderItem::create([
                    'purchase_order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'quantity_ordered' => $quantity,
                    'unit_cost' => $unitCost,
                    'total_cost' => $totalCost,
                    'automation_reason' => [
                        'trigger' => 'reorder_point_reached',
                        'current_stock' => $product->stock_quantity,
                        'reorder_point' => $product->reorder_point,
                        'urgency' => $productData['urgency'],
                        'recommended_quantity' => $quantity
                    ]
                ]);
                
                $totalAmount += $totalCost;
                
                // Update product's last reorder check
                $product->update(['last_reorder_check' => now()]);
            }
            
            $order->update([
                'subtotal' => $totalAmount,
                'total_amount' => $totalAmount
            ]);
            
            DB::commit();
            
            return $order;
            
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Failed to create automated purchase order: ' . $e->getMessage());
            return null;
        }
    }
    
    private function generatePONumber()
    {
        $prefix = 'AUTO-PO-';
        $date = now()->format('Ymd');
        $sequence = PurchaseOrder::where('po_number', 'like', $prefix . $date . '%')->count() + 1;
        
        return $prefix . $date . '-' . str_pad($sequence, 3, '0', STR_PAD_LEFT);
    }
    
    public function updateReorderSettings(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'reorder_point' => 'required|integer|min:0',
            'reorder_quantity' => 'required|integer|min:1',
            'auto_reorder' => 'boolean',
            'lead_time_days' => 'required|numeric|min:0',
            'safety_stock' => 'required|numeric|min:0'
        ]);
        
        $product = Product::findOrFail($request->product_id);
        
        $product->update([
            'reorder_point' => $request->reorder_point,
            'reorder_quantity' => $request->reorder_quantity,
            'auto_reorder' => $request->boolean('auto_reorder'),
            'lead_time_days' => $request->lead_time_days,
            'safety_stock' => $request->safety_stock
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'Reorder settings updated successfully'
        ]);
    }
    
    public function optimizeReorderPoints()
    {
        $products = Product::where('track_stock', true)
            ->where('auto_reorder', true)
            ->get();
        
        $optimized = 0;
        
        foreach ($products as $product) {
            // Update average daily sales
            $product->updateAverageDailySales();
            
            // Calculate optimal reorder point
            $optimalReorderPoint = $product->calculateOptimalReorderPoint();
            $optimalReorderQuantity = $product->calculateOptimalReorderQuantity();
            
            // Update if significantly different
            if (abs($product->reorder_point - $optimalReorderPoint) > 2 ||
                abs($product->reorder_quantity - $optimalReorderQuantity) > 5) {
                
                $product->update([
                    'reorder_point' => $optimalReorderPoint,
                    'reorder_quantity' => $optimalReorderQuantity
                ]);
                
                $optimized++;
            }
            
            // Generate demand forecast
            $product->generateDemandForecast();
        }
        
        return response()->json([
            'success' => true,
            'message' => "Optimized reorder points for {$optimized} products",
            'optimized_count' => $optimized
        ]);
    }
    
    public function getDemandForecast(Product $product)
    {
        $forecast = $product->generateDemandForecast();
        
        return response()->json([
            'success' => true,
            'product' => $product->name,
            'forecast' => $forecast,
            'current_stock' => $product->stock_quantity,
            'reorder_point' => $product->reorder_point,
            'average_daily_sales' => $product->average_daily_sales
        ]);
    }
    
    public function getInventoryAnalytics()
    {
        $analytics = [
            'stock_levels' => $this->getStockLevelAnalytics(),
            'reorder_trends' => $this->getReorderTrends(),
            'supplier_performance' => $this->getSupplierPerformance(),
            'cost_savings' => $this->getCostSavingsAnalytics()
        ];
        
        return response()->json($analytics);
    }
    
    private function getStockLevelAnalytics()
    {
        return [
            'critical' => Product::where('track_stock', true)
                ->where('stock_quantity', '<=', DB::raw('reorder_point * 0.25'))
                ->count(),
            'low' => Product::where('track_stock', true)
                ->where('stock_quantity', '<=', DB::raw('reorder_point'))
                ->where('stock_quantity', '>', DB::raw('reorder_point * 0.25'))
                ->count(),
            'adequate' => Product::where('track_stock', true)
                ->where('stock_quantity', '>', DB::raw('reorder_point'))
                ->where('stock_quantity', '<=', DB::raw('reorder_point * 2'))
                ->count(),
            'overstocked' => Product::where('track_stock', true)
                ->where('stock_quantity', '>', DB::raw('reorder_point * 2'))
                ->count()
        ];
    }
    
    private function getReorderTrends()
    {
        $last30Days = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $orders = PurchaseOrder::where('is_automated', true)
                ->whereDate('created_at', $date)
                ->count();
            
            $last30Days[] = [
                'date' => $date->format('Y-m-d'),
                'orders' => $orders
            ];
        }
        
        return $last30Days;
    }
    
    private function getSupplierPerformance()
    {
        return Supplier::with(['purchaseOrders' => function ($query) {
                $query->where('is_automated', true)
                    ->where('created_at', '>=', now()->subDays(90));
            }])
            ->where('auto_order_enabled', true)
            ->get()
            ->map(function ($supplier) {
                $orders = $supplier->purchaseOrders;
                return [
                    'supplier_name' => $supplier->name,
                    'total_orders' => $orders->count(),
                    'total_value' => $orders->sum('total_amount'),
                    'average_lead_time' => $supplier->default_lead_time_days,
                    'on_time_delivery' => $this->calculateOnTimeDelivery($orders)
                ];
            });
    }
    
    private function calculateOnTimeDelivery($orders)
    {
        $completedOrders = $orders->where('status', 'received');
        if ($completedOrders->count() === 0) return 100;
        
        $onTime = $completedOrders->filter(function ($order) {
            return $order->received_date <= $order->expected_date;
        })->count();
        
        return round(($onTime / $completedOrders->count()) * 100, 1);
    }
    
    private function getCostSavingsAnalytics()
    {
        // Calculate potential cost savings from automation
        $automatedOrders = PurchaseOrder::where('is_automated', true)
            ->where('created_at', '>=', now()->subDays(90))
            ->sum('total_amount');
        
        $manualOrders = PurchaseOrder::where('is_automated', false)
            ->where('created_at', '>=', now()->subDays(90))
            ->sum('total_amount');
        
        // Estimate 5% cost savings from automation (better timing, bulk orders, etc.)
        $estimatedSavings = $automatedOrders * 0.05;
        
        return [
            'automated_orders_value' => $automatedOrders,
            'manual_orders_value' => $manualOrders,
            'estimated_savings' => $estimatedSavings,
            'automation_percentage' => $automatedOrders + $manualOrders > 0 
                ? round(($automatedOrders / ($automatedOrders + $manualOrders)) * 100, 1) 
                : 0
        ];
    }
}
