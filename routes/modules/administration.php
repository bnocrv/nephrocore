<?php

use App\Modules\Administration\Http\Controllers\ClinicController;
use App\Modules\Administration\Http\Controllers\HealthcareProfessionalController;
use App\Modules\Administration\Http\Controllers\OrganizationController;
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
use App\Modules\Administration\Http\Controllers\SystemSettingController;
use App\Modules\Administration\Http\Controllers\UnitController;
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

Route::get('organizations', [OrganizationController::class, 'index'])
    ->middleware('permission:organizations.view')
    ->name('organizations.index');
Route::get('organizations/create', [OrganizationController::class, 'create'])
    ->middleware('permission:organizations.create')
    ->name('organizations.create');
Route::post('organizations', [OrganizationController::class, 'store'])
    ->middleware('permission:organizations.create')
    ->name('organizations.store');
Route::get('organizations/{organization}/edit', [OrganizationController::class, 'edit'])
    ->middleware('permission:organizations.update')
    ->name('organizations.edit');
Route::put('organizations/{organization}', [OrganizationController::class, 'update'])
    ->middleware('permission:organizations.update')
    ->name('organizations.update');

Route::get('clinics', [ClinicController::class, 'index'])
    ->middleware('permission:clinics.view')
    ->name('clinics.index');
Route::get('clinics/create', [ClinicController::class, 'create'])
    ->middleware('permission:clinics.create')
    ->name('clinics.create');
Route::post('clinics', [ClinicController::class, 'store'])
    ->middleware('permission:clinics.create')
    ->name('clinics.store');
Route::get('clinics/{clinic}/edit', [ClinicController::class, 'edit'])
    ->middleware('permission:clinics.update')
    ->name('clinics.edit');
Route::put('clinics/{clinic}', [ClinicController::class, 'update'])
    ->middleware('permission:clinics.update')
    ->name('clinics.update');

Route::get('units', [UnitController::class, 'index'])
    ->middleware('permission:units.view')
    ->name('units.index');
Route::get('units/create', [UnitController::class, 'create'])
    ->middleware('permission:units.create')
    ->name('units.create');
Route::post('units', [UnitController::class, 'store'])
    ->middleware('permission:units.create')
    ->name('units.store');
Route::get('units/{unit}/edit', [UnitController::class, 'edit'])
    ->middleware('permission:units.update')
    ->name('units.edit');
Route::put('units/{unit}', [UnitController::class, 'update'])
    ->middleware('permission:units.update')
    ->name('units.update');

Route::post('units/{unit}/users', [UnitController::class, 'assignUser'])
    ->middleware(['permission:units.assign_users', 'sensitive.confirmed'])
    ->name('units.users.store');

Route::delete('units/{unit}/users/{user}', [UnitController::class, 'detachUser'])
    ->middleware(['permission:units.assign_users', 'sensitive.confirmed'])
    ->name('units.users.destroy');

Route::get('settings', [SystemSettingController::class, 'index'])
    ->middleware('permission:settings.manage')
    ->name('settings.index');

Route::put('settings', [SystemSettingController::class, 'update'])
    ->middleware(['permission:settings.manage', 'sensitive.confirmed'])
    ->name('settings.update');

Route::get('professionals/search', ProfessionalSearchController::class)
    ->middleware('permission:healthcare_professionals.view')
    ->name('professionals.search');

Route::get('professionals', [HealthcareProfessionalController::class, 'index'])
    ->middleware('permission:healthcare_professionals.view')
    ->name('professionals.index');
Route::get('professionals/create', [HealthcareProfessionalController::class, 'create'])
    ->middleware('permission:healthcare_professionals.create')
    ->name('professionals.create');
Route::post('professionals', [HealthcareProfessionalController::class, 'store'])
    ->middleware('permission:healthcare_professionals.create')
    ->name('professionals.store');
Route::get('professionals/{professional}', [HealthcareProfessionalController::class, 'show'])
    ->middleware('permission:healthcare_professionals.view')
    ->name('professionals.show');
Route::get('professionals/{professional}/edit', [HealthcareProfessionalController::class, 'edit'])
    ->middleware('permission:healthcare_professionals.update')
    ->name('professionals.edit');
Route::match(['put', 'patch'], 'professionals/{professional}', [HealthcareProfessionalController::class, 'update'])
    ->middleware('permission:healthcare_professionals.update')
    ->name('professionals.update');

Route::post('professionals/{professional}/specialties', [ProfessionalSpecialtyController::class, 'store'])
    ->middleware('permission:healthcare_professionals.manage_specialties')
    ->name('professionals.specialties.store');
Route::put('professionals/{professional}/specialties/{specialty}', [ProfessionalSpecialtyController::class, 'update'])
    ->middleware('permission:healthcare_professionals.manage_specialties')
    ->name('professionals.specialties.update');
Route::post('professionals/{professional}/assignments', [ProfessionalUnitAssignmentController::class, 'store'])
    ->middleware('permission:healthcare_professionals.manage_assignments')
    ->name('professionals.assignments.store');
Route::put('professionals/{professional}/assignments/{assignment}', [ProfessionalUnitAssignmentController::class, 'update'])
    ->middleware('permission:healthcare_professionals.manage_assignments')
    ->name('professionals.assignments.update');

Route::get('professional-teams', [ProfessionalTeamController::class, 'index'])
    ->middleware('permission:healthcare_professionals.view')
    ->name('professional-teams.index');
