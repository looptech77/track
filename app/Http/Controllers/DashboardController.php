<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\HeldSale;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
}
