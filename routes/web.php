<?php

use App\Http\Controllers\BarcodeController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CurrencyController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportImportController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\POSController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\TaxController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\LoyaltyController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/offline', function () {
    return view('offline');
})->name('offline');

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
        Route::post('/send-email-receipt/{sale}', [POSController::class, 'sendEmailReceipt'])->name('send-email-receipt');
        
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
        Route::get('/analytics', [ReportController::class, 'analytics'])->name('analytics');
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

    // Barcode Management
    Route::prefix('barcodes')->name('barcodes.')->group(function () {
        Route::get('/scanner', [BarcodeController::class, 'scanner'])->name('scanner');
        Route::post('/generate/{product}', [BarcodeController::class, 'generate'])->name('generate');
        Route::get('/print/{product}', [BarcodeController::class, 'printLabel'])->name('print');
        Route::post('/bulk-print', [BarcodeController::class, 'bulkPrint'])->name('bulk-print');
        Route::post('/validate', [BarcodeController::class, 'validateBarcode'])->name('validate');
    });

    // API Routes for Barcode
    Route::prefix('api/barcode')->group(function () {
        Route::post('/search', [BarcodeController::class, 'search'])->name('api.barcode.search');
    });

    // API Routes for Real-time Dashboard
    Route::prefix('api/dashboard')->name('api.dashboard.')->group(function () {
        Route::get('/realtime', [DashboardController::class, 'getRealTimeData'])->name('realtime');
        Route::get('/live-sales', [DashboardController::class, 'getLiveSales'])->name('live-sales');
    });

    // Notifications
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::get('/unread', [NotificationController::class, 'getUnread'])->name('unread');
        Route::get('/settings', [NotificationController::class, 'settings'])->name('settings');
        Route::put('/settings', [NotificationController::class, 'updateSettings'])->name('update-settings');
        Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('mark-all-read');
        Route::post('/bulk-action', [NotificationController::class, 'bulkAction'])->name('bulk-action');
        Route::get('/{notification}', [NotificationController::class, 'show'])->name('show');
        Route::patch('/{notification}/read', [NotificationController::class, 'markAsRead'])->name('mark-read');
        Route::delete('/{notification}', [NotificationController::class, 'destroy'])->name('destroy');
    });

    // Export/Import Routes
    Route::prefix('export-import')->name('export-import.')->group(function () {
        Route::get('/', [ExportImportController::class, 'index'])->name('index');
        
        // Export routes
        Route::get('/export/products', [ExportImportController::class, 'exportProducts'])->name('export.products');
        Route::get('/export/sales', [ExportImportController::class, 'exportSales'])->name('export.sales');
        Route::get('/export/customers', [ExportImportController::class, 'exportCustomers'])->name('export.customers');
        
        // Import routes
        Route::post('/import/products', [ExportImportController::class, 'importProducts'])->name('import.products');
    });

    // Currency Management Routes (Admin only)
    Route::middleware(['role:admin'])->prefix('currencies')->name('currencies.')->group(function () {
        Route::get('/', [CurrencyController::class, 'index'])->name('index');
        Route::get('/create', [CurrencyController::class, 'create'])->name('create');
        Route::post('/', [CurrencyController::class, 'store'])->name('store');
        Route::get('/{currency}', [CurrencyController::class, 'show'])->name('show');
        Route::get('/{currency}/edit', [CurrencyController::class, 'edit'])->name('edit');
        Route::put('/{currency}', [CurrencyController::class, 'update'])->name('update');
        Route::delete('/{currency}', [CurrencyController::class, 'destroy'])->name('destroy');
        Route::post('/update-rates', [CurrencyController::class, 'updateRates'])->name('update-rates');
        Route::post('/{currency}/set-base', [CurrencyController::class, 'setBase'])->name('set-base');
        Route::post('/{currency}/toggle', [CurrencyController::class, 'toggle'])->name('toggle');
    });

    // Currency Tools (Available to all authenticated users)
    Route::prefix('currency-tools')->name('currency.')->group(function () {
        Route::get('/calculator', [CurrencyController::class, 'calculator'])->name('calculator');
        Route::get('/rates', [CurrencyController::class, 'rates'])->name('rates');
        Route::post('/convert', [CurrencyController::class, 'convert'])->name('convert');
    });

    // Tax Management Routes (Admin and Manager only)
    Route::middleware(['role:admin,manager'])->prefix('taxes')->name('taxes.')->group(function () {
        Route::get('/', [TaxController::class, 'index'])->name('index');
        Route::get('/create', [TaxController::class, 'create'])->name('create');
        Route::post('/', [TaxController::class, 'store'])->name('store');
        Route::get('/{tax}', [TaxController::class, 'show'])->name('show');
        Route::get('/{tax}/edit', [TaxController::class, 'edit'])->name('edit');
        Route::put('/{tax}', [TaxController::class, 'update'])->name('update');
        Route::delete('/{tax}', [TaxController::class, 'destroy'])->name('destroy');
        Route::post('/{tax}/toggle', [TaxController::class, 'toggle'])->name('toggle');
        Route::post('/bulk-action', [TaxController::class, 'bulkAction'])->name('bulk-action');
        
        // Tax assignments
        Route::post('/{tax}/assign-product', [TaxController::class, 'assignToProduct'])->name('assign-product');
        Route::post('/{tax}/assign-category', [TaxController::class, 'assignToCategory'])->name('assign-category');
        Route::delete('/{tax}/remove-product/{product}', [TaxController::class, 'removeFromProduct'])->name('remove-product');
        Route::delete('/{tax}/remove-category/{category}', [TaxController::class, 'removeFromCategory'])->name('remove-category');
    });

    // Tax Tools (Available to all authenticated users)
    Route::prefix('tax-tools')->name('tax.')->group(function () {
        Route::get('/calculator', [TaxController::class, 'calculator'])->name('calculator');
        Route::post('/calculate', [TaxController::class, 'calculate'])->name('calculate');
        Route::get('/report', [TaxController::class, 'report'])->name('report');
        Route::get('/settings', [TaxController::class, 'settings'])->name('settings');
    });
    
    // Profile Routes
    Route::get('/profile', [UserController::class, 'profile'])->name('profile.edit');
    Route::put('/profile', [UserController::class, 'updateProfile'])->name('profile.update');
    
    // Stock Management Routes (Admin and Manager only)
    Route::middleware('role:admin,manager')->group(function () {
        // Locations
        Route::resource('locations', LocationController::class);
        Route::post('locations/{location}/toggle-status', [LocationController::class, 'toggleStatus'])->name('locations.toggle-status');
        
        // Purchase Orders
        Route::resource('purchase-orders', PurchaseOrderController::class);
        Route::patch('purchase-orders/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve'])->name('purchase-orders.approve');
        Route::patch('purchase-orders/{purchaseOrder}/order', [PurchaseOrderController::class, 'order'])->name('purchase-orders.order');
        Route::patch('purchase-orders/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receive'])->name('purchase-orders.receive');
        Route::patch('purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
        
        // Multi-location Inventory Management
        Route::prefix('inventory')->name('inventory.')->group(function () {
            Route::get('/', [InventoryController::class, 'index'])->name('index');
            Route::get('/product/{product}', [InventoryController::class, 'show'])->name('show');
            Route::post('/adjust/{product}/{location}', [InventoryController::class, 'adjust'])->name('adjust');
            Route::post('/transfer', [InventoryController::class, 'transfer'])->name('transfer');
            Route::get('/movements', [InventoryController::class, 'movements'])->name('movements');
            Route::get('/low-stock', [InventoryController::class, 'lowStock'])->name('low-stock');
            Route::get('/overstock', [InventoryController::class, 'overstock'])->name('overstock');
            Route::get('/valuation', [InventoryController::class, 'valuation'])->name('valuation');
            Route::put('/stock-levels/{product}/{location}', [InventoryController::class, 'updateStockLevels'])->name('update-stock-levels');
            
            // Inventory Automation
            Route::prefix('automation')->name('automation.')->group(function () {
                Route::get('/', [\App\Http\Controllers\InventoryAutomationController::class, 'index'])->name('index');
                Route::post('/generate-orders', [\App\Http\Controllers\InventoryAutomationController::class, 'generateAutomatedOrders'])->name('generate-orders');
                Route::post('/optimize-reorder-points', [\App\Http\Controllers\InventoryAutomationController::class, 'optimizeReorderPoints'])->name('optimize-reorder-points');
                Route::post('/update-reorder-settings', [\App\Http\Controllers\InventoryAutomationController::class, 'updateReorderSettings'])->name('update-reorder-settings');
                Route::get('/demand-forecast/{product}', [\App\Http\Controllers\InventoryAutomationController::class, 'getDemandForecast'])->name('demand-forecast');
            });
        });

        // Stock Transfers
        Route::prefix('stock')->name('stock.')->group(function () {
            Route::resource('transfers', StockTransferController::class);
            Route::post('transfers/{stockTransfer}/complete', [StockTransferController::class, 'complete'])->name('transfers.complete');
            Route::post('transfers/{stockTransfer}/cancel', [StockTransferController::class, 'cancel'])->name('transfers.cancel');
            
            // Stock Adjustments
            Route::resource('adjustments', StockAdjustmentController::class);
        });
    });
    
    // Loyalty Program Routes
    Route::prefix('loyalty')->name('loyalty.')->group(function () {
        Route::get('/', [LoyaltyController::class, 'index'])->name('index');
        Route::get('/tiers', [LoyaltyController::class, 'tiers'])->name('tiers');
        Route::get('/customer/{customer}', [LoyaltyController::class, 'customer'])->name('customer');
        Route::post('/search-by-card', [LoyaltyController::class, 'searchByCard'])->name('search-by-card');
        Route::post('/add-points', [LoyaltyController::class, 'addPoints'])->name('add-points');
        Route::get('/stats', [LoyaltyController::class, 'getStats'])->name('stats');
    });

    // Payment Routes
    Route::prefix('payments')->name('payments.')->group(function () {
        Route::get('/', [PaymentController::class, 'index'])->name('index');
        Route::get('/sale/{sale}', [PaymentController::class, 'getSalePayments'])->name('sale-payments');
        Route::post('/refund/{transaction}', [PaymentController::class, 'refundPayment'])->name('refund');
    });

    // API Routes for Payments
    Route::prefix('api/payments')->name('api.payments.')->group(function () {
        Route::get('/methods', [PaymentController::class, 'getPaymentMethods'])->name('methods');
        Route::post('/process', [PaymentController::class, 'processPayment'])->name('process');
        Route::get('/sale/{sale}', [PaymentController::class, 'getSalePayments'])->name('sale-payments');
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
