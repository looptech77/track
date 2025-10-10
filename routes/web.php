<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\POSController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Auth::routes(['register' => false]); // Disable registration

Route::middleware(['auth', 'role:admin,manager,cashier'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/home', [DashboardController::class, 'index'])->name('home');
    
    // POS Routes
    Route::prefix('pos')->name('pos.')->group(function () {
        Route::get('/', [POSController::class, 'index'])->name('index');
        Route::post('/add-item', [POSController::class, 'addItem'])->name('add-item');
        Route::post('/remove-item', [POSController::class, 'removeItem'])->name('remove-item');
        Route::post('/update-quantity', [POSController::class, 'updateQuantity'])->name('update-quantity');
        Route::post('/apply-discount', [POSController::class, 'applyDiscount'])->name('apply-discount');
        Route::post('/process-sale', [POSController::class, 'processSale'])->name('process-sale');
        Route::get('/receipt/{sale}', [POSController::class, 'receipt'])->name('receipt');
        
        // Hold functionality
        Route::post('/hold-sale', [POSController::class, 'holdSale'])->name('hold-sale');
        Route::get('/held-sales', [POSController::class, 'getHeldSales'])->name('held-sales');
        Route::post('/resume-sale/{id}', [POSController::class, 'resumeSale'])->name('resume-sale');
        Route::delete('/held-sale/{id}', [POSController::class, 'deleteHeldSale'])->name('delete-held-sale');
        Route::get('/cart', [POSController::class, 'getCart'])->name('get-cart');
    });
    
    // Product Routes
    Route::resource('products', ProductController::class);
    Route::post('products/{product}/toggle-status', [ProductController::class, 'toggleStatus'])->name('products.toggle-status');
    
    // Category Routes
    Route::resource('categories', CategoryController::class);
    Route::post('categories/{category}/toggle-status', [CategoryController::class, 'toggleStatus'])->name('categories.toggle-status');
    
    // Customer Routes
    Route::resource('customers', CustomerController::class);
    Route::post('customers/{customer}/toggle-status', [CustomerController::class, 'toggleStatus'])->name('customers.toggle-status');
    
    // Sales Routes
    Route::resource('sales', SaleController::class)->only(['index', 'show']);
    Route::post('sales/{sale}/refund', [SaleController::class, 'refund'])->name('sales.refund')->middleware('role:admin,manager');
    
    // Reports Routes (Admin and Manager only)
    Route::middleware('role:admin,manager')->prefix('report')->name('report.')->group(function () {
        Route::get('/sales', [ReportController::class, 'sales'])->name('sales');
        Route::get('/stockins', [ReportController::class, 'stockins'])->name('stockins');
        Route::get('/stock/alerts', [ReportController::class, 'stockAlerts'])->name('stock.alerts');
        Route::get('/stock/location', [ReportController::class, 'stockLocation'])->name('stock.location');
        Route::get('/associates/customers', [ReportController::class, 'customers'])->name('associates.customers');
        Route::get('/associates/suppliers', [ReportController::class, 'suppliers'])->name('associates.suppliers');
        Route::get('/export-sales', [ReportController::class, 'exportSales'])->name('export-sales');
        Route::get('/export-inventory', [ReportController::class, 'exportInventory'])->name('export-inventory');
    });
    
    // Settings Routes (Admin and Manager only) - Match reference site structure
    Route::middleware('role:admin,manager')->group(function () {
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::get('/setting/settings', [SettingsController::class, 'index'])->name('setting.settings'); // Alternative route to match reference
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::get('/settings/reset', [SettingsController::class, 'reset'])->name('settings.reset');
    });
    
    // Store Management Routes (Admin only)
    Route::middleware('role:admin')->group(function () {
        Route::resource('stores', StoreController::class);
        Route::post('stores/{store}/toggle-status', [StoreController::class, 'toggleStatus'])->name('stores.toggle-status');
        Route::post('stores/switch', [StoreController::class, 'switchStore'])->name('stores.switch');
    });
    
    // User Management Routes (Admin only)
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class);
        Route::post('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
    });
    
    // Profile Routes
    Route::get('/profile', [UserController::class, 'profile'])->name('profile.edit');
    Route::put('/profile', [UserController::class, 'updateProfile'])->name('profile.update');
    
    // Stock Management Routes (Admin and Manager only)
    Route::middleware('role:admin,manager')->group(function () {
        // Locations
        Route::resource('locations', LocationController::class);
        Route::post('locations/{location}/toggle-status', [LocationController::class, 'toggleStatus'])->name('locations.toggle-status');
        
        // Stock Transfers
        Route::prefix('stock')->name('stock.')->group(function () {
            Route::resource('transfers', StockTransferController::class);
            Route::post('transfers/{stockTransfer}/complete', [StockTransferController::class, 'complete'])->name('transfers.complete');
            Route::post('transfers/{stockTransfer}/cancel', [StockTransferController::class, 'cancel'])->name('transfers.cancel');
            
            // Stock Adjustments
            Route::resource('adjustments', StockAdjustmentController::class);
        });
    });
    
    // Test API route for stores
    Route::get('/test-stores', function () {
        $storeController = new StoreController();
        $stores = \App\Models\Store::active()->orderBy('name')->get();
        $currentStore = $storeController->getCurrentStore();
        
        return response()->json([
            'stores' => $stores,
            'current_store_id' => $currentStore ? $currentStore->id : null,
            'current_store' => $currentStore
        ]);
    });
});