Route::post('professional-teams', [ProfessionalTeamController::class, 'store'])
    ->middleware('permission:healthcare_professionals.manage_teams')
    ->name('professional-teams.store');
Route::put('professional-teams/{teamMember}', [ProfessionalTeamController::class, 'update'])
    ->middleware('permission:healthcare_professionals.manage_teams')
    ->name('professional-teams.update');

Route::get('rosters-dashboard', ProfessionalRosterDashboardController::class)
    ->middleware('permission:professional_rosters.view')
    ->name('rosters.dashboard');
Route::get('rosters', [ProfessionalRosterController::class, 'index'])
    ->middleware('permission:professional_rosters.view')
    ->name('rosters.index');
Route::get('rosters/create', [ProfessionalRosterController::class, 'create'])
    ->middleware('permission:professional_rosters.create')
    ->name('rosters.create');
Route::post('rosters', [ProfessionalRosterController::class, 'store'])
    ->middleware('permission:professional_rosters.create')
    ->name('rosters.store');
Route::get('rosters/{roster}', [ProfessionalRosterController::class, 'show'])
    ->middleware('permission:professional_rosters.view')
    ->name('rosters.show');
Route::get('rosters/{roster}/edit', [ProfessionalRosterController::class, 'edit'])
    ->middleware('permission:professional_rosters.update')
    ->name('rosters.edit');
Route::match(['put', 'patch'], 'rosters/{roster}', [ProfessionalRosterController::class, 'update'])
    ->middleware('permission:professional_rosters.update')
    ->name('rosters.update');
Route::patch('rosters/{roster}/submit-approval', [ProfessionalRosterController::class, 'submit'])
    ->middleware('permission:professional_rosters.update')
    ->name('rosters.submit-approval');
Route::patch('rosters/{roster}/approve', [ProfessionalRosterController::class, 'approve'])
    ->middleware('permission:professional_rosters.approve')
    ->name('rosters.approve');
Route::patch('rosters/{roster}/publish', [ProfessionalRosterController::class, 'publish'])
    ->middleware('permission:professional_rosters.publish')
    ->name('rosters.publish');
Route::patch('rosters/{roster}/archive', [ProfessionalRosterController::class, 'archive'])
    ->middleware('permission:professional_rosters.archive')
    ->name('rosters.archive');
Route::post('rosters/{roster}/shifts', [ProfessionalRosterShiftController::class, 'store'])
    ->middleware('permission:professional_roster_shifts.manage')
    ->name('rosters.shifts.store');
Route::put('rosters/{roster}/shifts/{shift}', [ProfessionalRosterShiftController::class, 'update'])
    ->middleware('permission:professional_roster_shifts.manage')
    ->name('rosters.shifts.update');
Route::patch('rosters/{roster}/shifts/{shift}/cancel', [ProfessionalRosterShiftController::class, 'cancel'])
    ->middleware('permission:professional_roster_shifts.manage')
    ->name('rosters.shifts.cancel');

Route::get('shift-types', [ProfessionalShiftTypeController::class, 'index'])
    ->middleware('permission:professional_shift_types.view')
    ->name('shift-types.index');
Route::post('shift-types', [ProfessionalShiftTypeController::class, 'store'])
    ->middleware('permission:professional_shift_types.manage')
    ->name('shift-types.store');
Route::put('shift-types/{shiftType}', [ProfessionalShiftTypeController::class, 'update'])
    ->middleware('permission:professional_shift_types.manage')
    ->name('shift-types.update');

Route::get('shift-swaps', [ProfessionalShiftSwapController::class, 'index'])
    ->middleware('permission:professional_shift_swaps.view')
    ->name('shift-swaps.index');
Route::post('shift-swaps', [ProfessionalShiftSwapController::class, 'store'])
    ->middleware('permission:professional_shift_swaps.request')
    ->name('shift-swaps.store');
Route::patch('shift-swaps/{swap}/approve', [ProfessionalShiftSwapController::class, 'approve'])
    ->middleware('permission:professional_shift_swaps.approve')
    ->name('shift-swaps.approve');
Route::patch('shift-swaps/{swap}/reject', [ProfessionalShiftSwapController::class, 'reject'])
    ->middleware('permission:professional_shift_swaps.reject')
    ->name('shift-swaps.reject');
Route::patch('shift-swaps/{swap}/cancel', [ProfessionalShiftSwapController::class, 'cancel'])
    ->middleware('permission:professional_shift_swaps.request')
    ->name('shift-swaps.cancel');

Route::post('roster-shifts/{shift}/attendance/check-in', [ProfessionalShiftAttendanceController::class, 'checkIn'])
    ->middleware('permission:professional_shift_attendance.manage')
    ->name('roster-shifts.attendance.check-in');
Route::post('roster-shifts/{shift}/attendance/check-out', [ProfessionalShiftAttendanceController::class, 'checkOut'])
    ->middleware('permission:professional_shift_attendance.manage')
    ->name('roster-shifts.attendance.check-out');
Route::post('roster-shifts/{shift}/attendance/absence', [ProfessionalShiftAttendanceController::class, 'absence'])
    ->middleware('permission:professional_shift_attendance.manage')
    ->name('roster-shifts.attendance.absence');
Route::get('professionals/{professional}/workload', ProfessionalWorkloadController::class)
    ->middleware('permission:professional_workload.view')
    ->name('professionals.workload');
