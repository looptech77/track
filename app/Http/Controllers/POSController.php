<?php

namespace App\Http\Controllers;

use App\Mail\ReceiptMail;
use App\Models\Customer;
use App\Models\HeldSale;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class POSController extends Controller
{
    public function index()
    {
        $products = Product::with('category')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
            
        $customers = Customer::where('is_active', true)
            ->orderBy('name')
            ->get();
            
        $held_sales = HeldSale::with('user')
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->get();
            
        // Get currency settings
        $currency_symbol = Setting::get('general.currency_symbol', '$');
        $currency_code = Setting::get('general.currency', 'USD');
        $decimal_places = Setting::get('general.decimal_places', 2);
            
        return view('pos.index', compact('products', 'customers', 'held_sales', 'currency_symbol', 'currency_code', 'decimal_places'));
    }

    public function addItem(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1'
        ]);

        $product = Product::findOrFail($request->product_id);
        
        if ($product->track_stock && $product->stock_quantity < $request->quantity) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient stock. Available: ' . $product->stock_quantity
            ]);
        }

        $cart = session()->get('cart', []);
        $productId = $request->product_id;

        if (isset($cart[$productId])) {
            $cart[$productId]['quantity'] += $request->quantity;
        } else {
            $cart[$productId] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'price' => $product->price,
                'quantity' => $request->quantity,
                'total' => $product->price * $request->quantity
            ];
        }

        $cart[$productId]['total'] = $cart[$productId]['price'] * $cart[$productId]['quantity'];
        session()->put('cart', $cart);

        return response()->json([
            'success' => true,
            'cart' => $cart,
            'cart_total' => array_sum(array_column($cart, 'total'))
        ]);
    }

    public function removeItem(Request $request)
    {
        $cart = session()->get('cart', []);
        unset($cart[$request->product_id]);
        session()->put('cart', $cart);

        return response()->json([
            'success' => true,
            'cart' => $cart,
            'cart_total' => array_sum(array_column($cart, 'total'))
        ]);
    }

    public function updateQuantity(Request $request)
    {
        $request->validate([
            'product_id' => 'required',
            'quantity' => 'required|integer|min:1'
        ]);

        $cart = session()->get('cart', []);
        $productId = $request->product_id;

        if (isset($cart[$productId])) {
            $product = Product::find($productId);
            
            if ($product->track_stock && $product->stock_quantity < $request->quantity) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient stock. Available: ' . $product->stock_quantity
                ]);
            }

            $cart[$productId]['quantity'] = $request->quantity;
            $cart[$productId]['total'] = $cart[$productId]['price'] * $request->quantity;
            session()->put('cart', $cart);
        }

        return response()->json([
            'success' => true,
            'cart' => $cart,
            'cart_total' => array_sum(array_column($cart, 'total'))
        ]);
    }

    public function processSale(Request $request)
    {
        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'payment_method' => 'required|in:cash,card,mobile,bank_transfer',
            'paid_amount' => 'required|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'send_email_receipt' => 'nullable|boolean'
        ]);

        $cart = session()->get('cart', []);
        
        if (empty($cart)) {
            return response()->json([
                'success' => false,
                'message' => 'Cart is empty'
            ]);
        }

        DB::beginTransaction();
        
        try {
            $subtotal = array_sum(array_column($cart, 'total'));
            $discountAmount = $request->discount_amount ?? 0;
            $taxAmount = $request->tax_amount ?? 0;
            $totalAmount = $subtotal - $discountAmount + $taxAmount;
            $paidAmount = $request->paid_amount;
            $changeAmount = $paidAmount - $totalAmount;

            if ($paidAmount < $totalAmount) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient payment amount'
                ]);
            }

            // Create sale
            $sale = Sale::create([
                'customer_id' => $request->customer_id,
                'user_id' => auth()->id(),
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'change_amount' => $changeAmount,
                'payment_method' => $request->payment_method,
                'status' => 'completed',
                'notes' => $request->notes
            ]);

            // Create sale items and update stock
            foreach ($cart as $item) {
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['price'],
                    'total_price' => $item['total']
                ]);

                // Update product stock
                $product = Product::find($item['product_id']);
                if ($product->track_stock) {
                    $product->decrement('stock_quantity', $item['quantity']);
                }
            }

            // Update customer stats if customer is selected
            if ($request->customer_id) {
                $customer = Customer::find($request->customer_id);
                $customer->increment('total_spent', $totalAmount);
                $customer->increment('total_orders');
            }

            // Clean up any held sales that might match this cart (safeguard)
            // This handles edge cases where a held sale wasn't properly deleted during resume
            $this->cleanupMatchingHeldSales($cart, $request->customer_id, $discountAmount, $taxAmount);

            DB::commit();
            
            // Send email receipt if customer has email and email receipts are enabled
            if ($request->customer_id) {
                $customer = Customer::find($request->customer_id);
                if ($customer && $customer->email && $request->send_email_receipt) {
                    try {
                        Mail::to($customer->email)->send(new ReceiptMail($sale));
                    } catch (\Exception $e) {
                        // Log email error but don't fail the sale
                        \Log::error('Failed to send receipt email: ' . $e->getMessage());
                    }
                }
            }
            
            // Clear cart
            session()->forget('cart');

            return response()->json([
                'success' => true,
                'sale_id' => $sale->id,
                'message' => 'Sale completed successfully',
                'email_sent' => $request->customer_id && $request->send_email_receipt && Customer::find($request->customer_id)?->email
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error processing sale: ' . $e->getMessage()
            ]);
        }
    }

    public function receipt(Sale $sale)
    {
        $sale->load(['customer', 'user', 'saleItems.product']);
        return view('pos.receipt', compact('sale'));
    }

    public function holdSale(Request $request)
    {
        try {
            $request->validate([
                'cart' => 'required|array',
                'customer_id' => 'nullable|exists:customers,id',
                'discount_amount' => 'nullable|numeric|min:0',
                'tax_amount' => 'nullable|numeric|min:0',
                'notes' => 'nullable|string|max:500',
            ]);

            if (empty($request->cart)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cart is empty'
                ]);
            }

            $saleData = [
                'cart' => $request->cart,
                'customer_id' => $request->customer_id,
                'discount_amount' => $request->discount_amount ?? 0,
                'tax_amount' => $request->tax_amount ?? 0,
                'notes' => $request->notes,
            ];

            $heldSale = HeldSale::create([
                'user_id' => auth()->id(),
                'store_id' => session('current_store_id'),
                'sale_data' => $saleData,
            ]);

            // Clear the session cart
            session()->forget('cart');

            return response()->json([
                'success' => true,
                'message' => 'Sale held successfully',
                'held_sale_id' => $heldSale->id
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error holding sale: ' . $e->getMessage()
            ]);
        }
    }

    public function getHeldSales()
    {
        try {
            $heldSales = HeldSale::where('user_id', auth()->id())
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'held_sales' => $heldSales
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error loading held sales: ' . $e->getMessage()
            ]);
        }
    }

    public function resumeSale($id)
    {
        try {
            $heldSale = HeldSale::where('id', $id)
                ->where('user_id', auth()->id())
                ->first();

            if (!$heldSale) {
                return response()->json([
                    'success' => false,
                    'message' => 'Held sale not found'
                ]);
            }

            // Get the sale data before deleting
            $saleData = $heldSale->sale_data;
            
            // Restore cart to session so backend operations work properly
            session(['cart' => $saleData['cart'] ?? []]);
            
            // Delete the held sale after resuming
            $heldSale->delete();

            return response()->json([
                'success' => true,
                'sale_data' => $saleData,
                'message' => 'Sale resumed successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error resuming sale: ' . $e->getMessage()
            ]);
        }
    }

    public function getCart()
    {
        $cart = session()->get('cart', []);
        return response()->json([
            'success' => true,
            'cart' => $cart,
            'cart_total' => array_sum(array_column($cart, 'total'))
        ]);
    }

    public function deleteHeldSale($id)
    {
        try {
            $heldSale = HeldSale::where('id', $id)
                ->where('user_id', auth()->id())
                ->first();

            if (!$heldSale) {
                return response()->json([
                    'success' => false,
                    'message' => 'Held sale not found'
                ]);
            }

            $heldSale->delete();

            return response()->json([
                'success' => true,
                'message' => 'Held sale deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting held sale: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Clean up any held sales that match the current cart data
     * This is a safeguard to ensure held sales are properly removed after processing
     */
    private function cleanupMatchingHeldSales($cart, $customerId, $discountAmount, $taxAmount)
    {
        try {
            $heldSales = HeldSale::where('user_id', auth()->id())->get();
            
            foreach ($heldSales as $heldSale) {
                $saleData = $heldSale->sale_data;
                
                // Check if this held sale matches the current cart
                if ($this->cartsMatch($cart, $saleData['cart'] ?? []) &&
                    ($saleData['customer_id'] ?? null) == $customerId &&
                    ($saleData['discount_amount'] ?? 0) == $discountAmount &&
                    ($saleData['tax_amount'] ?? 0) == $taxAmount) {
                    
                    $heldSale->delete();
                }
            }
        } catch (\Exception $e) {
            // Log the error but don't fail the sale processing
            \Log::warning('Failed to cleanup matching held sales: ' . $e->getMessage());
        }
    }

    /**
     * Check if two carts contain the same items and quantities
     */
    private function cartsMatch($cart1, $cart2)
    {
        if (count($cart1) !== count($cart2)) {
            return false;
        }

        foreach ($cart1 as $productId => $item1) {
            if (!isset($cart2[$productId])) {
                return false;
            }
            
            $item2 = $cart2[$productId];
            
            if ($item1['product_id'] != $item2['product_id'] ||
                $item1['quantity'] != $item2['quantity'] ||
                abs($item1['price'] - $item2['price']) > 0.01) {
                return false;
            }
        }

        return true;
    }

    /**
     * Send email receipt for an existing sale
     */
    public function sendEmailReceipt(Request $request, Sale $sale)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        try {
            $sale->load(['customer', 'user', 'saleItems.product']);
            Mail::to($request->email)->send(new ReceiptMail($sale));

            return response()->json([
                'success' => true,
                'message' => 'Receipt sent successfully to ' . $request->email
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send receipt: ' . $e->getMessage()
            ], 500);
        }
    }
}
