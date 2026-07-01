<?php

use App\Modules\Sus\Http\Controllers\SusApacController;
use App\Modules\Sus\Http\Controllers\SusBillingController;
use App\Modules\Sus\Http\Controllers\SusBpaController;
use App\Modules\Sus\Http\Controllers\SusCompetencyController;
use App\Modules\Sus\Http\Controllers\SusDashboardController;
use App\Modules\Sus\Http\Controllers\SusGlossController;
use Illuminate\Support\Facades\Route;

Route::prefix('sus')->name('sus.')->group(function (): void {
    Route::get('/', SusDashboardController::class)->name('index');
    Route::get('dashboard', SusDashboardController::class)->name('dashboard');
    Route::get('competencies', [SusCompetencyController::class, 'index'])->name('competencies.index');
    Route::get('competencies/create', [SusCompetencyController::class, 'create'])->name('competencies.create');
    Route::post('competencies', [SusCompetencyController::class, 'store'])->name('competencies.store');
    Route::get('competencies/{competency}', [SusCompetencyController::class, 'show'])->name('competencies.show');
    Route::patch('competencies/{competency}/close', [SusCompetencyController::class, 'close'])->name('competencies.close');
    Route::get('apacs', [SusApacController::class, 'index'])->name('apacs.index');
    Route::get('apacs/create', [SusApacController::class, 'create'])->name('apacs.create');
    Route::post('apacs', [SusApacController::class, 'store'])->name('apacs.store');
    Route::get('apacs/{apac}', [SusApacController::class, 'show'])->name('apacs.show');
    Route::get('apacs/{apac}/edit', [SusApacController::class, 'edit'])->name('apacs.edit');
    Route::put('apacs/{apac}', [SusApacController::class, 'update'])->name('apacs.update');
    Route::post('apacs/{apac}/items', [SusApacController::class, 'storeItem'])->name('apacs.items.store');
    Route::get('bpas', [SusBpaController::class, 'index'])->name('bpas.index');
    Route::get('bpas/{bpa}', [SusBpaController::class, 'show'])->name('bpas.show');
    Route::get('billings', [SusBillingController::class, 'index'])->name('billings.index');
    Route::post('billings/generate', [SusBillingController::class, 'generate'])->name('billings.generate');
    Route::get('billings/{billing}', [SusBillingController::class, 'show'])->name('billings.show');
    Route::patch('billings/{billing}/validate', [SusBillingController::class, 'validateBilling'])->name('billings.validate');
    Route::patch('billings/{billing}/export', [SusBillingController::class, 'export'])->name('billings.export');
    Route::get('glosses', [SusGlossController::class, 'index'])->name('glosses.index');
    Route::get('glosses/{gloss}', [SusGlossController::class, 'show'])->name('glosses.show');
    Route::patch('glosses/{gloss}/resolve',[SusGlossController::class, 'resolve'])->name('glosses.resolve');
});
