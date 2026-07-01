<?php

namespace App\Modules\Administration\Models;

use App\Models\User;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisSector;
use App\Modules\Dialysis\Models\DialysisStation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class Unit extends Model
{
    use SoftDeletes;

    protected $fillable = ['uuid', 'organization_id', 'clinic_id', 'name', 'code', 'document', 'cnes', 'type', 'timezone', 'email', 'phone', 'address_zipcode', 'address_street', 'address_number', 'address_complement', 'address_district', 'address_city', 'address_state', 'address_country', 'active', 'is_main', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'is_main' => 'boolean', 'metadata' => 'array', 'deleted_at' => 'datetime'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot(['role_context', 'is_default', 'active', 'assigned_by', 'assigned_at'])->withTimestamps();
    }

    public function dialysisSectors(): HasMany
    {
        return $this->hasMany(DialysisSector::class);
    }

    public function dialysisRooms(): HasMany
    {
        return $this->hasMany(DialysisRoom::class);
    }

    public function dialysisStations(): HasMany
    {
        return $this->hasMany(DialysisStation::class);
    }

    public function professionalAssignments(): HasMany
    {
        return $this->hasMany(ProfessionalUnitAssignment::class);
    }

    public function professionalTeamMembers(): HasMany
    {
        return $this->hasMany(ProfessionalTeamMember::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(Schema::hasColumn($this->getTable(), 'active') ? 'active' : 'is_active', true);
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->where(Schema::hasColumn($this->getTable(), 'active') ? 'active' : 'is_active', false);
    }

    public function scopeByOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }

    public function scopeByClinic(Builder $query, int $clinicId): Builder
    {
        return $query->where('clinic_id', $clinicId);
    }

    public function scopeMain(Builder $query): Builder
    {
        return $query->where('is_main', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, fn (Builder $query) => $query->where(fn ($query) => $query
            ->where('name', 'like', "%{$term}%")
            ->orWhere('code', 'like', "%{$term}%")
            ->orWhere('document', 'like', "%{$term}%")
            ->orWhere('address_city', 'like', "%{$term}%")));
    }
}
