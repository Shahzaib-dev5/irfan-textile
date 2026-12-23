<?php

use App\Modules\Sales\Http\Controllers\SalesController as C;
use App\Modules\Sales\Http\Controllers\SalesDocumentController;
use App\Modules\Sales\Http\Controllers\DirectSaleController;
use App\Modules\Sales\Http\Controllers\WarehouseSaleController;
use Illuminate\Support\Facades\Route;

// Customer CRUD remains in Parties; no second customer identity master.
Route::middleware(['auth', 'active.user', 'permission:sales.documents.view'])->prefix('sales')->name('sales.')->group(function () {
    Route::get('/', fn () => to_route('sales.index'))->name('overview');
    Route::get('/documents', [C::class, 'index'])->name('index');
    Route::get('/warehouse-sales', [WarehouseSaleController::class, 'index'])->name('warehouse-sales.index');
    Route::middleware('permission:sales.documents.manage')->prefix('warehouse-sales/{document}')->where(['document' => '[0-9]+'])->name('warehouse-sales.')->group(function () {
        Route::get('/edit', [WarehouseSaleController::class, 'edit'])->name('edit');
        Route::put('/', [WarehouseSaleController::class, 'update'])->name('update');
        Route::delete('/', [WarehouseSaleController::class, 'destroy'])->name('destroy');
    });
    Route::get('/documents/create', [C::class, 'create'])->middleware('permission:sales.documents.manage')->name('create');
    Route::get('/direct-sale', [DirectSaleController::class, 'create'])->middleware('permission:sales.documents.manage')->name('direct-sale.create');
    Route::post('/direct-sale', [DirectSaleController::class, 'store'])->middleware('permission:sales.documents.manage')->name('direct-sale.store');
    Route::get('/grey-fabric-sale', [DirectSaleController::class, 'create'])->middleware('permission:sales.documents.manage')->defaults('greyFabric', true)->name('grey-fabric-sale.create');
    Route::post('/grey-fabric-sale', [DirectSaleController::class, 'store'])->middleware('permission:sales.documents.manage')->defaults('greyFabric', true)->name('grey-fabric-sale.store');
    Route::post('/grey-fabric-sale/items', [DirectSaleController::class, 'quickItem'])->middleware(['permission:sales.documents.manage', 'permission:catalog.masters.manage'])->defaults('greyFabric', true)->name('grey-fabric-sale.items.store');
    Route::middleware(['permission:sales.documents.manage', 'permission:sales.documents.confirm', 'permission:accounting.finance.reverse'])
        ->prefix('direct-sale/{document}')->where(['document' => '[0-9]+'])->name('direct-sale.')->group(function () {
            Route::get('/edit', [DirectSaleController::class, 'edit'])->name('edit');
            Route::put('/', [DirectSaleController::class, 'update'])->name('update');
            Route::delete('/', [DirectSaleController::class, 'destroy'])->name('destroy');
        });
    Route::post('/direct-sale/items', [DirectSaleController::class, 'quickItem'])->middleware('permission:catalog.masters.manage')->name('direct-sale.items.store');
    Route::post('/documents', [C::class, 'store'])->middleware('permission:sales.documents.manage')->name('store');
    Route::get('/items', [C::class, 'items'])->name('items');
    Route::get('/availability', [C::class, 'availability'])->name('availability');
    Route::get('/customer-history/{customer}', [C::class, 'history'])->whereNumber('customer')->name('history');
    Route::get('/documents/{document}', [C::class, 'show'])->whereNumber('document')->name('show');
    Route::delete('/documents/{document}', [C::class, 'destroy'])->middleware('permission:sales.documents.manage')->whereNumber('document')->name('destroy');
    Route::post('/documents/{document}/{action}', [C::class, 'action'])->whereNumber('document')->whereIn('action', ['post', 'cancel', 'close', 'reserve', 'release'])->name('action');
    Route::get('/documents/{document}/{format}', SalesDocumentController::class)->whereNumber('document')->whereIn('format', ['pdf', 'print'])->name('document');
});
