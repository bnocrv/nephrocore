<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Audit\AuditLog;
use App\Models\Base\Employee;
use App\Models\Security\Permission;
use App\Models\Security\Role;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Administration\Models\Unit;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Shared\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, Notifiable, SoftDeletes;
    use HasRoles {
        hasAnyRole as protected spatieHasAnyRole;
        hasPermissionTo as protected spatieHasPermissionTo;
        hasRole as protected spatieHasRole;
    }

    protected $fillable = [
        'uuid',
        'first_name',
        'last_name',
        'email',
        'password',
        'role',
        'active',
        'is_active',
        'must_change_password',
        'last_login_at',
        'last_login_ip',
        'password_changed_at',
        'two_factor_enabled',
        'timezone',
        'locale',
        'avatar',
        'phone',
        'document',
        'cpf',
        'birth_date',
        'created_by',
        'updated_by',
    ];

    protected $appends = ['full_name', 'avatar_url'];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function directPermissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permission')
            ->withPivot('allowed')
            ->withTimestamps();
    }

    public function legacyRoles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user')->withTimestamps();
    }

    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class)
            ->withPivot(['role_context', 'is_default', 'active', 'assigned_by', 'assigned_at'])
            ->withTimestamps();
    }

    public function activeUnits(): BelongsToMany
    {
        $activeColumn = Schema::hasColumn('units', 'active') ? 'units.active' : 'units.is_active';

        return $this->units()->wherePivot('active', true)->where($activeColumn, true);
    }

    public function defaultUnit(): ?Unit
    {
        return $this->activeUnits()->wherePivot('is_default', true)->first() ?: $this->activeUnits()->first();
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function healthcareProfessional(): HasOne
    {
        return $this->hasOne(HealthcareProfessional::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(self::class, 'updated_by');
    }

    public function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->first_name.' '.$this->last_name) ?: $this->email);
    }

    public function avatarUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! $this->avatar) {
                return null;
            }

            return str_starts_with($this->avatar, 'http')
                ? $this->avatar
                : Storage::disk('public')->url($this->avatar);
        });
    }

    public function activeForAuth(): Attribute
    {
        return Attribute::get(fn (): bool => (bool) ($this->active ?? $this->is_active));
    }

    public function isMaster(): bool
    {
        return $this->role === UserRole::Master->value || $this->hasRole(UserRole::Master->value);
    }

    public function hasRole($roles, ?string $guard = null): bool
    {
        if (is_string($roles) && $this->role === $roles) {
            return true;
        }

        return $this->spatieHasRole($roles, $guard);
    }

    public function hasAnyRole(...$roles): bool
    {
        $flatRoles = collect($roles)->flatten()->all();

        return in_array($this->role, $flatRoles, true) || $this->spatieHasAnyRole(...$flatRoles);
    }

    public function hasPermission(string $slug): bool
    {
        if ($this->isMaster()) {
            return true;
        }

        $direct = $this->directPermissions()->where('slug', $slug)->first();

        if ($direct) {
            return (bool) $direct->pivot->allowed;
        }

        try {
            return $this->spatieHasPermissionTo($slug);
        } catch (\Throwable) {
            return false;
        }
    }

    public function canAccessModule(string $module): bool
    {
        if ($module === 'clinical') {
            return $this->hasPermission('clinical.view')
                || $this->hasPermission('clinical.manage')
                || $this->hasPermission('patients.view')
                || $this->hasPermission('patient_documents.view')
                || $this->hasPermission('patient_documents.upload')
                || $this->hasPermission('patient_documents.download')
                || $this->hasPermission('patient_timeline.view')
                || $this->hasPermission('patient_timeline.create')
                || $this->hasPermission('patient_timeline.advanced_view')
                || $this->hasPermission('patient_contacts.view')
                || $this->hasPermission('patient_contacts.create')
                || $this->hasPermission('clinical_conditions.view')
                || $this->hasPermission('patient_allergies.view')
                || $this->hasPermission('patient_risk_factors.view')
                || $this->hasPermission('clinical_alerts.view')
                || $this->hasPermission('patient_portal.view')
                || $this->hasPermission('soap_notes.view')
                || $this->hasPermission('soap_notes.create')
                || $this->hasPermission('multidisciplinary_notes.view')
                || $this->hasPermission('multidisciplinary_notes.create')
                || $this->hasPermission('medical_prescriptions.view')
                || $this->hasPermission('medical_prescriptions.create')
                || $this->hasPermission('exam_requests.view')
                || $this->hasPermission('exam_requests.create')
                || $this->hasPermission('exam_results.view')
                || $this->hasPermission('diagnoses.view')
                || $this->hasPermission('diagnoses.create');
        }

        if ($module === 'billing') {
            return $this->hasPermission('billing.view')
                || $this->hasPermission('billing.manage')
                || $this->hasPermission('insurance_providers.view')
                || $this->hasPermission('insurance_plans.view')
                || $this->hasPermission('patient_insurances.view')
                || $this->hasPermission('patient_insurances.create')
                || $this->hasPermission('coverage.validate');
        }

        if ($module === 'dialysis') {
            return $this->hasPermission('dialysis.view')
                || $this->hasPermission('dialysis.manage')
                || $this->hasPermission('dialysis_facility.view')
                || $this->hasPermission('dialysis_sectors.view')
                || $this->hasPermission('dialysis_rooms.view')
                || $this->hasPermission('dialysis_stations.view')
                || $this->hasPermission('dialysis_machines.view')
                || $this->hasPermission('dialysis_machine_events.view')
                || $this->hasPermission('dialysis_machine_maintenance.view')
                || $this->hasPermission('hemodialysis_sessions.view')
                || $this->hasPermission('hemodialysis_board.view')
                || $this->hasPermission('dialysis_room_dashboard.view')
                || $this->hasPermission('dialysis_indicators.view')
                || $this->hasPermission('dialysis_prescriptions.view')
                || $this->hasPermission('session_prescriptions.apply')
                || $this->hasPermission('hemodialysis_monitoring.view')
                || $this->hasPermission('hemodialysis_alerts.view');
        }

        if ($module === 'operations') {
            return $this->hasPermission('operations_realtime_panel.view')
                || $this->hasPermission('operations_realtime_panel.live_data')
                || $this->hasPermission('operations_realtime_panel.alerts')
                || $this->hasPermission('operations_realtime_panel.unit_snapshot')
                || $this->hasPermission('operations_realtime_panel.flow');
        }

        if ($module === 'scheduling') {
            return $this->hasPermission('scheduling_rules.view')
                || $this->hasPermission('scheduling_conflicts.view')
                || $this->hasPermission('scheduling_suggestions.view')
                || $this->hasPermission('scheduling_engine.evaluate');
        }

        return $this->hasPermission("{$module}.view") || $this->hasPermission("{$module}.manage");
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->where('active', true)->orWhere('is_active', true);
        });
    }

    public function scopeRole(Builder $query, string|UserRole $role): Builder
    {
        return $query->where('role', $role instanceof UserRole ? $role->value : $role);
    }

    public function markLogin(string|null $ip): void
    {
        $this->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $ip,
        ])->save();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'active' => 'boolean',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'two_factor_enabled' => 'boolean',
            'birth_date' => 'date',
            'password' => 'hashed',
        ];
    }
}
