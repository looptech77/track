<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = PurchaseOrder::with(['supplier', 'user', 'store'])
            ->orderBy('created_at', 'desc');

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by supplier
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('order_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('order_date', '<=', $request->date_to);
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('po_number', 'like', "%{$search}%")
                  ->orWhereHas('supplier', function ($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $purchaseOrders = $query->paginate(15);
        $suppliers = Supplier::active()->orderBy('name')->get();
        $statuses = PurchaseOrder::getStatuses();

        return view('purchase-orders.index', compact('purchaseOrders', 'suppliers', 'statuses'));
    }

    public function create()
    {
        $suppliers = Supplier::active()->orderBy('name')->get();
        $stores = Store::active()->orderBy('name')->get();
        $products = Product::active()->with('category')->orderBy('name')->get();

        return view('purchase-orders.create', compact('suppliers', 'stores', 'products'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'order_date' => 'required|date',
            'expected_date' => 'nullable|date|after_or_equal:order_date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_cost' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request) {
            $purchaseOrder = PurchaseOrder::create([
                'supplier_id' => $request->supplier_id,
                'user_id' => Auth::id(),
                'store_id' => $request->store_id,
                'order_date' => $request->order_date,
                'expected_date' => $request->expected_date,
                'notes' => $request->notes,
                'terms_conditions' => $request->terms_conditions,
                'status' => PurchaseOrder::STATUS_DRAFT
            ]);

            $subtotal = 0;
            foreach ($request->items as $item) {
                $totalCost = $item['quantity'] * $item['unit_cost'];
                $subtotal += $totalCost;

                PurchaseOrderItem::create([
                    'purchase_order_id' => $purchaseOrder->id,
                    'product_id' => $item['product_id'],
                    'quantity_ordered' => $item['quantity'],
                    'unit_cost' => $item['unit_cost'],
                    'total_cost' => $totalCost,
                    'notes' => $item['notes'] ?? null
                ]);
            }

            $taxAmount = $subtotal * 0.1; // 10% tax - should be configurable
            $discountAmount = $request->discount_amount ?? 0;
            $totalAmount = $subtotal + $taxAmount - $discountAmount;

            $purchaseOrder->update([
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount
            ]);
        });

        return redirect()->route('purchase-orders.index')
            ->with('success', 'Purchase order created successfully.');
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(['supplier', 'user', 'store', 'items.product']);
        return view('purchase-orders.show', compact('purchaseOrder'));
    }

    public function edit(PurchaseOrder $purchaseOrder)
    {
        if (!$purchaseOrder->canBeEdited()) {
            return redirect()->route('purchase-orders.show', $purchaseOrder)
                ->with('error', 'This purchase order cannot be edited.');
        }

        $suppliers = Supplier::active()->orderBy('name')->get();
        $stores = Store::active()->orderBy('name')->get();
        $products = Product::active()->with('category')->orderBy('name')->get();
        $purchaseOrder->load(['items.product']);

        return view('purchase-orders.edit', compact('purchaseOrder', 'suppliers', 'stores', 'products'));
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder)
    {
        if (!$purchaseOrder->canBeEdited()) {
            return redirect()->route('purchase-orders.show', $purchaseOrder)
                ->with('error', 'This purchase order cannot be edited.');
        }

        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'order_date' => 'required|date',
            'expected_date' => 'nullable|date|after_or_equal:order_date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_cost' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $purchaseOrder) {
            $purchaseOrder->update([
                'supplier_id' => $request->supplier_id,
                'store_id' => $request->store_id,
                'order_date' => $request->order_date,
                'expected_date' => $request->expected_date,
                'notes' => $request->notes,
                'terms_conditions' => $request->terms_conditions
            ]);

            // Delete existing items
            $purchaseOrder->items()->delete();

            $subtotal = 0;
            foreach ($request->items as $item) {
                $totalCost = $item['quantity'] * $item['unit_cost'];
                $subtotal += $totalCost;

                PurchaseOrderItem::create([
                    'purchase_order_id' => $purchaseOrder->id,
                    'product_id' => $item['product_id'],
                    'quantity_ordered' => $item['quantity'],
                    'unit_cost' => $item['unit_cost'],
                    'total_cost' => $totalCost,
                    'notes' => $item['notes'] ?? null
                ]);
            }

            $taxAmount = $subtotal * 0.1;
            $discountAmount = $request->discount_amount ?? 0;
            $totalAmount = $subtotal + $taxAmount - $discountAmount;

            $purchaseOrder->update([
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount
            ]);
        });

        return redirect()->route('purchase-orders.show', $purchaseOrder)
            ->with('success', 'Purchase order updated successfully.');
    }

    public function approve(PurchaseOrder $purchaseOrder)
    {
        if (!$purchaseOrder->canBeApproved()) {
            return redirect()->back()->with('error', 'This purchase order cannot be approved.');
        }

        $purchaseOrder->update(['status' => PurchaseOrder::STATUS_APPROVED]);

        return redirect()->back()->with('success', 'Purchase order approved successfully.');
    }

    public function order(PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->status !== PurchaseOrder::STATUS_APPROVED) {
            return redirect()->back()->with('error', 'Only approved purchase orders can be ordered.');
        }

        $purchaseOrder->update(['status' => PurchaseOrder::STATUS_ORDERED]);

        return redirect()->back()->with('success', 'Purchase order sent to supplier.');
    }

    public function receive(Request $request, PurchaseOrder $purchaseOrder)
    {
        if (!$purchaseOrder->canBeReceived()) {
            return redirect()->back()->with('error', 'This purchase order cannot be received.');
        }

        $request->validate([
            'items' => 'required|array',
            'items.*.quantity_received' => 'required|integer|min:0'
        ]);

        DB::transaction(function () use ($request, $purchaseOrder) {
            $allFullyReceived = true;

            foreach ($request->items as $itemId => $itemData) {
                $item = PurchaseOrderItem::findOrFail($itemId);
                $quantityReceived = min($itemData['quantity_received'], $item->quantity_pending);
                
                $item->update([
                    'quantity_received' => $item->quantity_received + $quantityReceived
                ]);

                // Update product stock
                if ($quantityReceived > 0) {
                    $product = $item->product;
                    $product->increment('stock_quantity', $quantityReceived);
                }

                if (!$item->is_fully_received) {
                    $allFullyReceived = false;
                }
            }

            // Update PO status
            $status = $allFullyReceived ? PurchaseOrder::STATUS_RECEIVED : PurchaseOrder::STATUS_PARTIALLY_RECEIVED;
            $purchaseOrder->update([
                'status' => $status,
                'received_date' => $allFullyReceived ? now() : $purchaseOrder->received_date
            ]);
        });

        return redirect()->back()->with('success', 'Items received successfully.');
    }

    public function cancel(PurchaseOrder $purchaseOrder)
    {
        if (in_array($purchaseOrder->status, [PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_CANCELLED])) {
            return redirect()->back()->with('error', 'This purchase order cannot be cancelled.');
        }

        $purchaseOrder->update(['status' => PurchaseOrder::STATUS_CANCELLED]);

        return redirect()->back()->with('success', 'Purchase order cancelled successfully.');
    }

    public function destroy(PurchaseOrder $purchaseOrder)
    {
        if (!$purchaseOrder->canBeEdited()) {
            return redirect()->back()->with('error', 'This purchase order cannot be deleted.');
        }

        $purchaseOrder->delete();

        return redirect()->route('purchase-orders.index')
            ->with('success', 'Purchase order deleted successfully.');
    }
}