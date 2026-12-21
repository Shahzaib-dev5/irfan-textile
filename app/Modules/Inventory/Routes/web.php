<?php

use App\Modules\Inventory\Http\Controllers\InventoryController;
use App\Modules\Inventory\Http\Controllers\PhysicalSuitController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active.user', 'permission:inventory.view'])->prefix('physical-stock')->name('physical-stock.')->group(function () {
    $controller = PhysicalSuitController::class;
    Route::get('/', [$controller, 'index'])->name('index');
    Route::get('/availability.pdf', [$controller, 'availabilityPdf'])->name('availability.pdf');
    Route::get('/availability/print', [$controller, 'availabilityPdf'])->name('availability.print');
    Route::get('/processed-fabric', [$controller, 'index'])->name('fabric');
    Route::get('/create', [$controller, 'create'])->middleware('permission:inventory.manage')->name('create');
    Route::post('/items', [$controller, 'storeItem'])->middleware(['permission:inventory.manage', 'permission:catalog.masters.manage'])->name('items.store');
    Route::post('/', [$controller, 'store'])->middleware('permission:inventory.manage')->name('store');
});

Route::middleware(['auth', 'active.user'])->prefix('inventory')->name('inventory.')->group(function () {
    Route::middleware('permission:inventory.view')->group(function () {
        Route::get('/', [InventoryController::class, 'index'])->name('index');
        Route::get('/availability.pdf', [InventoryController::class, 'availabilityPdf'])->name('availability.pdf');
        Route::get('/availability/print', [InventoryController::class, 'availabilityPdf'])->name('availability.print');
        Route::get('/direct-fabric-purchase', [InventoryController::class, 'directFabricPurchase'])->name('direct-fabric-purchase.create');
        Route::get('/movements', [InventoryController::class, 'movements'])->name('movements');
        Route::get('/reconciliation', [InventoryController::class, 'reconcile'])->name('reconciliation');
        Route::get('/documents', [InventoryController::class, 'documents'])->name('documents.index');
        Route::get('/documents/create', [InventoryController::class, 'form'])->name('documents.create')->middleware('permission:inventory.manage');
        Route::get('/documents/{document}', [InventoryController::class, 'show'])->name('documents.show');
        Route::get('/documents/{document}/print', [InventoryController::class, 'transferReport'])->name('documents.print');
        Route::get('/documents/{document}/pdf', [InventoryController::class, 'transferReport'])->name('documents.pdf');
        Route::get('/documents/{document}/edit', [InventoryController::class, 'form'])->name('documents.edit')->middleware('permission:inventory.manage');
    });
    Route::post('/direct-fabric-purchase', [InventoryController::class, 'storeDirectFabricPurchase'])->name('direct-fabric-purchase.store');
    Route::post('/documents', [InventoryController::class, 'save'])->name('documents.store')->middleware('permission:inventory.manage');
    Route::put('/documents/{document}', [InventoryController::class, 'save'])->name('documents.update')->middleware('permission:inventory.manage');
    Route::post('/documents/{document}/{action}', [InventoryController::class, 'action'])->whereIn('action', ['post', 'cancel', 'reserve', 'release', 'reverse'])->name('documents.action');
    Route::post('/reconciliation', [InventoryController::class, 'repair'])->middleware('permission:inventory.reconcile')->name('repair');
    Route::post('/lots/{lot}/quality', [InventoryController::class, 'quality'])->middleware('permission:inventory.manage')->name('quality');
});
