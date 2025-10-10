<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\StockIn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index()
    {
        return view('reports.index');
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
}
