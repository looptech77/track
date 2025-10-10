<?php

namespace App\Http\Controllers;

use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Location;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockTransferController extends Controller
{
    public function index(Request $request)
    {
        $query = StockTransfer::with(['fromLocation', 'toLocation', 'createdBy']);
        
        // Filter by current store if store context is available
        if (session('current_store_id')) {
            $query->forStore(session('current_store_id'));
        }
        
        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhereHas('fromLocation', function($q) use ($search) {
                      $q->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('toLocation', function($q) use ($search) {
                      $q->where('name', 'like', "%{$search}%");
                  });
            });
        }
        
        // Filter by status
        if ($request->filled('status')) {
            $query->byStatus($request->status);
        }
        
        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->date_to);
        }
        
        $transfers = $query->orderBy('created_at', 'desc')->paginate(10);
        
        return view('stock.transfers.index', compact('transfers'));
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
        
        return view('stock.transfers.create', compact('locations', 'products'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'from_location_id' => 'required|exists:locations,id',
            'to_location_id' => 'required|exists:locations,id|different:from_location_id',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request) {
            $transfer = StockTransfer::create([
                'code' => StockTransfer::generateCode(),
                'date' => $request->date,
                'from_location_id' => $request->from_location_id,
                'to_location_id' => $request->to_location_id,
                'notes' => $request->notes,
                'store_id' => session('current_store_id', 1),
                'created_by' => Auth::id(),
            ]);

            foreach ($request->items as $item) {
                StockTransferItem::create([
                    'stock_transfer_id' => $transfer->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'notes' => $item['notes'] ?? null,
                ]);
            }
        });

        return redirect()->route('stock.transfers.index')
                        ->with('success', 'Stock transfer created successfully.');
    }

    public function show(StockTransfer $stockTransfer)
    {
        $stockTransfer->load(['fromLocation', 'toLocation', 'createdBy', 'items.product']);
        return view('stock.transfers.show', compact('stockTransfer'));
    }

    public function edit(StockTransfer $stockTransfer)
    {
        if ($stockTransfer->status !== StockTransfer::STATUS_PENDING) {
            return redirect()->route('stock.transfers.index')
                            ->with('error', 'Only pending transfers can be edited.');
        }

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

        $stockTransfer->load('items.product');
        
        return view('stock.transfers.edit', compact('stockTransfer', 'locations', 'products'));
    }

    public function update(Request $request, StockTransfer $stockTransfer)
    {
        if ($stockTransfer->status !== StockTransfer::STATUS_PENDING) {
            return redirect()->route('stock.transfers.index')
                            ->with('error', 'Only pending transfers can be updated.');
        }

        $request->validate([
            'date' => 'required|date',
            'from_location_id' => 'required|exists:locations,id',
            'to_location_id' => 'required|exists:locations,id|different:from_location_id',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $stockTransfer) {
            $stockTransfer->update([
                'date' => $request->date,
                'from_location_id' => $request->from_location_id,
                'to_location_id' => $request->to_location_id,
                'notes' => $request->notes,
            ]);

            // Delete existing items
            $stockTransfer->items()->delete();

            // Create new items
            foreach ($request->items as $item) {
                StockTransferItem::create([
                    'stock_transfer_id' => $stockTransfer->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'notes' => $item['notes'] ?? null,
                ]);
            }
        });

        return redirect()->route('stock.transfers.index')
                        ->with('success', 'Stock transfer updated successfully.');
    }

    public function destroy(StockTransfer $stockTransfer)
    {
        if ($stockTransfer->status !== StockTransfer::STATUS_PENDING) {
            return redirect()->route('stock.transfers.index')
                            ->with('error', 'Only pending transfers can be deleted.');
        }

        try {
            $stockTransfer->delete();
            return redirect()->route('stock.transfers.index')
                            ->with('success', 'Stock transfer deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->route('stock.transfers.index')
                            ->with('error', 'Error deleting stock transfer.');
        }
    }

    public function complete(StockTransfer $stockTransfer)
    {
        if ($stockTransfer->status !== StockTransfer::STATUS_PENDING) {
            return redirect()->route('stock.transfers.index')
                            ->with('error', 'Only pending transfers can be completed.');
        }

        $stockTransfer->update(['status' => StockTransfer::STATUS_COMPLETED]);

        return redirect()->route('stock.transfers.index')
                        ->with('success', 'Stock transfer completed successfully.');
    }

    public function cancel(StockTransfer $stockTransfer)
    {
        if ($stockTransfer->status !== StockTransfer::STATUS_PENDING) {
            return redirect()->route('stock.transfers.index')
                            ->with('error', 'Only pending transfers can be cancelled.');
        }

        $stockTransfer->update(['status' => StockTransfer::STATUS_CANCELLED]);

        return redirect()->route('stock.transfers.index')
                        ->with('success', 'Stock transfer cancelled successfully.');
    }
}
