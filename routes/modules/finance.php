<?php

use App\Http\Controllers\Admin\Finance\AccountPayableController;
use App\Http\Controllers\Admin\Finance\AccountReceivableController;
use App\Http\Controllers\Admin\Finance\BillingController;
use App\Http\Controllers\Admin\Finance\BillingGuideController;
use App\Http\Controllers\Admin\Finance\DenialController;
use App\Http\Controllers\Admin\Finance\ProcedureController;
use Illuminate\Support\Facades\Route;

// Finance routes currently keep existing financial screens while Billing evolves as the dedicated reimbursement module.
Route::prefix('finance')->name('finance.')->middleware('permission:billing.view')->group(function () {
    Route::get('accounts-payable', [AccountPayableController::class, 'index'])->name('accounts-payable.index');
    Route::get('accounts-receivable', [AccountReceivableController::class, 'index'])->name('accounts-receivable.index');
    Route::get('procedures', [ProcedureController::class, 'index'])->name('procedures.index');
    Route::get('billing-guides', [BillingGuideController::class, 'index'])->name('billing-guides.index');
    Route::get('billings', [BillingController::class, 'index'])->name('billings.index');
    Route::get('denials', [DenialController::class, 'index'])->name('denials.index');
});
