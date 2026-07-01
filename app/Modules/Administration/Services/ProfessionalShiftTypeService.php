<?php

namespace App\Modules\Administration\Services;

use App\Models\User;
use App\Modules\Administration\Models\ProfessionalShiftType;
use App\Modules\Compliance\Services\AuditLogger;

class ProfessionalShiftTypeService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $d, User $a): ProfessionalShiftType
    {
        $m = ProfessionalShiftType::query()->create($d + ['created_by' => $a->id, 'updated_by' => $a->id]);
        $this->audit->success('professional_rosters.shift_type_created', $m, ['unit_id' => $m->unit_id]);

        return $m;
    }

    public function update(ProfessionalShiftType $m, array $d, User $a): ProfessionalShiftType
    {
        $m->fill($d + ['updated_by' => $a->id])->save();
        $this->audit->success('professional_rosters.shift_type_updated', $m, ['unit_id' => $m->unit_id]);

        return $m->refresh();
    }
}
