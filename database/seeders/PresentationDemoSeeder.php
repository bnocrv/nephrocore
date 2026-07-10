<?php

namespace Database\Seeders;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Administration\Models\Unit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Enums\HemodialysisOccurrenceStatus;
use App\Modules\Dialysis\Enums\HemodialysisOccurrenceType;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisScheduleOccurrence;
use App\Modules\Dialysis\Models\HemodialysisShift;
use App\Modules\Scheduling\Enums\SchedulingConflictStatus;
use App\Modules\Scheduling\Enums\SchedulingConflictType;
use App\Modules\Scheduling\Enums\SchedulingContextType;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use App\Modules\Scheduling\Enums\SchedulingSuggestionStatus;
use App\Modules\Scheduling\Enums\SchedulingSuggestionType;
use App\Modules\Scheduling\Models\SchedulingConflict;
use App\Modules\Scheduling\Models\SchedulingSuggestion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class PresentationDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            EnterpriseFinalSeeder::class,
            DemoSeeder::class,
            InsuranceDemoSeeder::class,
            SchedulingRuleSeeder::class,
            DialysisPrescriptionDemoSeeder::class,
            HemodialysisScheduleSeeder::class,
            MedicalAppointmentSeeder::class,
            HealthcareProfessionalSeeder::class,
            ProfessionalRosterSeeder::class,
        ]);

        $unit = Unit::query()->first();
        if (! $unit) {
            return;
        }

        $users = $this->users($unit);
        $this->weeklyHdSchedule($unit);
        $this->smartSchedulingScenario($unit, $users['administrator']);
    }

    private function users(Unit $unit): array
    {
        $profiles = [
            'administrator' => ['Administrador', 'Demonstração', 'admin.demo@nephrocore.local'],
            'doctor' => ['Helena', 'Nogueira', 'medico.demo@nephrocore.local'],
            'nurse' => ['Marina', 'Souza', 'enfermagem.demo@nephrocore.local'],
            'billing' => ['Rafael', 'Financeiro', 'faturamento.demo@nephrocore.local'],
            'auditor' => ['Alice', 'Auditoria', 'auditoria.demo@nephrocore.local'],
        ];

        return collect($profiles)->mapWithKeys(function (array $profile, string $roleName) use ($unit): array {
            [$firstName, $lastName, $email] = $profile;
            $user = User::query()->updateOrCreate(['email' => $email], [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'password' => Hash::make('DemoNephroCore123!'),
                'role' => $roleName,
                'active' => true,
                'is_active' => true,
                'must_change_password' => false,
                'password_changed_at' => now(),
                'locale' => 'pt_BR',
                'timezone' => 'America/Sao_Paulo',
            ]);
            $role = Role::query()->where('slug', $roleName)->first();
            if ($role) {
                $user->syncRoles([$role->name]);
                $user->legacyRoles()->syncWithoutDetaching([$role->id]);
            }
            if (Schema::hasTable('unit_user')) {
                DB::table('unit_user')->updateOrInsert(['user_id' => $user->id, 'unit_id' => $unit->id], [
                    'role_context' => $roleName,
                    'is_default' => true,
                    'active' => true,
                    'assigned_at' => now(),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]);
            }

            return [$roleName => $user];
        })->all();
    }

    private function weeklyHdSchedule(Unit $unit): void
    {
        $patient = Patient::query()->where('unit_id', $unit->id)->first();
        $shift = HemodialysisShift::query()->where('unit_id', $unit->id)->orderBy('sort_order')->first();
        $stations = DialysisStation::query()->where('unit_id', $unit->id)->active()->orderBy('id')->limit(3)->get();
        if (! $patient || ! $shift || $stations->isEmpty()) {
            return;
        }

        foreach ([1, 3, 5] as $index => $offset) {
            $station = $stations[$index % $stations->count()];
            HemodialysisScheduleOccurrence::query()->updateOrCreate(
                ['unit_id' => $unit->id, 'patient_id' => $patient->id, 'occurrence_date' => today()->addDays($offset)],
                [
                    'shift_id' => $shift->id,
                    'room_id' => $station->room_id,
                    'station_id' => $station->id,
                    'machine_id' => $station->machine?->id,
                    'status' => HemodialysisOccurrenceStatus::Scheduled->value,
                    'occurrence_type' => HemodialysisOccurrenceType::Regular->value,
                    'notes' => 'Sessão futura preparada para apresentação comercial.',
                ]
            );
        }
    }

    private function smartSchedulingScenario(Unit $unit, User $actor): void
    {
        $patient = Patient::query()->where('unit_id', $unit->id)->first();
        $station = DialysisStation::query()->where('unit_id', $unit->id)->active()->first();
        $machine = DialysisMachine::query()->where('unit_id', $unit->id)->first();
        if (! $patient) {
            return;
        }

        SchedulingConflict::query()->updateOrCreate(
            ['unit_id' => $unit->id, 'title' => 'Sobreposição identificada na agenda HD'],
            [
                'conflict_type' => SchedulingConflictType::StationOverlap->value,
                'context_type' => SchedulingContextType::HemodialysisSchedule->value,
                'severity' => SchedulingSeverity::Critical->value,
                'description' => 'A cadeira selecionada já possui reserva no mesmo turno. Avalie a sugestão gerada pelo motor.',
                'patient_id' => $patient->id,
                'station_id' => $station?->id,
                'machine_id' => $machine?->id,
                'starts_at' => today()->addDay()->setTime(6, 0),
                'ends_at' => today()->addDay()->setTime(11, 0),
                'status' => SchedulingConflictStatus::Open->value,
                'created_by' => $actor->id,
            ]
        );

        SchedulingSuggestion::query()->updateOrCreate(
            ['unit_id' => $unit->id, 'reason' => 'Cadeira alternativa disponível no mesmo turno.'],
            [
                'suggestion_type' => SchedulingSuggestionType::AlternativeStation->value,
                'context_type' => SchedulingContextType::HemodialysisSchedule->value,
                'patient_id' => $patient->id,
                'station_id' => DialysisStation::query()->where('unit_id', $unit->id)->active()->skip(1)->value('id'),
                'machine_id' => $machine?->id,
                'suggested_start_at' => today()->addDay()->setTime(6, 0),
                'suggested_end_at' => today()->addDay()->setTime(11, 0),
                'score' => 92,
                'status' => SchedulingSuggestionStatus::Generated->value,
                'created_by' => $actor->id,
            ]
        );
    }
}
