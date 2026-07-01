<?php

namespace App\Modules\Administration\Services;

use App\Models\User;
use App\Modules\Administration\Models\ProfessionalTeamMember;
use App\Modules\Compliance\Services\AuditLogger;

class ProfessionalTeamService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $data, User $actor): ProfessionalTeamMember
    {
        $m = ProfessionalTeamMember::query()->create($data + ['created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->success('healthcare_professionals.team_member_created', $m, ['professional_id' => $m->professional_id, 'unit_id' => $m->unit_id, 'team_name' => $m->team_name]);

        return $m;
    }

    public function update(ProfessionalTeamMember $m, array $data, User $actor): ProfessionalTeamMember
    {
        $m->fill($data + ['updated_by' => $actor->id])->save();
        $this->audit->success('healthcare_professionals.team_member_updated', $m, ['professional_id' => $m->professional_id, 'unit_id' => $m->unit_id, 'team_name' => $m->team_name]);

        return $m->refresh();
    }
}
