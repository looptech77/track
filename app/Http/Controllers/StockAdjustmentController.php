<?php

namespace App\Http\Controllers;

use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\Location;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockAdjustmentController extends Controller
{
    public function index(Request $request)
    {
        $query = StockAdjustment::with(['location', 'createdBy']);
        
        // Filter by current store if store context is available
        if (session('current_store_id')) {
            $query->forStore(session('current_store_id'));
        }
        
        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhereHas('location', function($q) use ($search) {
                      $q->where('name', 'like', "%{$search}%");
                  });
            });
        }
        
        // Filter by reason
        if ($request->filled('reason')) {
            $query->byReason($request->reason);
        }
        
        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->date_to);
        }
        
        $adjustments = $query->orderBy('created_at', 'desc')->paginate(10);
        $reasons = StockAdjustment::getReasons();
        
        return view('stock.adjustments.index', compact('adjustments', 'reasons'));
    }

    public function create()
    {
        $locations = Location::active()
                           ->when(session('current_store_id'), function($q) {
                               return $q->forStore(session('current_store_id'));
                           })
                           ->orderBy('name')
                           ->get();
        
        $products = Product::active()
                          ->when(session('current_store_id'), function($q) {
                              return $q->forStore(session('current_store_id'));
                          })
                          ->orderBy('name')
                          ->get();
        
        $reasons = StockAdjustment::getReasons();
        
        return view('stock.adjustments.create', compact('locations', 'products', 'reasons'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'location_id' => 'required|exists:locations,id',
            'reason' => 'required|in:' . implode(',', array_keys(StockAdjustment::getReasons())),
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.current_quantity' => 'required|integer|min:0',
            'items.*.adjustment_quantity' => 'required|integer|not_in:0',
            'items.*.notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request) {
            $adjustment = StockAdjustment::create([
                'code' => StockAdjustment::generateCode(),
                'date' => $request->date,
                'location_id' => $request->location_id,
                'reason' => $request->reason,
                'notes' => $request->notes,
                'store_id' => session('current_store_id', 1),
                'created_by' => Auth::id(),
            ]);

            foreach ($request->items as $item) {
                $newQuantity = $item['current_quantity'] + $item['adjustment_quantity'];
                
                StockAdjustmentItem::create([
                    'stock_adjustment_id' => $adjustment->id,
                    'product_id' => $item['product_id'],
                    'current_quantity' => $item['current_quantity'],
                    'adjustment_quantity' => $item['adjustment_quantity'],
                    'new_quantity' => $newQuantity,
                    'notes' => $item['notes'] ?? null,
                ]);
            }
        });

        return redirect()->route('stock.adjustments.index')
                        ->with('success', 'Stock adjustment created successfully.');
    }

    public function show(StockAdjustment $stockAdjustment)
    {
        $stockAdjustment->load(['location', 'createdBy', 'items.product']);
        return view('stock.adjustments.show', compact('stockAdjustment'));
    }

    public function edit(StockAdjustment $stockAdjustment)
    {
        $locations = Location::active()
                           ->when(session('current_store_id'), function($q) {
                               return $q->forStore(session('current_store_id'));
                           })
                           ->orderBy('name')
                           ->get();
        
        $products = Product::active()
                          ->when(session('current_store_id'), function($q) {
                              return $q->forStore(session('current_store_id'));
                          })
                          ->orderBy('name')
                          ->get();
        
        $reasons = StockAdjustment::getReasons();
        $stockAdjustment->load('items.product');
        
        return view('stock.adjustments.edit', compact('stockAdjustment', 'locations', 'products', 'reasons'));
    }

    public function update(Request $request, StockAdjustment $stockAdjustment)
    {
        $request->validate([
            'date' => 'required|date',
            'location_id' => 'required|exists:locations,id',
            'reason' => 'required|in:' . implode(',', array_keys(StockAdjustment::getReasons())),
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.current_quantity' => 'required|integer|min:0',
            'items.*.adjustment_quantity' => 'required|integer|not_in:0',
            'items.*.notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $stockAdjustment) {
            $stockAdjustment->update([
                'date' => $request->date,
                'location_id' => $request->location_id,
                'reason' => $request->reason,
                'notes' => $request->notes,
            ]);

            // Delete existing items
            $stockAdjustment->items()->delete();

            // Create new items
            foreach ($request->items as $item) {
                $newQuantity = $item['current_quantity'] + $item['adjustment_quantity'];
                
                StockAdjustmentItem::create([
                    'stock_adjustment_id' => $stockAdjustment->id,
                    'product_id' => $item['product_id'],
                    'current_quantity' => $item['current_quantity'],
                    'adjustment_quantity' => $item['adjustment_quantity'],
                    'new_quantity' => $newQuantity,
                    'notes' => $item['notes'] ?? null,
                ]);
            }
        });

        return redirect()->route('stock.adjustments.index')
                        ->with('success', 'Stock adjustment updated successfully.');
    }

    public function destroy(StockAdjustment $stockAdjustment)
    {
        try {
            $stockAdjustment->delete();
            return redirect()->route('stock.adjustments.index')
                            ->with('success', 'Stock adjustment deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->route('stock.adjustments.index')
                            ->with('error', 'Error deleting stock adjustment.');
        }
    }
}
