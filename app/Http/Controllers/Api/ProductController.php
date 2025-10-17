<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->authorizeResource(Product::class, 'product');
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Product::with(['category', 'supplier', 'taxes']);

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        // Filter by category
        if ($request->has('category_id')) {
            $query->where('category_id', $request->get('category_id'));
        }

        // Filter by supplier
        if ($request->has('supplier_id')) {
            $query->where('supplier_id', $request->get('supplier_id'));
        }

        // Filter by active status
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        // Filter by low stock
        if ($request->boolean('low_stock')) {
            $query->whereRaw('(SELECT SUM(quantity) FROM stock_movements WHERE product_id = products.id) <= min_stock');
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'name');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        $products = $query->paginate($request->get('per_page', 15));

        return ProductResource::collection($products);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = Product::create($request->validated());

        if ($request->has('tax_ids')) {
            $product->taxes()->sync($request->get('tax_ids'));
        }

        $product->load(['category', 'supplier', 'taxes']);

        return response()->json([
            'message' => 'Product created successfully',
            'data' => new ProductResource($product)
        ], 201);
    }

    public function show(Product $product): JsonResponse
    {
        $product->load(['category', 'supplier', 'taxes', 'stockMovements.store']);

        return response()->json([
            'data' => new ProductResource($product)
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $product->update($request->validated());

        if ($request->has('tax_ids')) {
            $product->taxes()->sync($request->get('tax_ids'));
        }

        $product->load(['category', 'supplier', 'taxes']);

        return response()->json([
            'message' => 'Product updated successfully',
            'data' => new ProductResource($product)
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json([
            'message' => 'Product deleted successfully'
        ]);
    }

    public function stock(Request $request, Product $product): JsonResponse
    {
        $storeId = $request->get('store_id');
        $currentStock = $product->getCurrentStock($storeId);

        return response()->json([
            'product_id' => $product->id,
            'store_id' => $storeId,
            'current_stock' => $currentStock,
            'min_stock' => $product->min_stock,
            'max_stock' => $product->max_stock,
            'is_low_stock' => $product->min_stock && $currentStock <= $product->min_stock,
        ]);
    }

    public function bulkUpdate(Request $request): JsonResponse
    {
        $request->validate([
            'products' => 'required|array',
            'products.*.id' => 'required|exists:products,id',
            'action' => 'required|in:activate,deactivate,update_prices,update_category',
            'data' => 'sometimes|array'
        ]);

        $productIds = collect($request->get('products'))->pluck('id');
        $products = Product::whereIn('id', $productIds)->get();

        foreach ($products as $product) {
            $this->authorize('update', $product);
        }

        $updated = 0;
        foreach ($products as $product) {
            switch ($request->get('action')) {
                case 'activate':
                    $product->update(['is_active' => true]);
                    $updated++;
                    break;
                case 'deactivate':
                    $product->update(['is_active' => false]);
                    $updated++;
                    break;
                case 'update_prices':
                    if ($request->has('data.price_adjustment')) {
                        $adjustment = $request->get('data.price_adjustment');
                        $newPrice = $product->price * (1 + $adjustment / 100);
                        $product->update(['price' => $newPrice]);
                        $updated++;
                    }
                    break;
                case 'update_category':
                    if ($request->has('data.category_id')) {
                        $product->update(['category_id' => $request->get('data.category_id')]);
                        $updated++;
                    }
                    break;
            }
        }

        return response()->json([
            'message' => "Successfully updated {$updated} products",
            'updated_count' => $updated
        ]);
    }
}