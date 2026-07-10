<?php

namespace App\Modules\Administration\Models;

use App\Models\User;
use App\Modules\Administration\Enums\HealthcareProfessionalStatus;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class HealthcareProfessional extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['uuid', 'user_id', 'full_name', 'social_name', 'document', 'birth_date', 'email', 'phone', 'mobile_phone', 'professional_type', 'professional_status', 'primary_council', 'council_number', 'council_state', 'cbo_code', 'main_specialty', 'hire_date', 'termination_date', 'active', 'notes', 'metadata', 'created_by', 'updated_by'];

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['birth_date' => 'date', 'hire_date' => 'date', 'termination_date' => 'date', 'active' => 'boolean', 'metadata' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function specialties(): HasMany
    {
        return $this->hasMany(ProfessionalSpecialty::class, 'professional_id');
    }

    public function unitAssignments(): HasMany
    {
        return $this->hasMany(ProfessionalUnitAssignment::class, 'professional_id');
    }

    public function teamMemberships(): HasMany
    {
        return $this->hasMany(ProfessionalTeamMember::class, 'professional_id');
    }

    public function rosterShifts(): HasMany
    {
        return $this->hasMany(ProfessionalRosterShift::class, 'professional_id');
    }

    public function swapRequests(): HasMany
    {
        return $this->hasMany(ProfessionalShiftSwapRequest::class, 'requester_professional_id');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(ProfessionalShiftAttendanceRecord::class, 'professional_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true)->where('professional_status', HealthcareProfessionalStatus::Active->value);
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        return $q->when($term, fn ($q) => $q->where(fn ($q) => $q->where('full_name', 'like', "%{$term}%")->orWhere('social_name', 'like', "%{$term}%")->orWhere('document', 'like', "%{$term}%")->orWhere('council_number', 'like', "%{$term}%")));
    }

    public function activeAssignmentFor(int $unitId): ?ProfessionalUnitAssignment
    {
        return $this->unitAssignments()->active()->where('unit_id', $unitId)->first();
    }
}
