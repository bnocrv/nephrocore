<?php

use App\Modules\Purchases\Http\Controllers\PurchaseDashboardController;
use App\Modules\Purchases\Http\Controllers\PurchaseOrderController;
use App\Modules\Purchases\Http\Controllers\PurchaseOrderItemController;
use App\Modules\Purchases\Http\Controllers\PurchaseReceiptController;
use App\Modules\Purchases\Http\Controllers\PurchaseSuggestionController;
use App\Modules\Purchases\Http\Controllers\SupplierQualificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('purchases')->name('purchases.')->middleware('module.access:inventory')->group(function (): void {
    Route::get('/', [PurchaseOrderController::class, 'index'])->middleware('permission:purchases.view')->name('index');
    Route::get('dashboard', PurchaseDashboardController::class)->middleware('permission:purchases.dashboard')->name('dashboard');
    Route::get('suggestions', PurchaseSuggestionController::class)->middleware('permission:purchase_suggestions.view')->name('suggestions.index');

    Route::get('orders', [PurchaseOrderController::class, 'index'])->middleware('permission:purchase_orders.view')->name('orders.index');
    Route::get('orders/create', [PurchaseOrderController::class, 'create'])->middleware('permission:purchase_orders.create')->name('orders.create');
    Route::post('orders', [PurchaseOrderController::class, 'store'])->middleware('permission:purchase_orders.create')->name('orders.store');
    Route::get('orders/{order}', [PurchaseOrderController::class, 'show'])->middleware('permission:purchase_orders.view')->name('orders.show');
    Route::get('orders/{order}/edit', [PurchaseOrderController::class, 'edit'])->middleware('permission:purchase_orders.update')->name('orders.edit');
    Route::put('orders/{order}', [PurchaseOrderController::class, 'update'])->middleware('permission:purchase_orders.update')->name('orders.update');
    Route::patch('orders/{order}/submit-approval', [PurchaseOrderController::class, 'submitApproval'])->middleware('permission:purchase_orders.submit_approval')->name('orders.submit-approval');
    Route::patch('orders/{order}/approve', [PurchaseOrderController::class, 'approve'])->middleware('permission:purchase_orders.approve')->name('orders.approve');
    Route::patch('orders/{order}/cancel', [PurchaseOrderController::class, 'cancel'])->middleware('permission:purchase_orders.cancel')->name('orders.cancel');
    Route::patch('orders/{order}/close', [PurchaseOrderController::class, 'close'])->middleware('permission:purchase_orders.close')->name('orders.close');

    Route::post('orders/{order}/items', [PurchaseOrderItemController::class, 'store'])->middleware('permission:purchase_orders.update')->name('orders.items.store');
    Route::put('orders/{order}/items/{item}', [PurchaseOrderItemController::class, 'update'])->middleware('permission:purchase_orders.update')->name('orders.items.update');

    Route::get('orders/{order}/receipts/create', [PurchaseReceiptController::class, 'create'])->middleware('permission:purchase_receipts.create')->name('orders.receipts.create');
    Route::post('orders/{order}/receipts', [PurchaseReceiptController::class, 'store'])->middleware('permission:purchase_receipts.create')->name('orders.receipts.store');
    Route::get('receipts/{receipt}', [PurchaseReceiptController::class, 'show'])->middleware('permission:purchase_receipts.view')->name('receipts.show');

    Route::get('suppliers/{supplier}/qualification', [SupplierQualificationController::class, 'show'])->middleware('permission:supplier_qualifications.view')->name('suppliers.qualification.show');
    Route::post('suppliers/{supplier}/qualification', [SupplierQualificationController::class, 'store'])->middleware('permission:supplier_qualifications.manage')->name('suppliers.qualification.store');
});
