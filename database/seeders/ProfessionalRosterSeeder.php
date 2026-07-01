<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Models\ProfessionalRoster;
use App\Modules\Administration\Models\ProfessionalRosterShift;
use App\Modules\Administration\Models\ProfessionalShiftAttendanceRecord;
use App\Modules\Administration\Models\ProfessionalShiftSwapRequest;
use App\Modules\Administration\Models\ProfessionalShiftType;
use App\Modules\Administration\Models\ProfessionalUnitAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProfessionalRosterSeeder extends Seeder
{
    public function run(): void
    {
        $actor = User::query()->first() ?: User::factory()->create(['first_name' => 'Gestor', 'last_name' => 'Escalas', 'email' => 'gestor.escalas@nephrocore.local', 'role' => 'administrator', 'active' => true, 'is_active' => true]);
        $unitId = DB::table('units')->value('id');
        if (! $unitId) {
            $unitId = DB::table('units')->insertGetId(['name' => 'Unidade Principal NephroCore'] + (Schema::hasColumn('units', 'is_active') ? ['is_active' => true] : ['active' => true]) + ['created_at' => now(), 'updated_at' => now()]);
        }$professionals = HealthcareProfessional::query()->active()->get();
        if ($professionals->isEmpty()) {
            $this->call(HealthcareProfessionalSeeder::class);
            $professionals = HealthcareProfessional::query()->active()->get();
        } foreach ($professionals as $p) {
            ProfessionalUnitAssignment::query()->updateOrCreate(['unit_id' => $unitId, 'professional_id' => $p->id], ['role_name' => $p->main_specialty ?: 'Equipe assistencial', 'assignment_type' => 'employee', 'active' => true, 'can_attend_patients' => true, 'can_prescribe' => $p->professional_type === 'physician', 'can_sign_records' => true, 'can_manage_hd_sessions' => in_array($p->professional_type, ['physician', 'nurse', 'nursing_technician'], true)]);
        }$types = collect([['name' => 'Manhã', 'code' => 'MORNING', 'starts_at' => '06:00', 'ends_at' => '12:00', 'duration_minutes' => 360], ['name' => 'Tarde', 'code' => 'AFTERNOON', 'starts_at' => '12:00', 'ends_at' => '18:00', 'duration_minutes' => 360], ['name' => 'Noite', 'code' => 'NIGHT', 'starts_at' => '18:00', 'ends_at' => '06:00', 'duration_minutes' => 720]])->map(fn ($d) => ProfessionalShiftType::query()->updateOrCreate(['unit_id' => $unitId, 'code' => $d['code']], $d + ['active' => true, 'created_by' => $actor->id, 'updated_by' => $actor->id]));
        $roster = ProfessionalRoster::query()->updateOrCreate(['unit_id' => $unitId, 'name' => 'Escala assistencial semanal'], ['roster_type' => 'mixed', 'starts_on' => today()->startOfWeek(), 'ends_on' => today()->endOfWeek(), 'status' => 'published', 'approved_at' => now(), 'approved_by' => $actor->id, 'published_at' => now(), 'published_by' => $actor->id, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $eligible = $professionals->whereIn('professional_type', ['physician', 'nurse', 'nursing_technician'])->values();
        foreach ($eligible->take(3) as $i => $p) {
            $start = today()->addDays($i)->setTime(6, 0);
            ProfessionalRosterShift::query()->updateOrCreate(['roster_id' => $roster->id, 'professional_id' => $p->id, 'starts_at' => $start], ['unit_id' => $unitId, 'shift_type_id' => $types->first()->id, 'role_name' => $p->main_specialty ?: 'Cobertura assistencial', 'shift_date' => $start->toDateString(), 'ends_at' => $start->copy()->addHours(6), 'status' => 'scheduled', 'coverage_type' => 'regular', 'required' => true, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        }$shifts = $roster->shifts()->orderBy('starts_at')->get();
        if ($shifts->count() >= 2) {
            ProfessionalShiftSwapRequest::query()->updateOrCreate(['original_shift_id' => $shifts[0]->id, 'status' => 'requested'], ['unit_id' => $unitId, 'requester_professional_id' => $shifts[0]->professional_id, 'substitute_professional_id' => $shifts[1]->professional_id, 'reason' => 'Ajuste pontual de cobertura assistencial.']);
        }if ($shifts->count() >= 3) {
            ProfessionalShiftAttendanceRecord::query()->updateOrCreate(['roster_shift_id' => $shifts[2]->id], ['unit_id' => $unitId, 'professional_id' => $shifts[2]->professional_id, 'status' => 'justified_absence', 'expected_start_at' => $shifts[2]->starts_at, 'expected_end_at' => $shifts[2]->ends_at, 'absence_reason' => 'Atestado registrado para demonstração.', 'recorded_by' => $actor->id]);
        }
    }
}
