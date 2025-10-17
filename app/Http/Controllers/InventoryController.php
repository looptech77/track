<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Location;
use App\Models\ProductLocation;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $query = ProductLocation::with(['product.category', 'location'])
            ->orderBy('product_id')
            ->orderBy('location_id');

        // Filter by location
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }

        // Filter by product
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        // Filter by stock status
        if ($request->filled('status')) {
            switch ($request->status) {
                case 'low':
                    $query->lowStock();
                    break;
                case 'overstock':
                    $query->overstock();
                    break;
                case 'reorder':
                    $query->needsReorder();
                    break;
            }
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('product', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        $inventory = $query->paginate(20);
        $locations = Location::active()->orderBy('name')->get();
        $products = Product::active()->orderBy('name')->get();

        return view('inventory.index', compact('inventory', 'locations', 'products'));
    }

    public function show(Product $product)
    {
        $productLocations = ProductLocation::where('product_id', $product->id)
            ->with('location')
            ->get();

        $recentMovements = StockMovement::where('product_id', $product->id)
            ->with(['location', 'user'])
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        $totalQuantity = $productLocations->sum('quantity');
        $totalReserved = $productLocations->sum('reserved_quantity');
        $totalAvailable = $totalQuantity - $totalReserved;

        return view('inventory.show', compact(
            'product', 
            'productLocations', 
            'recentMovements',
            'totalQuantity',
            'totalReserved',
            'totalAvailable'
        ));
    }

    public function adjust(Request $request, Product $product, Location $location)
    {
        $request->validate([
            'adjustment' => 'required|integer|not_in:0',
            'reason' => 'required|string|in:' . implode(',', array_keys(StockMovement::getReasons())),
            'notes' => 'nullable|string|max:500'
        ]);

        DB::transaction(function () use ($request, $product, $location) {
            $productLocation = ProductLocation::firstOrCreate(
                ['product_id' => $product->id, 'location_id' => $location->id],
                ['quantity' => 0]
            );

            $oldQuantity = $productLocation->quantity;
            $adjustment = $request->adjustment;
            $newQuantity = max(0, $oldQuantity + $adjustment);

            $productLocation->update([
                'quantity' => $newQuantity,
                'last_movement_at' => now()
            ]);

            // Create stock movement record
            StockMovement::create([
                'product_id' => $product->id,
                'location_id' => $location->id,
                'type' => $adjustment > 0 ? StockMovement::TYPE_IN : StockMovement::TYPE_OUT,
                'quantity' => abs($adjustment),
                'reason' => $request->reason,
                'reference_type' => 'manual_adjustment',
                'user_id' => auth()->id(),
                'notes' => $request->notes
            ]);

            // Update main product stock quantity (sum of all locations)
            $totalStock = ProductLocation::where('product_id', $product->id)->sum('quantity');
            $product->update(['stock_quantity' => $totalStock]);
        });

        return redirect()->back()->with('success', 'Stock adjusted successfully.');
    }

    public function transfer(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'from_location_id' => 'required|exists:locations,id',
            'to_location_id' => 'required|exists:locations,id|different:from_location_id',
            'quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:500'
        ]);

        DB::transaction(function () use ($request) {
            $product = Product::findOrFail($request->product_id);
            $fromLocation = Location::findOrFail($request->from_location_id);
            $toLocation = Location::findOrFail($request->to_location_id);
            $quantity = $request->quantity;

            // Get or create product locations
            $fromProductLocation = ProductLocation::firstOrCreate(
                ['product_id' => $product->id, 'location_id' => $fromLocation->id],
                ['quantity' => 0]
            );

            $toProductLocation = ProductLocation::firstOrCreate(
                ['product_id' => $product->id, 'location_id' => $toLocation->id],
                ['quantity' => 0]
            );

            // Check if enough stock available
            if ($fromProductLocation->available_quantity < $quantity) {
                throw new \Exception('Insufficient stock at source location.');
            }

            // Update quantities
            $fromProductLocation->update([
                'quantity' => $fromProductLocation->quantity - $quantity,
                'last_movement_at' => now()
            ]);

            $toProductLocation->update([
                'quantity' => $toProductLocation->quantity + $quantity,
                'last_movement_at' => now()
            ]);

            // Create stock movement records
            StockMovement::create([
                'product_id' => $product->id,
                'location_id' => $fromLocation->id,
                'type' => StockMovement::TYPE_OUT,
                'quantity' => $quantity,
                'reason' => StockMovement::REASON_TRANSFER,
                'reference_type' => 'location_transfer',
                'user_id' => auth()->id(),
                'notes' => $request->notes
            ]);

            StockMovement::create([
                'product_id' => $product->id,
                'location_id' => $toLocation->id,
                'type' => StockMovement::TYPE_IN,
                'quantity' => $quantity,
                'reason' => StockMovement::REASON_TRANSFER,
                'reference_type' => 'location_transfer',
                'user_id' => auth()->id(),
                'notes' => $request->notes
            ]);
        });

        return redirect()->back()->with('success', 'Stock transferred successfully.');
    }

    public function movements(Request $request)
    {
        $query = StockMovement::with(['product', 'location', 'user'])
            ->orderBy('created_at', 'desc');

        // Filter by product
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        // Filter by location
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }

        // Filter by type
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Filter by reason
        if ($request->filled('reason')) {
            $query->where('reason', $request->reason);
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $movements = $query->paginate(25);
        $products = Product::active()->orderBy('name')->get();
        $locations = Location::active()->orderBy('name')->get();
        $types = StockMovement::getTypes();
        $reasons = StockMovement::getReasons();

        return view('inventory.movements', compact(
            'movements', 
            'products', 
            'locations', 
            'types', 
            'reasons'
        ));
    }

    public function lowStock(Request $request)
    {
        $query = ProductLocation::with(['product.category', 'location'])
            ->lowStock()
            ->orderBy('quantity', 'asc');

        // Filter by location
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }

        $lowStockItems = $query->paginate(20);
        $locations = Location::active()->orderBy('name')->get();

        return view('inventory.low-stock', compact('lowStockItems', 'locations'));
    }

    public function overstock(Request $request)
    {
        $query = ProductLocation::with(['product.category', 'location'])
            ->overstock()
            ->orderByRaw('quantity - max_stock_level DESC');

        // Filter by location
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }

        $overstockItems = $query->paginate(20);
        $locations = Location::active()->orderBy('name')->get();

        return view('inventory.overstock', compact('overstockItems', 'locations'));
    }

    public function valuation(Request $request)
    {
        $query = ProductLocation::with(['product'])
            ->where('quantity', '>', 0);

        // Filter by location
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }

        $inventoryItems = $query->get();
        
        $totalValue = $inventoryItems->sum(function ($item) {
            return $item->quantity * $item->product->cost;
        });

        $totalRetailValue = $inventoryItems->sum(function ($item) {
            return $item->quantity * $item->product->price;
        });

        $locations = Location::active()->orderBy('name')->get();

        return view('inventory.valuation', compact(
            'inventoryItems', 
            'totalValue', 
            'totalRetailValue', 
            'locations'
        ));
    }

    public function updateStockLevels(Request $request, Product $product, Location $location)
    {
        $request->validate([
            'min_stock_level' => 'required|integer|min:0',
            'max_stock_level' => 'nullable|integer|min:0',
            'reorder_point' => 'nullable|integer|min:0',
            'bin_location' => 'nullable|string|max:50'
        ]);

        $productLocation = ProductLocation::firstOrCreate(
            ['product_id' => $product->id, 'location_id' => $location->id],
            ['quantity' => 0]
        );

        $productLocation->update([
            'min_stock_level' => $request->min_stock_level,
            'max_stock_level' => $request->max_stock_level,
            'reorder_point' => $request->reorder_point,
            'bin_location' => $request->bin_location
        ]);

        return redirect()->back()->with('success', 'Stock levels updated successfully.');
    }
}