<?php

use App\Modules\Sus\Http\Controllers\SusApacController;
use App\Modules\Sus\Http\Controllers\SusBillingController;
use App\Modules\Sus\Http\Controllers\SusBpaController;
use App\Modules\Sus\Http\Controllers\SusCompetencyController;
use App\Modules\Sus\Http\Controllers\SusDashboardController;
use App\Modules\Sus\Http\Controllers\SusGlossController;
use Illuminate\Support\Facades\Route;

Route::prefix('sus')->name('sus.')->middleware('module.access:sus')->group(function (): void {
    Route::get('/', SusDashboardController::class)->middleware('permission:sus.view')->name('index');
    Route::get('dashboard', SusDashboardController::class)->middleware('permission:sus.dashboard')->name('dashboard');
    Route::get('competencies', [SusCompetencyController::class, 'index'])->middleware('permission:sus_competencies.view')->name('competencies.index');
    Route::get('competencies/create', [SusCompetencyController::class, 'create'])->middleware('permission:sus_competencies.manage')->name('competencies.create');
    Route::post('competencies', [SusCompetencyController::class, 'store'])->middleware('permission:sus_competencies.manage')->name('competencies.store');
    Route::get('competencies/{competency}', [SusCompetencyController::class, 'show'])->middleware('permission:sus_competencies.view')->name('competencies.show');
    Route::patch('competencies/{competency}/close', [SusCompetencyController::class, 'close'])->middleware('permission:sus_competencies.close')->name('competencies.close');
    Route::get('apacs', [SusApacController::class, 'index'])->middleware('permission:sus_apacs.view')->name('apacs.index');
    Route::get('apacs/create', [SusApacController::class, 'create'])->middleware('permission:sus_apacs.create')->name('apacs.create');
    Route::post('apacs', [SusApacController::class, 'store'])->middleware('permission:sus_apacs.create')->name('apacs.store');
    Route::get('apacs/{apac}', [SusApacController::class, 'show'])->middleware('permission:sus_apacs.view')->name('apacs.show');
    Route::get('apacs/{apac}/edit', [SusApacController::class, 'edit'])->middleware('permission:sus_apacs.update')->name('apacs.edit');
    Route::put('apacs/{apac}', [SusApacController::class, 'update'])->middleware('permission:sus_apacs.update')->name('apacs.update');
    Route::post('apacs/{apac}/items', [SusApacController::class, 'storeItem'])->middleware('permission:sus_apacs.update')->name('apacs.items.store');
    Route::get('bpas', [SusBpaController::class, 'index'])->middleware('permission:sus_bpas.view')->name('bpas.index');
    Route::get('bpas/{bpa}', [SusBpaController::class, 'show'])->middleware('permission:sus_bpas.view')->name('bpas.show');
    Route::get('billings', [SusBillingController::class, 'index'])->middleware('permission:sus_billings.view')->name('billings.index');
    Route::post('billings/generate', [SusBillingController::class, 'generate'])->middleware('permission:sus_billings.generate')->name('billings.generate');
    Route::get('billings/{billing}', [SusBillingController::class, 'show'])->middleware('permission:sus_billings.view')->name('billings.show');
    Route::patch('billings/{billing}/validate', [SusBillingController::class, 'validateBilling'])->middleware('permission:sus_billings.validate')->name('billings.validate');
    Route::patch('billings/{billing}/export', [SusBillingController::class, 'export'])->middleware('permission:sus_billings.export')->name('billings.export');
    Route::get('glosses', [SusGlossController::class, 'index'])->middleware('permission:sus_glosses.view')->name('glosses.index');
    Route::get('glosses/{gloss}', [SusGlossController::class, 'show'])->middleware('permission:sus_glosses.view')->name('glosses.show');
    Route::patch('glosses/{gloss}/resolve', [SusGlossController::class, 'resolve'])->middleware('permission:sus_glosses.resolve')->name('glosses.resolve');
});
