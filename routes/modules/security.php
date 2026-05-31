<?php

use App\Http\Controllers\Admin\Security\AuditLogController;
use App\Http\Controllers\Admin\Security\RoleController;
use App\Http\Controllers\Admin\Security\UserController;
use Illuminate\Support\Facades\Route;

// Security routes manage users, roles, permissions, audit logs, and protected administration access.
Route::prefix('security')->name('security.')->middleware('role:master,administrator,admin')->group(function () {
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('users', [UserController::class, 'store'])->name('users.store');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('users/{user}/status', [UserController::class, 'toggleStatus'])->name('users.status');
    Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
    Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit.view')->name('audit-logs.index');
});
