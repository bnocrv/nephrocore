<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\Unit;
use App\Modules\Clinical\Enums\PatientContactRelationshipType;
use App\Modules\Clinical\Enums\PatientContactType;
use App\Modules\Clinical\Enums\PreferredContactMethod;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PatientContact extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = [
        'uuid', 'unit_id', 'patient_id', 'full_name', 'preferred_name', 'relationship_type',
        'contact_type', 'document', 'birth_date', 'gender', 'email', 'phone', 'mobile_phone',
        'whatsapp_phone', 'zipcode', 'street', 'number', 'complement', 'district', 'city',
        'state', 'country', 'is_primary', 'is_emergency_contact', 'is_legal_responsible',
        'is_financial_responsible', 'is_caregiver', 'is_authorized_companion',
        'can_receive_clinical_info', 'can_receive_financial_info', 'can_pickup_documents',
        'can_authorize_procedures', 'contact_allowed', 'preferred_contact_method',
        'best_contact_time', 'active', 'notes', 'sensitive_notes', 'metadata',
        'created_by', 'updated_by',
    ];

    protected $appends = ['display_name', 'formatted_document', 'formatted_phone', 'authorization_summary', 'responsibility_summary'];

    protected static function booted(): void
    {
        static::creating(fn (self $contact) => $contact->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'is_primary' => 'boolean',
            'is_emergency_contact' => 'boolean',
            'is_legal_responsible' => 'boolean',
            'is_financial_responsible' => 'boolean',
            'is_caregiver' => 'boolean',
            'is_authorized_companion' => 'boolean',
            'can_receive_clinical_info' => 'boolean',
            'can_receive_financial_info' => 'boolean',
            'can_pickup_documents' => 'boolean',
            'can_authorize_procedures' => 'boolean',
            'contact_allowed' => 'boolean',
            'active' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('active', false);
    }

    public function scopePrimary(Builder $query): Builder
    {
        return $query->active()->where('is_primary', true);
    }

    public function scopeEmergency(Builder $query): Builder
    {
        return $query->active()->where('is_emergency_contact', true);
    }

    public function scopeLegalResponsible(Builder $query): Builder
    {
        return $query->active()->where('is_legal_responsible', true);
    }

    public function scopeFinancialResponsible(Builder $query): Builder
    {
        return $query->active()->where('is_financial_responsible', true);
    }

    public function scopeCaregivers(Builder $query): Builder
    {
        return $query->active()->where('is_caregiver', true);
    }

    public function scopeAuthorizedCompanions(Builder $query): Builder
    {
        return $query->active()->where('is_authorized_companion', true);
    }

    public function scopeForCurrentUnit(Builder $query): Builder
    {
        return $query->when(session('current_unit_id'), fn (Builder $query, int $unitId) => $query->where('unit_id', $unitId));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $clean = preg_replace('/\D+/', '', (string) $term);

        return $query->when($term, fn (Builder $query) => $query->where(function (Builder $query) use ($term, $clean): void {
            $query->where('full_name', 'like', "%{$term}%")
                ->orWhere('preferred_name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('mobile_phone', 'like', "%{$term}%")
                ->orWhere('whatsapp_phone', 'like', "%{$term}%");

            if ($clean !== '') {
                $query->orWhere('document', 'like', "%{$clean}%");
            }
        }));
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function displayName(): Attribute
    {
        return Attribute::get(fn (): string => $this->preferred_name ?: $this->full_name);
    }

    public function formattedDocument(): Attribute
    {
        return Attribute::get(function (): ?string {
            $document = preg_replace('/\D+/', '', (string) $this->document);

            return strlen($document) === 11 ? preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $document) : $this->document;
        });
    }

    public function formattedPhone(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->whatsapp_phone ?: $this->mobile_phone ?: $this->phone);
    }

    public function authorizationSummary(): Attribute
    {
        return Attribute::get(function (): string {
            $items = [];
            if ($this->can_receive_clinical_info) {
                $items[] = 'info clínica';
            }
            if ($this->can_receive_financial_info) {
                $items[] = 'info financeira';
            }
            if ($this->can_pickup_documents) {
                $items[] = 'retira documentos';
            }
            if ($this->can_authorize_procedures) {
                $items[] = 'autoriza procedimentos';
            }

            return $items ? implode(', ', $items) : 'sem autorizações';
        });
    }

    public function responsibilitySummary(): Attribute
    {
        return Attribute::get(function (): string {
            $items = [];
            if ($this->is_primary) {
                $items[] = 'principal';
            }
            if ($this->is_emergency_contact) {
                $items[] = 'emergência';
            }
            if ($this->is_legal_responsible) {
                $items[] = 'legal';
            }
            if ($this->is_financial_responsible) {
                $items[] = 'financeiro';
            }
            if ($this->is_caregiver) {
                $items[] = 'cuidador';
            }
            if ($this->is_authorized_companion) {
                $items[] = 'acompanhante';
            }

            return $items ? implode(', ', $items) : 'contato';
        });
    }

    public function relationshipLabel(): string
    {
        return PatientContactRelationshipType::tryFrom((string) $this->relationship_type)?->label() ?? 'Outro';
    }

    public function typeLabel(): string
    {
        return PatientContactType::tryFrom((string) $this->contact_type)?->label() ?? 'Contato';
    }

    public function preferredMethodLabel(): ?string
    {
        return PreferredContactMethod::tryFrom((string) $this->preferred_contact_method)?->label();
    }
}
