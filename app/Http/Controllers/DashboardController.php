<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\HeldSale;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_sales' => Sale::where('status', 'completed')->sum('total_amount'),
            'today_sales' => Sale::where('status', 'completed')
                ->whereDate('created_at', today())
                ->sum('total_amount'),
            'total_products' => Product::where('is_active', true)->count(),
            'low_stock_products' => Product::where('is_active', true)
                ->whereColumn('stock_quantity', '<=', 'min_stock_level')
                ->count(),
            'total_customers' => Customer::where('is_active', true)->count(),
            'total_users' => User::where('is_active', true)->count(),
        ];

        // Held sales
        $held_sales = HeldSale::with(['user', 'store'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Recent sales
        $recent_sales = Sale::with(['customer', 'user'])
            ->where('status', 'completed')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Top selling products
        $top_products = Product::select('products.id', 'products.name', 'products.price', DB::raw('SUM(sale_items.quantity) as total_sold'))
            ->join('sale_items', 'products.id', '=', 'sale_items.product_id')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.status', 'completed')
            ->groupBy('products.id', 'products.name', 'products.price')
            ->orderBy('total_sold', 'desc')
            ->limit(5)
            ->get();

        // Sales chart data (last 7 days)
        $sales_chart = Sale::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total_amount) as total')
            )
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return view('dashboard', compact('stats', 'held_sales', 'recent_sales', 'top_products', 'sales_chart'));
    }

    /**
     * Get real-time dashboard data via API
     */
    public function getRealTimeData()
    {
        $stats = $this->getDashboardStats();
        $recentSales = $this->getRecentSales(5);
        $salesChart = $this->getSalesChartData();
        $notifications = $this->getNotifications();
        
        return response()->json([
            'stats' => $stats,
            'recent_sales' => $recentSales,
            'sales_chart' => $salesChart,
            'notifications' => $notifications,
            'timestamp' => now()->toISOString()
        ]);
    }

    /**
     * Get live sales data for real-time updates
     */
    public function getLiveSales()
    {
        $sales = Sale::with(['customer', 'user', 'saleItems.product'])
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subMinutes(5))
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($sale) {
                return [
                    'id' => $sale->id,
                    'customer_name' => $sale->customer ? $sale->customer->name : 'Walk-in Customer',
                    'total_amount' => $sale->total_amount,
                    'items_count' => $sale->saleItems->count(),
                    'cashier' => $sale->user->name,
                    'created_at' => $sale->created_at->diffForHumans(),
                    'timestamp' => $sale->created_at->toISOString()
                ];
            });

        return response()->json([
            'sales' => $sales,
            'count' => $sales->count(),
            'timestamp' => now()->toISOString()
        ]);
    }

    /**
     * Get enhanced dashboard statistics
     */
    private function getDashboardStats()
    {
        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();
        $lastMonth = Carbon::now()->subMonth()->startOfMonth();
        
        // Today's stats
        $todaySales = Sale::where('status', 'completed')->whereDate('created_at', $today)->sum('total_amount');
        $todayOrders = Sale::where('status', 'completed')->whereDate('created_at', $today)->count();
        
        // This month's stats
        $thisMonthSales = Sale::where('status', 'completed')->where('created_at', '>=', $thisMonth)->sum('total_amount');
        $thisMonthOrders = Sale::where('status', 'completed')->where('created_at', '>=', $thisMonth)->count();
        
        // Last month's stats for comparison
        $lastMonthSales = Sale::where('status', 'completed')->whereBetween('created_at', [$lastMonth, $thisMonth])->sum('total_amount');
        $lastMonthOrders = Sale::where('status', 'completed')->whereBetween('created_at', [$lastMonth, $thisMonth])->count();
        
        // Calculate percentage changes
        $salesChange = $lastMonthSales > 0 ? (($thisMonthSales - $lastMonthSales) / $lastMonthSales) * 100 : 0;
        $ordersChange = $lastMonthOrders > 0 ? (($thisMonthOrders - $lastMonthOrders) / $lastMonthOrders) * 100 : 0;
        
        return [
            'today_sales' => $todaySales,
            'today_orders' => $todayOrders,
            'total_sales' => $thisMonthSales,
            'total_orders' => $thisMonthOrders,
            'total_products' => Product::where('is_active', true)->count(),
            'total_customers' => Customer::where('is_active', true)->count(),
            'total_users' => User::where('is_active', true)->count(),
            'sales_change' => round($salesChange, 1),
            'orders_change' => round($ordersChange, 1),
            'low_stock_count' => Product::where('is_active', true)
                ->where('track_stock', true)
                ->whereColumn('stock_quantity', '<=', 'min_stock_level')
                ->count(),
        ];
    }

    /**
     * Get recent sales for real-time display
     */
    private function getRecentSales($limit = 10)
    {
        return Sale::with(['customer', 'user'])
            ->where('status', 'completed')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($sale) {
                return [
                    'id' => $sale->id,
                    'customer_name' => $sale->customer ? $sale->customer->name : 'Walk-in Customer',
                    'total_amount' => $sale->total_amount,
                    'payment_method' => ucfirst($sale->payment_method),
                    'cashier' => $sale->user->name,
                    'created_at' => $sale->created_at->diffForHumans(),
                    'timestamp' => $sale->created_at->toISOString()
                ];
            });
    }

    /**
     * Get sales chart data for the last 7 days
     */
    private function getSalesChartData()
    {
        $days = collect();
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $sales = Sale::where('status', 'completed')->whereDate('created_at', $date)->sum('total_amount');
            $orders = Sale::where('status', 'completed')->whereDate('created_at', $date)->count();
            
            $days->push([
                'date' => $date->format('M j'),
                'sales' => $sales,
                'orders' => $orders
            ]);
        }

        return [
            'labels' => $days->pluck('date')->toArray(),
            'sales' => $days->pluck('sales')->toArray(),
            'orders' => $days->pluck('orders')->toArray()
        ];
    }

    /**
     * Get notifications for dashboard
     */
    private function getNotifications()
    {
        $notifications = [];
        
        // Low stock notifications
        $lowStockCount = Product::where('is_active', true)
            ->where('track_stock', true)
            ->whereColumn('stock_quantity', '<=', 'min_stock_level')
            ->count();
            
        if ($lowStockCount > 0) {
            $notifications[] = [
                'type' => 'warning',
                'icon' => 'bi-exclamation-triangle',
                'title' => 'Low Stock Alert',
                'message' => "{$lowStockCount} products are running low on stock",
                'action_url' => route('report.stock.alerts'),
                'action_text' => 'View Details'
            ];
        }
        
        // Recent sales notification
        $todaySalesCount = Sale::where('status', 'completed')->whereDate('created_at', Carbon::today())->count();
        if ($todaySalesCount > 0) {
            $notifications[] = [
                'type' => 'success',
                'icon' => 'bi-graph-up',
                'title' => 'Sales Update',
                'message' => "{$todaySalesCount} sales completed today",
                'action_url' => route('sales.index'),
                'action_text' => 'View Sales'
            ];
        }
        
        return $notifications;
    }
}
