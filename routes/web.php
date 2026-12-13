<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
});

Route::get('/dashboard', \App\Http\Controllers\Warehouse\DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');


// Products
Route::middleware('auth')->prefix('products')->name('products.')->group(function () {
    Route::get('/help', function () {
        return view('help.products');
    })->name('help');
    Route::get('/', [\App\Modules\Catalog\Controllers\ProductController::class, 'index'])->name('index');
    Route::get('/create', [\App\Modules\Catalog\Controllers\ProductController::class, 'create'])->name('create');
    Route::post('/', [\App\Modules\Catalog\Controllers\ProductController::class, 'store'])->name('store');
    Route::get('/import', [\App\Http\Controllers\Warehouse\ProductImportController::class, 'index'])->name('import');
    Route::get('/import/template', [\App\Http\Controllers\Warehouse\ProductImportController::class, 'template'])->name('import.template');
    Route::post('/import/preview', [\App\Http\Controllers\Warehouse\ProductImportController::class, 'preview'])->name('import.preview');
    Route::post('/import/confirm', [\App\Http\Controllers\Warehouse\ProductImportController::class, 'confirm'])->name('import.confirm');
    Route::get('/{product}/label', [\App\Http\Controllers\Warehouse\LabelController::class, 'product'])->name('label');
    Route::get('/{product}', [\App\Modules\Catalog\Controllers\ProductController::class, 'show'])->name('show');
    Route::get('/{product}/edit', [\App\Modules\Catalog\Controllers\ProductController::class, 'edit'])->name('edit');
    Route::put('/{product}', [\App\Modules\Catalog\Controllers\ProductController::class, 'update'])->name('update');
    Route::delete('/{product}', [\App\Modules\Catalog\Controllers\ProductController::class, 'destroy'])->name('destroy');
});

// Product Tags
Route::middleware('auth')->prefix('tags')->name('tags.')->group(function () {
    Route::get('/help', function () {
        return view('help.tags');
    })->name('help');
    Route::get('/', [\App\Modules\Catalog\Controllers\ProductTagController::class, 'index'])->name('index');
    Route::get('/create', [\App\Modules\Catalog\Controllers\ProductTagController::class, 'create'])->name('create');
    Route::post('/', [\App\Modules\Catalog\Controllers\ProductTagController::class, 'store'])->name('store');
    Route::get('/{tag}/edit', [\App\Modules\Catalog\Controllers\ProductTagController::class, 'edit'])->name('edit');
    Route::put('/{tag}', [\App\Modules\Catalog\Controllers\ProductTagController::class, 'update'])->name('update');
    Route::delete('/{tag}', [\App\Modules\Catalog\Controllers\ProductTagController::class, 'destroy'])->name('destroy');
});

// Product Brands
Route::middleware('auth')->prefix('brands')->name('brands.')->group(function () {
    Route::get('/help', function () {
        return view('help.brands');
    })->name('help');
    Route::get('/', [\App\Modules\Catalog\Controllers\ProductBrandController::class, 'index'])->name('index');
    Route::get('/create', [\App\Modules\Catalog\Controllers\ProductBrandController::class, 'create'])->name('create');
    Route::post('/', [\App\Modules\Catalog\Controllers\ProductBrandController::class, 'store'])->name('store');
    Route::get('/{brand}/edit', [\App\Modules\Catalog\Controllers\ProductBrandController::class, 'edit'])->name('edit');
    Route::put('/{brand}', [\App\Modules\Catalog\Controllers\ProductBrandController::class, 'update'])->name('update');
    Route::delete('/{brand}', [\App\Modules\Catalog\Controllers\ProductBrandController::class, 'destroy'])->name('destroy');
});

// Product Attributes
Route::middleware('auth')->prefix('attributes')->name('attributes.')->group(function () {
    Route::get('/help', function () {
        return view('help.attributes');
    })->name('help');
    Route::get('/', [\App\Modules\Catalog\Controllers\ProductAttributeController::class, 'index'])->name('index');
    Route::get('/create', [\App\Modules\Catalog\Controllers\ProductAttributeController::class, 'create'])->name('create');
    Route::post('/', [\App\Modules\Catalog\Controllers\ProductAttributeController::class, 'store'])->name('store');
    Route::get('/{attribute}/edit', [\App\Modules\Catalog\Controllers\ProductAttributeController::class, 'edit'])->name('edit');
    Route::put('/{attribute}', [\App\Modules\Catalog\Controllers\ProductAttributeController::class, 'update'])->name('update');
    Route::delete('/{attribute}', [\App\Modules\Catalog\Controllers\ProductAttributeController::class, 'destroy'])->name('destroy');
    Route::post('/{attribute}/values', [\App\Modules\Catalog\Controllers\ProductAttributeController::class, 'addValue'])->name('values.store');
    Route::delete('/values/{value}', [\App\Modules\Catalog\Controllers\ProductAttributeController::class, 'deleteValue'])->name('values.destroy');
});

// Customers
Route::middleware('auth')->prefix('customers')->name('customers.')->group(function () {
    Route::get('/help', function () {
        return view('help.customers');
    })->name('help');
    Route::get('/', [\App\Modules\Partners\Controllers\CustomerController::class, 'index'])->name('index');
    Route::get('/create', [\App\Modules\Partners\Controllers\CustomerController::class, 'create'])->name('create');
    Route::post('/', [\App\Modules\Partners\Controllers\CustomerController::class, 'store'])->name('store');
    Route::get('/{customer}', [\App\Modules\Partners\Controllers\CustomerController::class, 'show'])->name('show');
    Route::get('/{customer}/edit', [\App\Modules\Partners\Controllers\CustomerController::class, 'edit'])->name('edit');
    Route::put('/{customer}', [\App\Modules\Partners\Controllers\CustomerController::class, 'update'])->name('update');
    Route::delete('/{customer}', [\App\Modules\Partners\Controllers\CustomerController::class, 'destroy'])->name('destroy');
});

// Suppliers
Route::middleware('auth')->prefix('suppliers')->name('suppliers.')->group(function () {
    Route::get('/help', function () {
        return view('help.suppliers');
    })->name('help');
    Route::get('/', [\App\Modules\Partners\Controllers\SupplierController::class, 'index'])->name('index');
    Route::get('/create', [\App\Modules\Partners\Controllers\SupplierController::class, 'create'])->name('create');
    Route::post('/', [\App\Modules\Partners\Controllers\SupplierController::class, 'store'])->name('store');
    Route::get('/{supplier}', [\App\Modules\Partners\Controllers\SupplierController::class, 'show'])->name('show');
    Route::get('/{supplier}/edit', [\App\Modules\Partners\Controllers\SupplierController::class, 'edit'])->name('edit');
    Route::put('/{supplier}', [\App\Modules\Partners\Controllers\SupplierController::class, 'update'])->name('update');
    Route::delete('/{supplier}', [\App\Modules\Partners\Controllers\SupplierController::class, 'destroy'])->name('destroy');
});

// Warehouses
Route::middleware('auth')->prefix('warehouses')->name('warehouses.')->group(function () {
    Route::get('/help', function () {
        return view('help.warehouse');
    })->name('help');
    Route::get('/', [\App\Modules\Warehouse\Controllers\WarehouseController::class, 'index'])->name('index');
    Route::get('/create', [\App\Modules\Warehouse\Controllers\WarehouseController::class, 'create'])->name('create');
    Route::post('/', [\App\Modules\Warehouse\Controllers\WarehouseController::class, 'store'])->name('store');
    Route::get('/{warehouse}', [\App\Modules\Warehouse\Controllers\WarehouseController::class, 'show'])->name('show');
    Route::get('/{warehouse}/edit', [\App\Modules\Warehouse\Controllers\WarehouseController::class, 'edit'])->name('edit');
    Route::put('/{warehouse}', [\App\Modules\Warehouse\Controllers\WarehouseController::class, 'update'])->name('update');
    Route::delete('/{warehouse}', [\App\Modules\Warehouse\Controllers\WarehouseController::class, 'destroy'])->name('destroy');
});

// Stock
Route::middleware('auth')->prefix('stock')->name('stock.')->group(function () {
    Route::get('/', [\App\Modules\Warehouse\Controllers\StockController::class, 'index'])->name('index');
    Route::post('/scan', [\App\Modules\Warehouse\Controllers\StockController::class, 'scan'])->name('scan');
    Route::post('/{stock}/count', [\App\Modules\Warehouse\Controllers\StockController::class, 'count'])->name('count');
    Route::get('/export', [\App\Http\Controllers\Warehouse\InventoryExportController::class, 'stock'])->name('export');
    Route::get('/movements/export', [\App\Http\Controllers\Warehouse\InventoryExportController::class, 'movements'])->name('movements.export');
    Route::get('/movements/create', [\App\Modules\Warehouse\Controllers\StockController::class, 'createMovement'])->name('movements.create');
    Route::post('/movements', [\App\Modules\Warehouse\Controllers\StockController::class, 'storeMovement'])->name('movements.store');
    Route::get('/{stock}', [\App\Modules\Warehouse\Controllers\StockController::class, 'show'])->name('show');
});

// Locations
Route::middleware('auth')->prefix('locations')->name('locations.')->group(function () {
    Route::get('/create', [\App\Modules\Warehouse\Controllers\LocationController::class, 'create'])->name('create');
    Route::post('/', [\App\Modules\Warehouse\Controllers\LocationController::class, 'store'])->name('store');
    Route::get('/{location}/label', [\App\Http\Controllers\Warehouse\LabelController::class, 'location'])->name('label');
    Route::get('/{location}/edit', [\App\Modules\Warehouse\Controllers\LocationController::class, 'edit'])->name('edit');
    Route::put('/{location}', [\App\Modules\Warehouse\Controllers\LocationController::class, 'update'])->name('update');
    Route::delete('/{location}', [\App\Modules\Warehouse\Controllers\LocationController::class, 'destroy'])->name('destroy');
});

// Sales Orders
Route::middleware('auth')->prefix('sales/orders')->name('sales.orders.')->group(function () {
    Route::get('/help', function () {
        return view('help.sales');
    })->name('help');
    Route::get('/', [\App\Modules\Sales\Controllers\SalesOrderController::class, 'index'])->name('index');
    Route::get('/create', [\App\Modules\Sales\Controllers\SalesOrderController::class, 'create'])->name('create');
    Route::post('/', [\App\Modules\Sales\Controllers\SalesOrderController::class, 'store'])->name('store');
    Route::get('/{salesOrder}/picking', [\App\Http\Controllers\Warehouse\PickingController::class, 'show'])->name('picking');
    Route::post('/{salesOrder}/picking/claim', [\App\Http\Controllers\Warehouse\PickingController::class, 'claim'])->name('picking.claim');
    Route::post('/{salesOrder}/picking/release', [\App\Http\Controllers\Warehouse\PickingController::class, 'release'])->name('picking.release');
    Route::post('/{salesOrder}/picking/scan', [\App\Http\Controllers\Warehouse\PickingController::class, 'scan'])->name('picking.scan');
    Route::post('/{salesOrder}/picking/stage', [\App\Http\Controllers\Warehouse\PickingController::class, 'stage'])->name('picking.stage');
    Route::post('/{salesOrder}/picking/line', [\App\Http\Controllers\Warehouse\PickingController::class, 'update'])->name('picking.update');
    Route::get('/{salesOrder}', [\App\Modules\Sales\Controllers\SalesOrderController::class, 'show'])->name('show');
    Route::post('/{salesOrder}/confirm', [\App\Modules\Sales\Controllers\SalesOrderController::class, 'confirm'])->name('confirm');
    Route::post('/{salesOrder}/cancel', [\App\Modules\Sales\Controllers\SalesOrderController::class, 'cancel'])->name('cancel');
    Route::post('/{salesOrder}/complete', [\App\Modules\Sales\Controllers\SalesOrderController::class, 'complete'])->name('complete');
    Route::delete('/{salesOrder}', [\App\Modules\Sales\Controllers\SalesOrderController::class, 'destroy'])->name('destroy');
});

// Purchase Orders
Route::middleware('auth')->prefix('purchases/orders')->name('purchases.orders.')->group(function () {
    Route::get('/help', function () {
        return view('help.purchases');
    })->name('help');
    Route::get('/', [\App\Modules\Purchases\Controllers\PurchaseOrderController::class, 'index'])->name('index');
    Route::get('/create', [\App\Modules\Purchases\Controllers\PurchaseOrderController::class, 'create'])->name('create');
    Route::post('/', [\App\Modules\Purchases\Controllers\PurchaseOrderController::class, 'store'])->name('store');
    Route::get('/{purchaseOrder}', [\App\Modules\Purchases\Controllers\PurchaseOrderController::class, 'show'])->name('show');
    Route::post('/{purchaseOrder}/confirm', [\App\Modules\Purchases\Controllers\PurchaseOrderController::class, 'confirm'])->name('confirm');
    Route::post('/{purchaseOrder}/cancel', [\App\Modules\Purchases\Controllers\PurchaseOrderController::class, 'cancel'])->name('cancel');
    Route::post('/{purchaseOrder}/create-receipt', [\App\Modules\Purchases\Controllers\PurchaseOrderController::class, 'createReceipt'])->name('create-receipt');
});

// Lots
Route::middleware('auth')->prefix('purchases/lots')->name('purchases.lots.')->group(function () {
    Route::get('/', [\App\Modules\Purchases\Controllers\LotController::class, 'index'])->name('index');
    Route::get('/{lot}/label', [\App\Http\Controllers\Warehouse\LabelController::class, 'lot'])->name('label');
    Route::get('/{lot}', [\App\Modules\Purchases\Controllers\LotController::class, 'show'])->name('show');
});

// Shipments
Route::middleware('auth')->prefix('sales/shipments')->name('sales.shipments.')->group(function () {
    Route::get('/', [\App\Modules\Sales\Controllers\ShipmentController::class, 'index'])->name('index');
    Route::get('/{shipment}', [\App\Modules\Sales\Controllers\ShipmentController::class, 'show'])->name('show');
    Route::post('/{shipment}/ship', [\App\Modules\Sales\Controllers\ShipmentController::class, 'ship'])->name('ship');
});


// Receipts
Route::middleware('auth')->prefix('purchases/receipts')->name('purchases.receipts.')->group(function () {
    Route::get('/', [\App\Modules\Purchases\Controllers\ReceiptController::class, 'index'])->name('index');
    Route::get('/{receipt}', [\App\Modules\Purchases\Controllers\ReceiptController::class, 'show'])->name('show');
    Route::post('/{receipt}/receive', [\App\Modules\Purchases\Controllers\ReceiptController::class, 'receive'])->name('receive');
});


Route::middleware('auth')->group(function () {
    // Profile (using new Users module)
    Route::get('/profile', [\App\Modules\Users\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [\App\Modules\Users\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [\App\Modules\Users\Controllers\ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::delete('/profile', [\App\Modules\Users\Controllers\ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // Users Management
    Route::middleware('auth')->prefix('users')->name('users.')->group(function () {
        Route::get('/', [\App\Modules\Users\Controllers\UserController::class, 'index'])->name('index');
        Route::get('/create', [\App\Modules\Users\Controllers\UserController::class, 'create'])->name('create');
        Route::post('/', [\App\Modules\Users\Controllers\UserController::class, 'store'])->name('store');
        Route::get('/{user}', [\App\Modules\Users\Controllers\UserController::class, 'show'])->name('show');
        Route::get('/{user}/edit', [\App\Modules\Users\Controllers\UserController::class, 'edit'])->name('edit');
        Route::put('/{user}', [\App\Modules\Users\Controllers\UserController::class, 'update'])->name('update');
        Route::delete('/{user}', [\App\Modules\Users\Controllers\UserController::class, 'destroy'])->name('destroy');
    });
    
    // Security Settings
    Route::middleware('auth')->prefix('security')->name('security.')->group(function () {
        Route::get('/', [\App\Modules\Users\Controllers\SecurityController::class, 'index'])->name('index');
        Route::get('/password', [\App\Modules\Users\Controllers\SecurityController::class, 'showPasswordForm'])->name('password');
        Route::put('/password', [\App\Modules\Users\Controllers\SecurityController::class, 'updatePassword'])->name('password.update');
        Route::post('/logout-other-devices', [\App\Modules\Users\Controllers\SecurityController::class, 'logoutOtherDevices'])->middleware('throttle:6,1')->name('logout-other-devices');
    });
});

// Documentación de la API (disponible para usuarios autenticados).
Route::get('/documentation/api', function () {
    $path = base_path('docs/API-v1.md');
    abort_unless(is_readable($path), 404);
    $markdown = file_get_contents($path);
    $documentation = \Illuminate\Support\Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    $endpoints = collect(\Illuminate\Support\Facades\Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'api/v1/') && (str_contains($route->getActionName(), 'Api\\V1\\WmsController') || str_contains($route->getActionName(), 'Api\\V1\\PickingController')))
        ->flatMap(fn ($route) => collect($route->methods())->reject(fn ($method) => $method === 'HEAD')
            ->map(fn ($method) => ['method' => $method, 'path' => '/'. $route->uri()]))
        ->sortBy([['path', 'asc'], ['method', 'asc']])->values();
    return view('help.api', ['documentation' => $documentation, 'endpoints' => $endpoints, 'apiBase' => url('/api/v1')]);
})->middleware('auth')->name('documentation.api');

// Settings
Route::middleware('auth')->prefix('settings')->name('settings.')->group(function () {
    Route::get('/', [\App\Modules\Settings\Controllers\SettingsController::class, 'index'])->name('index');
    Route::put('/', [\App\Modules\Settings\Controllers\SettingsController::class, 'update'])->name('update');
});

// Reports

require __DIR__.'/auth.php';

