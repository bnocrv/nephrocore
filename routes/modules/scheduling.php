<?php

use App\Modules\Scheduling\Http\Controllers\SchedulingConflictController;
use App\Modules\Scheduling\Http\Controllers\SchedulingDashboardController;
use App\Modules\Scheduling\Http\Controllers\SchedulingEngineController;
use App\Modules\Scheduling\Http\Controllers\SchedulingRuleController;
use App\Modules\Scheduling\Http\Controllers\SchedulingSuggestionController;
use Illuminate\Support\Facades\Route;

Route::prefix('scheduling')->name('scheduling.')->middleware('module.access:scheduling')->group(function (): void {
    Route::get('/', SchedulingDashboardController::class)->middleware('permission:scheduling_conflicts.view')->name('index');
    Route::get('rules', [SchedulingRuleController::class, 'index'])->middleware('permission:scheduling_rules.view')->name('rules.index');
    Route::get('rules/create', [SchedulingRuleController::class, 'create'])->middleware('permission:scheduling_rules.manage')->name('rules.create');
    Route::post('rules', [SchedulingRuleController::class, 'store'])->middleware('permission:scheduling_rules.manage')->name('rules.store');
    Route::get('rules/{rule}', [SchedulingRuleController::class, 'show'])->middleware('permission:scheduling_rules.view')->name('rules.show');
    Route::get('rules/{rule}/edit', [SchedulingRuleController::class, 'edit'])->middleware('permission:scheduling_rules.manage')->name('rules.edit');
    Route::put('rules/{rule}', [SchedulingRuleController::class, 'update'])->middleware('permission:scheduling_rules.manage')->name('rules.update');

    Route::get('conflicts', [SchedulingConflictController::class, 'index'])->middleware('permission:scheduling_conflicts.view')->name('conflicts.index');
    Route::get('conflicts/{conflict}', [SchedulingConflictController::class, 'show'])->middleware('permission:scheduling_conflicts.view')->name('conflicts.show');
    Route::patch('conflicts/{conflict}/resolve', [SchedulingConflictController::class, 'resolve'])->middleware('permission:scheduling_conflicts.resolve')->name('conflicts.resolve');
    Route::patch('conflicts/{conflict}/ignore', [SchedulingConflictController::class, 'ignore'])->middleware('permission:scheduling_conflicts.resolve')->name('conflicts.ignore');
    Route::patch('conflicts/{conflict}/override', [SchedulingConflictController::class, 'override'])->middleware('permission:scheduling_conflicts.override')->name('conflicts.override');

    Route::get('suggestions', [SchedulingSuggestionController::class, 'index'])->middleware('permission:scheduling_suggestions.view')->name('suggestions.index');
    Route::patch('suggestions/{suggestion}/accept', [SchedulingSuggestionController::class, 'accept'])->middleware('permission:scheduling_suggestions.accept')->name('suggestions.accept');
    Route::patch('suggestions/{suggestion}/reject', [SchedulingSuggestionController::class, 'reject'])->middleware('permission:scheduling_suggestions.reject')->name('suggestions.reject');

    Route::get('evaluate', [SchedulingEngineController::class, 'form'])->middleware('permission:scheduling_engine.evaluate')->name('evaluate.form');
    Route::post('evaluate', [SchedulingEngineController::class, 'evaluate'])->middleware('permission:scheduling_engine.evaluate')->name('evaluate');
});
