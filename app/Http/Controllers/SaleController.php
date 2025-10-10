<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $query = Sale::with(['customer', 'user'])
            ->orderBy('created_at', 'desc');

        // Filter by date range
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by payment method
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        $sales = $query->paginate(20)->appends($request->query());
        
        // Calculate totals for current filter
        $totals = [
            'total_sales' => $query->sum('total_amount'),
            'total_count' => $query->count(),
            'avg_sale' => $query->avg('total_amount')
        ];

        return view('sales.index', compact('sales', 'totals'));
    }

    public function show(Sale $sale)
    {
        $sale->load(['customer', 'user', 'saleItems.product']);
        return view('sales.show', compact('sale'));
    }

    public function refund(Request $request, Sale $sale)
    {
        if ($sale->status !== 'completed') {
            return redirect()->back()->with('error', 'Only completed sales can be refunded.');
        }

        $request->validate([
            'refund_reason' => 'required|string|max:255'
        ]);

        // Update sale status
        $sale->update([
            'status' => 'refunded',
            'notes' => ($sale->notes ? $sale->notes . "\n\n" : '') . 'REFUNDED: ' . $request->refund_reason
        ]);

        // Restore stock quantities
        foreach ($sale->saleItems as $item) {
            if ($item->product->track_stock) {
                $item->product->increment('stock_quantity', $item->quantity);
            }
        }

        // Update customer stats
        if ($sale->customer) {
            $sale->customer->decrement('total_spent', $sale->total_amount);
            $sale->customer->decrement('total_orders');
        }

        return redirect()->route('sales.index')
            ->with('success', 'Sale refunded successfully.');
    }
}
