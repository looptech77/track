<?php

use App\Http\Controllers\StoreController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Store API routes
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/stores', function () {
        $storeController = new StoreController();
        $stores = \App\Models\Store::active()->orderBy('name')->get();
        $currentStore = $storeController->getCurrentStore();
        
        return response()->json([
            'stores' => $stores,
            'current_store_id' => $currentStore ? $currentStore->id : null,
            'current_store' => $currentStore
        ]);
    });
    
    // Inventory Automation API routes
    Route::get('/inventory/analytics', [\App\Http\Controllers\InventoryAutomationController::class, 'getInventoryAnalytics']);
    Route::get('/products/{product}', function ($id) {
        $product = \App\Models\Product::findOrFail($id);
        return response()->json($product);
    });
});