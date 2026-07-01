<?php

namespace App\Modules\Administration\Services;

use App\Models\User;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Models\ProfessionalSpecialty;
use App\Modules\Compliance\Services\AuditLogger;

class ProfessionalSpecialtyService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(HealthcareProfessional $p, array $data, User $actor): ProfessionalSpecialty
    {
        $s = $p->specialties()->create($data);
        $this->audit->success('healthcare_professionals.specialty_created', $s, ['professional_id' => $p->id]);

        return $s;
    }

    public function update(ProfessionalSpecialty $s, array $data, User $actor): ProfessionalSpecialty
    {
        $s->fill($data)->save();
        $this->audit->success('healthcare_professionals.specialty_updated', $s, ['professional_id' => $s->professional_id]);

        return $s->refresh();
    }
}
