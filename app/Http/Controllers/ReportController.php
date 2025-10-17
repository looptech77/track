<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\StockIn;
use App\Models\StockMovement;
use App\Models\ProductLocation;
use App\Models\PurchaseOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function index()
    {
        // Dashboard analytics data
        $salesData = $this->getSalesAnalytics();
        $inventoryData = $this->getInventoryAnalytics();
        $purchaseData = $this->getPurchaseAnalytics();
        $topProducts = $this->getTopSellingProducts();
        
        return view('reports.index', compact(
            'salesData', 
            'inventoryData', 
            'purchaseData', 
            'topProducts'
        ));
    }

    public function analytics(Request $request)
    {
        $period = $request->get('period', 'month');
        
        $salesChart = $this->getSalesChartData($period);
        $inventoryChart = $this->getInventoryChartData();
        $categoryChart = $this->getCategoryChartData();
        $movementChart = $this->getStockMovementChartData($period);
        $profitChart = $this->getProfitChartData($period);
        
        return view('reports.analytics', compact(
            'salesChart',
            'inventoryChart', 
            'categoryChart',
            'movementChart',
            'profitChart',
            'period'
        ));
    }

    public function sales(Request $request)
    {
        $query = Sale::with(['customer', 'user']);
        
        // Apply filters
        if ($request->filled('customer_id') && $request->customer_id !== 'all') {
            $query->where('customer_id', $request->customer_id);
        }
        
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }
        
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        
        if ($request->filled('payment_status') && $request->payment_status !== 'all') {
            // Assuming we have a payment_status field, or we can derive it from paid_amount vs total_amount
            if ($request->payment_status === 'successful') {
                $query->whereRaw('paid_amount >= total_amount');
            } elseif ($request->payment_status === 'pending') {
                $query->whereRaw('paid_amount < total_amount');
            }
        }
        
        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('sale_number', 'like', "%{$search}%")
                  ->orWhereHas('customer', function($customerQuery) use ($search) {
                      $customerQuery->where('name', 'like', "%{$search}%");
                  });
            });
        }
        
        $sales = $query->orderBy('created_at', 'desc')->paginate(10);
        
        // Get customers for filter dropdown
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        
        return view('reports.sales', compact('sales', 'customers'));
    }

    public function inventory()
    {
        // Low stock products
        $lowStockProducts = Product::where('track_stock', true)
            ->whereRaw('stock_quantity <= min_stock_level')
            ->with('category')
            ->orderBy('stock_quantity')
            ->get();

        // Stock value by category
        $stockByCategory = Product::select('categories.name as category_name', 
                                         DB::raw('SUM(products.stock_quantity * products.cost) as stock_value'),
                                         DB::raw('COUNT(products.id) as product_count'))
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->where('products.is_active', true)
            ->groupBy('categories.id', 'categories.name')
            ->orderBy('stock_value', 'desc')
            ->get();

        // Total inventory value
        $totalInventoryValue = Product::where('is_active', true)
            ->sum(DB::raw('stock_quantity * cost'));

        return view('reports.inventory', compact('lowStockProducts', 'stockByCategory', 'totalInventoryValue'));
    }

    public function customers()
    {
        // Top customers
        $topCustomers = Customer::where('is_active', true)
            ->orderBy('total_spent', 'desc')
            ->limit(20)
            ->get();

        // Customer acquisition over time (SQLite compatible)
        $customerGrowth = Customer::select(
                DB::raw('strftime("%Y-%m", created_at) as month'),
                DB::raw('COUNT(*) as new_customers')
            )
            ->where('created_at', '>=', now()->subYear())
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return view('reports.customers', compact('topCustomers', 'customerGrowth'));
    }

    public function stockAlerts()
    {
        $lowStockProducts = Product::where('track_stock', true)
            ->whereRaw('stock_quantity <= min_stock_level')
            ->with(['category', 'supplier'])
            ->orderBy('stock_quantity')
            ->paginate(20);

        return view('reports.stock-alerts', compact('lowStockProducts'));
    }

    public function stockLocation()
    {
        $stockByLocation = Product::select('products.*')
            ->with(['category', 'supplier'])
            ->where('is_active', true)
            ->orderBy('name')
            ->paginate(20);

        return view('reports.stock-location', compact('stockByLocation'));
    }

    public function stockins(Request $request)
    {
        $query = StockIn::with(['supplier', 'user']);
        
        // Apply filters
        if ($request->filled('supplier_id') && $request->supplier_id !== 'all') {
            $query->where('supplier_id', $request->supplier_id);
        }
        
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }
        
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        
        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                  ->orWhereHas('supplier', function($supplierQuery) use ($search) {
                      $supplierQuery->where('name', 'like', "%{$search}%");
                  });
            });
        }
        
        $stockins = $query->orderBy('created_at', 'desc')->paginate(10);
        
        // Get suppliers for filter dropdown
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        
        return view('reports.stockins', compact('stockins', 'suppliers'));
    }

    public function suppliers(Request $request)
    {
        $query = Supplier::withCount('products');
        
        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }
        
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('is_active', $request->status === 'active');
        }
        
        $suppliers = $query->orderBy('name')->paginate(10);
        
        return view('reports.suppliers', compact('suppliers'));
    }

    private function getSalesData($period)
    {
        // SQLite compatible date formatting
        $format = match($period) {
            'week' => '%Y-%m-%d',
            'month' => '%Y-%m-%d',
            'year' => '%Y-%m',
            default => '%Y-%m-%d'
        };

        $startDate = match($period) {
            'week' => now()->subWeek(),
            'month' => now()->subMonth(),
            'year' => now()->subYear(),
            default => now()->subMonth()
        };

        return Sale::select(
                DB::raw("strftime('$format', created_at) as period"),
                DB::raw('COUNT(*) as sales_count'),
                DB::raw('SUM(total_amount) as total_revenue')
            )
            ->where('status', 'completed')
            ->where('created_at', '>=', $startDate)
            ->groupBy('period')
            ->orderBy('period')
            ->get();
    }

    private function getSalesAnalytics()
    {
        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();
        $lastMonth = Carbon::now()->subMonth()->startOfMonth();
        
        return [
            'today' => Sale::whereDate('created_at', $today)->sum('total_amount'),
            'this_month' => Sale::where('created_at', '>=', $thisMonth)->sum('total_amount'),
            'last_month' => Sale::whereBetween('created_at', [$lastMonth, $thisMonth])->sum('total_amount'),
            'total_sales' => Sale::count(),
            'avg_order_value' => Sale::avg('total_amount') ?? 0
        ];
    }

    private function getInventoryAnalytics()
    {
        return [
            'total_products' => Product::active()->count(),
            'low_stock_count' => Product::whereRaw('stock_quantity <= min_stock_level')->count(),
            'out_of_stock_count' => Product::where('stock_quantity', 0)->count(),
            'total_inventory_value' => Product::active()->sum(DB::raw('stock_quantity * cost')),
            'total_retail_value' => Product::active()->sum(DB::raw('stock_quantity * price'))
        ];
    }

    private function getPurchaseAnalytics()
    {
        $thisMonth = Carbon::now()->startOfMonth();
        
        return [
            'pending_orders' => PurchaseOrder::where('status', 'pending')->count(),
            'this_month_purchases' => PurchaseOrder::where('created_at', '>=', $thisMonth)->sum('total_amount'),
            'total_suppliers' => Supplier::active()->count(),
            'avg_order_value' => PurchaseOrder::avg('total_amount') ?? 0
        ];
    }

    private function getTopSellingProducts($limit = 10)
    {
        return Product::select('products.*', DB::raw('SUM(sale_items.quantity) as total_sold'))
            ->join('sale_items', 'products.id', '=', 'sale_items.product_id')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.status', 'completed')
            ->where('sales.created_at', '>=', Carbon::now()->subMonth())
            ->groupBy('products.id')
            ->orderBy('total_sold', 'desc')
            ->limit($limit)
            ->get();
    }

    private function getSalesChartData($period)
    {
        $format = match($period) {
            'week' => '%Y-%m-%d',
            'month' => '%Y-%m-%d', 
            'year' => '%Y-%m',
            default => '%Y-%m-%d'
        };

        $startDate = match($period) {
            'week' => Carbon::now()->subWeek(),
            'month' => Carbon::now()->subMonth(),
            'year' => Carbon::now()->subYear(),
            default => Carbon::now()->subMonth()
        };

        $data = Sale::select(
                DB::raw("strftime('$format', created_at) as period"),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(total_amount) as revenue')
            )
            ->where('created_at', '>=', $startDate)
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        return [
            'labels' => $data->pluck('period')->toArray(),
            'sales' => $data->pluck('count')->toArray(),
            'revenue' => $data->pluck('revenue')->toArray()
        ];
    }

    private function getInventoryChartData()
    {
        $data = ProductLocation::select(
                'locations.name as location',
                DB::raw('SUM(product_locations.quantity) as total_quantity'),
                DB::raw('SUM(product_locations.quantity * products.cost) as total_value')
            )
            ->join('locations', 'product_locations.location_id', '=', 'locations.id')
            ->join('products', 'product_locations.product_id', '=', 'products.id')
            ->where('product_locations.quantity', '>', 0)
            ->groupBy('locations.id', 'locations.name')
            ->get();

        return [
            'labels' => $data->pluck('location')->toArray(),
            'quantities' => $data->pluck('total_quantity')->toArray(),
            'values' => $data->pluck('total_value')->toArray()
        ];
    }

    private function getCategoryChartData()
    {
        $data = Product::select(
                'categories.name as category',
                DB::raw('COUNT(products.id) as product_count'),
                DB::raw('SUM(products.stock_quantity * products.cost) as total_value')
            )
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->where('products.is_active', true)
            ->groupBy('categories.id', 'categories.name')
            ->orderBy('total_value', 'desc')
            ->get();

        return [
            'labels' => $data->pluck('category')->toArray(),
            'counts' => $data->pluck('product_count')->toArray(),
            'values' => $data->pluck('total_value')->toArray()
        ];
    }

    private function getStockMovementChartData($period)
    {
        $startDate = match($period) {
            'week' => Carbon::now()->subWeek(),
            'month' => Carbon::now()->subMonth(),
            'year' => Carbon::now()->subYear(),
            default => Carbon::now()->subMonth()
        };

        $format = match($period) {
            'week' => '%Y-%m-%d',
            'month' => '%Y-%m-%d',
            'year' => '%Y-%m',
            default => '%Y-%m-%d'
        };

        $inData = StockMovement::select(
                DB::raw("strftime('$format', created_at) as period"),
                DB::raw('SUM(quantity) as total_in')
            )
            ->where('type', 'in')
            ->where('created_at', '>=', $startDate)
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->keyBy('period');

        $outData = StockMovement::select(
                DB::raw("strftime('$format', created_at) as period"),
                DB::raw('SUM(quantity) as total_out')
            )
            ->where('type', 'out')
            ->where('created_at', '>=', $startDate)
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->keyBy('period');

        $allPeriods = $inData->keys()->merge($outData->keys())->unique()->sort();

        return [
            'labels' => $allPeriods->values()->toArray(),
            'stock_in' => $allPeriods->map(fn($period) => $inData->get($period)?->total_in ?? 0)->toArray(),
            'stock_out' => $allPeriods->map(fn($period) => $outData->get($period)?->total_out ?? 0)->toArray()
        ];
    }

    private function getProfitChartData($period)
    {
        $startDate = match($period) {
            'week' => Carbon::now()->subWeek(),
            'month' => Carbon::now()->subMonth(),
            'year' => Carbon::now()->subYear(),
            default => Carbon::now()->subMonth()
        };

        $format = match($period) {
            'week' => '%Y-%m-%d',
            'month' => '%Y-%m-%d',
            'year' => '%Y-%m',
            default => '%Y-%m-%d'
        };

        $data = Sale::select(
                DB::raw("strftime('$format', sales.created_at) as period"),
                DB::raw('SUM(sales.total_amount) as revenue'),
                DB::raw('SUM(sale_items.quantity * products.cost) as cost')
            )
            ->join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sales.created_at', '>=', $startDate)
            ->where('sales.status', 'completed')
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        return [
            'labels' => $data->pluck('period')->toArray(),
            'revenue' => $data->pluck('revenue')->toArray(),
            'cost' => $data->pluck('cost')->toArray(),
            'profit' => $data->map(fn($item) => $item->revenue - $item->cost)->toArray()
        ];
    }
}
