<?php

use App\Modules\Administration\Http\Controllers\HealthcareProfessionalController;
use App\Modules\Administration\Http\Controllers\PermissionMatrixController;
use App\Modules\Administration\Http\Controllers\ProfessionalRosterController;
use App\Modules\Administration\Http\Controllers\ProfessionalRosterDashboardController;
use App\Modules\Administration\Http\Controllers\ProfessionalRosterShiftController;
use App\Modules\Administration\Http\Controllers\ProfessionalSearchController;
use App\Modules\Administration\Http\Controllers\ProfessionalShiftAttendanceController;
use App\Modules\Administration\Http\Controllers\ProfessionalShiftSwapController;
use App\Modules\Administration\Http\Controllers\ProfessionalShiftTypeController;
use App\Modules\Administration\Http\Controllers\ProfessionalSpecialtyController;
use App\Modules\Administration\Http\Controllers\ProfessionalTeamController;
use App\Modules\Administration\Http\Controllers\ProfessionalUnitAssignmentController;
use App\Modules\Administration\Http\Controllers\ProfessionalWorkloadController;
use App\Modules\Administration\Http\Controllers\SecurityOverviewController;
use App\Modules\Administration\Http\Controllers\SessionAdministrationController;
use App\Modules\Administration\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

// Administration routes will group enterprise settings, users, units, access governance, and operational registries.
Route::get('users', [UserManagementController::class, 'index'])
    ->middleware('permission:users.view')
    ->name('users.index');

Route::get('users/{user}', [UserManagementController::class, 'show'])
    ->middleware('permission:users.view')
    ->name('users.show')
    ->whereNumber('user');

Route::get('users/create', [UserManagementController::class, 'create'])
    ->middleware('permission:users.create')
    ->name('users.create');

Route::post('users', [UserManagementController::class, 'store'])
    ->middleware('permission:users.create')
    ->name('users.store');

Route::get('users/{user}/edit', [UserManagementController::class, 'edit'])
    ->middleware('permission:users.update')
    ->name('users.edit');

Route::put('users/{user}', [UserManagementController::class, 'update'])
    ->middleware(['permission:users.update', 'sensitive.confirmed'])
    ->name('users.update');

Route::patch('users/{user}/status', [UserManagementController::class, 'toggleStatus'])
    ->middleware(['permission:users.update', 'sensitive.confirmed'])
    ->name('users.status');

Route::patch('users/{user}/activate', [UserManagementController::class, 'activate'])
    ->middleware(['permission:users.activate', 'sensitive.confirmed'])
    ->name('users.activate');

Route::patch('users/{user}/deactivate', [UserManagementController::class, 'deactivate'])
    ->middleware(['permission:users.deactivate', 'sensitive.confirmed'])
    ->name('users.deactivate');

Route::post('users/{user}/force-logout', [UserManagementController::class, 'forceLogout'])
    ->middleware(['permission:users.force_logout', 'sensitive.confirmed'])
    ->name('users.force-logout');

Route::post('users/{user}/reset-password', [UserManagementController::class, 'resetPassword'])
    ->middleware(['permission:users.reset_password', 'sensitive.confirmed'])
    ->name('users.reset-password');

Route::get('permissions', PermissionMatrixController::class)
    ->middleware('permission:permissions.manage')
    ->name('permissions.index');

Route::get('sessions', [SessionAdministrationController::class, 'index'])
    ->middleware('permission:sessions.view')
    ->name('sessions.index');

Route::delete('sessions/{session}', [SessionAdministrationController::class, 'destroy'])
    ->middleware(['permission:sessions.manage', 'sensitive.confirmed'])
    ->name('sessions.destroy');

Route::get('security', SecurityOverviewController::class)
    ->middleware('permission:security.view')
    ->name('security.index');

Route::get('professionals/search', ProfessionalSearchController::class)->name('professionals.search');
Route::resource('professionals', HealthcareProfessionalController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);
Route::post('professionals/{professional}/specialties', [ProfessionalSpecialtyController::class, 'store'])->name('professionals.specialties.store');
Route::put('professionals/{professional}/specialties/{specialty}', [ProfessionalSpecialtyController::class, 'update'])->name('professionals.specialties.update');
Route::post('professionals/{professional}/assignments', [ProfessionalUnitAssignmentController::class, 'store'])->name('professionals.assignments.store');
Route::put('professionals/{professional}/assignments/{assignment}', [ProfessionalUnitAssignmentController::class, 'update'])->name('professionals.assignments.update');
Route::get('professional-teams', [ProfessionalTeamController::class, 'index'])->name('professional-teams.index');
Route::post('professional-teams', [ProfessionalTeamController::class, 'store'])->name('professional-teams.store');
Route::put('professional-teams/{teamMember}', [ProfessionalTeamController::class, 'update'])->name('professional-teams.update');
Route::get('rosters-dashboard', ProfessionalRosterDashboardController::class)->name('rosters.dashboard');
Route::resource('rosters', ProfessionalRosterController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);
Route::patch('rosters/{roster}/submit-approval', [ProfessionalRosterController::class, 'submit'])->name('rosters.submit-approval');
Route::patch('rosters/{roster}/approve', [ProfessionalRosterController::class, 'approve'])->name('rosters.approve');
Route::patch('rosters/{roster}/publish', [ProfessionalRosterController::class, 'publish'])->name('rosters.publish');
Route::patch('rosters/{roster}/archive', [ProfessionalRosterController::class, 'archive'])->name('rosters.archive');
Route::post('rosters/{roster}/shifts', [ProfessionalRosterShiftController::class, 'store'])->name('rosters.shifts.store');
Route::put('rosters/{roster}/shifts/{shift}', [ProfessionalRosterShiftController::class, 'update'])->name('rosters.shifts.update');
Route::patch('rosters/{roster}/shifts/{shift}/cancel', [ProfessionalRosterShiftController::class, 'cancel'])->name('rosters.shifts.cancel');
Route::get('shift-types', [ProfessionalShiftTypeController::class, 'index'])->name('shift-types.index');
Route::post('shift-types', [ProfessionalShiftTypeController::class, 'store'])->name('shift-types.store');
Route::put('shift-types/{shiftType}', [ProfessionalShiftTypeController::class, 'update'])->name('shift-types.update');
Route::get('shift-swaps', [ProfessionalShiftSwapController::class, 'index'])->name('shift-swaps.index');
Route::post('shift-swaps', [ProfessionalShiftSwapController::class, 'store'])->name('shift-swaps.store');
Route::patch('shift-swaps/{swap}/approve', [ProfessionalShiftSwapController::class, 'approve'])->name('shift-swaps.approve');
Route::patch('shift-swaps/{swap}/reject', [ProfessionalShiftSwapController::class, 'reject'])->name('shift-swaps.reject');
Route::patch('shift-swaps/{swap}/cancel', [ProfessionalShiftSwapController::class, 'cancel'])->name('shift-swaps.cancel');
Route::post('roster-shifts/{shift}/attendance/check-in', [ProfessionalShiftAttendanceController::class, 'checkIn'])->name('roster-shifts.attendance.check-in');
Route::post('roster-shifts/{shift}/attendance/check-out', [ProfessionalShiftAttendanceController::class, 'checkOut'])->name('roster-shifts.attendance.check-out');
Route::post('roster-shifts/{shift}/attendance/absence', [ProfessionalShiftAttendanceController::class, 'absence'])->name('roster-shifts.attendance.absence');
Route::get('professionals/{professional}/workload', ProfessionalWorkloadController::class)->name('professionals.workload');
