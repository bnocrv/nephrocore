<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Models\ProfessionalTeamMember;
use App\Modules\Administration\Models\ProfessionalUnitAssignment;
use App\Modules\Administration\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class HealthcareProfessionalSeeder extends Seeder
{
    public function run(): void
    {
        $unit = Schema::hasColumn('units', 'is_main') ? Unit::query()->main()->first() : null;
        $unit ??= Unit::query()->first();
        $definitions = [
            ['full_name' => 'Dra. Helena Martins', 'professional_type' => 'physician', 'primary_council' => 'crm', 'council_number' => 'CRM-45821', 'council_state' => 'SP', 'main_specialty' => 'Nefrologia', 'role_name' => 'Médica nefrologista', 'team_role' => 'physician', 'permissions' => [true, true, true, true]],
            ['full_name' => 'Enf. Rafael Oliveira', 'professional_type' => 'nurse', 'primary_council' => 'coren', 'council_number' => 'COREN-332190', 'council_state' => 'SP', 'main_specialty' => 'Nefrologia', 'role_name' => 'Enfermeiro responsável técnico', 'team_role' => 'coordinator', 'permissions' => [true, false, true, true]],
            ['full_name' => 'Camila Souza', 'professional_type' => 'nursing_technician', 'primary_council' => 'coren', 'council_number' => 'COREN-781244', 'council_state' => 'SP', 'role_name' => 'Técnica de enfermagem', 'team_role' => 'technician', 'permissions' => [true, false, true, true]],
            ['full_name' => 'Mariana Costa', 'professional_type' => 'nutritionist', 'primary_council' => 'crn', 'council_number' => 'CRN-18420', 'council_state' => 'SP', 'role_name' => 'Nutricionista', 'team_role' => 'specialist', 'permissions' => [true, false, true, false]],
            ['full_name' => 'Paulo Mendes', 'professional_type' => 'psychologist', 'primary_council' => 'crp', 'council_number' => 'CRP-062119', 'council_state' => 'SP', 'role_name' => 'Psicólogo', 'team_role' => 'specialist', 'permissions' => [true, false, true, false]],
            ['full_name' => 'Luciana Alves', 'professional_type' => 'social_worker', 'primary_council' => 'cress', 'council_number' => 'CRESS-19442', 'council_state' => 'SP', 'role_name' => 'Assistente social', 'team_role' => 'assistant', 'permissions' => [true, false, true, false]],
        ];
        foreach ($definitions as $i => $d) {
            $permissions = $d['permissions'];
            $roleName = $d['role_name'];
            $teamRole = $d['team_role'];
            unset($d['permissions'],$d['role_name'],$d['team_role']);
            $user = $i < 2 ? User::query()->where('role', $i === 0 ? 'doctor' : 'nurse')->first() : null;
            $p = HealthcareProfessional::query()->updateOrCreate(['document' => 'DEMO-PROF-'.($i + 1)], $d + ['user_id' => $user?->id, 'professional_status' => 'active', 'active' => true]);
            if ($unit) {
                ProfessionalUnitAssignment::query()->updateOrCreate(['unit_id' => $unit->id, 'professional_id' => $p->id], ['role_name' => $roleName, 'assignment_type' => 'employee', 'active' => true, 'can_attend_patients' => $permissions[0], 'can_prescribe' => $permissions[1], 'can_sign_records' => $permissions[2], 'can_manage_hd_sessions' => $permissions[3]]);
                ProfessionalTeamMember::query()->updateOrCreate(['unit_id' => $unit->id, 'team_name' => 'Equipe HD Principal', 'professional_id' => $p->id], ['team_role' => $teamRole, 'active' => true]);
            }
        }
    }
}
