<?php

namespace Database\Seeders;

use App\Models\Base\Doctor;
use App\Models\Base\Employee;
use App\Models\Base\Equipment;
use App\Models\Base\HealthInsuranceProvider;
use App\Models\Base\Patient;
use App\Models\Base\Room;
use App\Models\Base\Supplier;
use App\Models\Base\Unit;
use App\Models\Clinical\ClinicalAlert;
use App\Models\Clinical\ClinicalEvolution;
use App\Models\Clinical\Exam;
use App\Models\Clinical\MedicalRecord;
use App\Models\Clinical\Prescription;
use App\Models\Dialysis\DialysisIncident;
use App\Models\Dialysis\DialysisSchedule;
use App\Models\Dialysis\DialysisSession;
use App\Models\Finance\AccountPayable;
use App\Models\Finance\AccountReceivable;
use App\Models\Finance\Billing;
use App\Models\Finance\BillingGuide;
use App\Models\Finance\Denial;
use App\Models\Finance\Procedure;
use App\Models\Inventory\Product;
use App\Models\Inventory\StockBatch;
use App\Models\Inventory\StockMovement;
use App\Models\Security\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $users = $this->seedUsers();
        $base = $this->seedBaseRegistries();
        $patients = $this->seedPatients($base['providers'], $users['master']);
        $this->seedClinical($patients, $users);
        $this->seedDialysis($patients, $base, $users);
        $inventory = $this->seedInventory($base, $users['master']);
        $this->seedFinance($patients, $base['providers'], $base['suppliers']);
        $this->seedStockMovements($inventory, $base['unit'], $users['master']);
    }

    private function seedUsers(): array
    {
        $profiles = [
            'admin' => ['Admin', 'Operacional', 'admin@nephrocore.local'],
            'doctor' => ['Helena', 'Nefrologista', 'medico@nephrocore.local'],
            'nurse' => ['Marina', 'Enfermagem', 'enfermagem@nephrocore.local'],
            'finance' => ['Rafael', 'Financeiro', 'financeiro@nephrocore.local'],
            'stock' => ['Bianca', 'Estoque', 'estoque@nephrocore.local'],
            'receptionist' => ['Clara', 'Recepcao', 'recepcao@nephrocore.local'],
        ];

        $users = ['master' => User::query()->where('email', 'master@nephrocore.local')->first()];

        foreach ($profiles as $role => [$first, $last, $email]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'first_name' => $first,
                    'last_name' => $last,
                    'password' => Hash::make('ChangeMe123!'),
                    'role' => $role,
                    'is_active' => true,
                    'must_change_password' => false,
                ]
            );

            if ($roleModel = Role::query()->where('slug', $role)->first()) {
                $user->roles()->syncWithoutDetaching([$roleModel->id]);
            }

            $users[$role] = $user;
        }

        return $users;
    }

    private function seedBaseRegistries(): array
    {
        $unit = Unit::updateOrCreate(
            ['name' => 'NephroCore Unidade Central'],
            [
                'legal_name' => 'NephroCore Servicos Nefrologicos LTDA',
                'tax_id' => '12.345.678/0001-90',
                'address' => 'Av. Clinica Renal, 1200',
                'phone' => '(11) 4002-1000',
                'email' => 'central@nephrocore.local',
                'technical_responsible' => 'Dra. Helena Nogueira',
                'is_active' => true,
            ]
        );

        $rooms = collect(['Sala Azul', 'Sala Verde', 'Sala Amarela'])->map(
            fn (string $name, int $index): Room => Room::updateOrCreate(
                ['unit_id' => $unit->id, 'name' => $name],
                ['capacity' => 6 + $index, 'type' => 'dialysis', 'is_active' => true]
            )
        );

        $providers = collect([
            ['Particular', 'PRIVATE', '000000'],
            ['Saude Plena', '342188', 'ANS342188'],
            ['Vida Renal Plus', '419004', 'ANS419004'],
        ])->map(fn (array $provider): HealthInsuranceProvider => HealthInsuranceProvider::updateOrCreate(
            ['name' => $provider[0]],
            ['registration_code' => $provider[1], 'ans_code' => $provider[2], 'phone' => '(11) 3000-0000', 'email' => str($provider[0])->slug().'@convenio.local', 'is_active' => true]
        ));

        $suppliers = collect([
            ['RenalMed Distribuidora', '10.111.222/0001-01'],
            ['BioDialise Suprimentos', '20.333.444/0001-02'],
            ['ClinLab Diagnosticos', '30.555.666/0001-03'],
        ])->map(fn (array $supplier): Supplier => Supplier::updateOrCreate(
            ['name' => $supplier[0]],
            ['tax_id' => $supplier[1], 'contact_name' => 'Atendimento Comercial', 'phone' => '(11) 3222-1100', 'email' => str($supplier[0])->slug().'@supplier.local', 'address' => 'Rua de Suprimentos, 45', 'is_active' => true]
        ));

        $employees = collect([
            ['Marina', 'Souza', 'Enfermeira Responsavel', 'Enfermagem'],
            ['Paulo', 'Ribeiro', 'Tecnico de Dialise', 'Dialise'],
            ['Livia', 'Campos', 'Nutricionista', 'Equipe multidisciplinar'],
        ])->map(fn (array $employee, int $index): Employee => Employee::updateOrCreate(
            ['email' => strtolower($employee[0]).'.'.strtolower($employee[1]).'@nephrocore.local'],
            [
                'unit_id' => $unit->id,
                'first_name' => $employee[0],
                'last_name' => $employee[1],
                'name' => "{$employee[0]} {$employee[1]}",
                'cpf' => sprintf('111.222.333-%02d', $index + 10),
                'job_title' => $employee[2],
                'department' => $employee[3],
                'phone' => '(11) 98888-000'.$index,
                'hired_at' => now()->subMonths(18 - $index),
                'is_active' => true,
            ]
        ));

        $doctor = Doctor::updateOrCreate(
            ['crm' => 'CRM123456'],
            ['name' => 'Dra. Helena Nogueira', 'crm_state' => 'SP', 'specialty' => 'Nefrologia', 'phone' => '(11) 97777-1000', 'email' => 'helena@nephrocore.local', 'is_active' => true]
        );

        $equipment = $rooms->flatMap(fn (Room $room, int $roomIndex) => collect(range(1, 3))->map(
            fn (int $machine): Equipment => Equipment::updateOrCreate(
                ['serial_number' => sprintf('HD-%02d-%02d', $roomIndex + 1, $machine)],
                [
                    'unit_id' => $unit->id,
                    'room_id' => $room->id,
                    'name' => 'Maquina de Hemodialise '.$machine,
                    'manufacturer' => 'Fresenius',
                    'model' => '5008S',
                    'type' => 'dialysis_machine',
                    'status' => $machine === 3 && $roomIndex === 1 ? 'maintenance' : 'available',
                    'next_maintenance_at' => today()->addDays(15 + $machine),
                ]
            )
        ));

        return compact('unit', 'rooms', 'providers', 'suppliers', 'employees', 'doctor', 'equipment');
    }

    private function seedPatients($providers, User $master): Collection
    {
        $names = ['Ana Martins', 'Carlos Eduardo Lima', 'Beatriz Rocha', 'Joao Henrique Costa', 'Lucia Almeida', 'Marcos Vinicius', 'Patricia Gomes', 'Roberto Nunes', 'Fernanda Dias', 'Sergio Barros', 'Camila Teixeira', 'Daniel Araujo', 'Elisa Moreira', 'Gustavo Reis', 'Helio Santos', 'Isabela Prado', 'Juliana Ribeiro', 'Luiz Fernando', 'Monica Carvalho', 'Renato Lopes'];
        $phases = ['conservative', 'ambulatory', 'dialysis', 'transplanted'];

        return collect($names)->map(function (string $name, int $index) use ($providers, $master, $phases): Patient {
            return Patient::updateOrCreate(
                ['medical_record_number' => sprintf('NC-%05d', $index + 1)],
                [
                    'full_name' => $name,
                    'name' => $name,
                    'cpf' => sprintf('000.111.222-%02d', $index),
                    'document_number' => sprintf('000.111.222-%02d', $index),
                    'sus_card' => '89800'.str_pad((string) $index, 10, '0', STR_PAD_LEFT),
                    'birth_date' => today()->subYears(32 + ($index % 38))->subDays($index * 11),
                    'gender' => $index % 2 === 0 ? 'female' : 'male',
                    'blood_type' => ['A+', 'O+', 'B+', 'AB+', 'O-'][$index % 5],
                    'phone' => '(11) 95555-'.str_pad((string) $index, 4, '0', STR_PAD_LEFT),
                    'email' => str($name)->slug('.').'@paciente.local',
                    'mother_name' => 'Responsavel familiar '.$index,
                    'emergency_contact' => 'Contato de emergencia',
                    'emergency_phone' => '(11) 94444-'.str_pad((string) $index, 4, '0', STR_PAD_LEFT),
                    'address' => 'Rua dos Pacientes',
                    'number' => (string) (100 + $index),
                    'district' => 'Centro',
                    'city' => 'Sao Paulo',
                    'state' => 'SP',
                    'health_insurance_id' => $providers[$index % $providers->count()]->id,
                    'health_insurance_provider_id' => $providers[$index % $providers->count()]->id,
                    'status' => 'active',
                    'treatment_phase' => $phases[$index % count($phases)],
                    'admission_date' => today()->subMonths($index + 1),
                    'observations' => 'Paciente demo com acompanhamento nefrologico estruturado.',
                    'is_active' => true,
                    'created_by' => $master->id,
                    'updated_by' => $master->id,
                ]
            );
        });
    }

    private function seedClinical($patients, array $users): void
    {
        $patients->each(function (Patient $patient, int $index) use ($users): void {
            MedicalRecord::updateOrCreate(
                ['patient_id' => $patient->id],
                [
                    'chief_complaint' => 'Acompanhamento nefrologico regular.',
                    'clinical_history' => 'Doenca renal cronica em seguimento ambulatorial.',
                    'family_history' => 'Historico familiar revisado em consulta.',
                    'allergies' => $index % 4 === 0 ? 'Alergia referida a dipirona.' : null,
                    'chronic_diseases' => 'Hipertensao arterial sistemica; diabetes em avaliacao conforme caso.',
                    'current_medications' => 'Anti-hipertensivos conforme prescricao vigente.',
                    'observations' => 'Prontuario demo para validacao visual.',
                    'created_by' => $users['doctor']->id,
                    'updated_by' => $users['doctor']->id,
                ]
            );

            ClinicalEvolution::firstOrCreate(
                ['patient_id' => $patient->id, 'content' => 'Paciente avaliado, sinais vitais estaveis e conduta mantida.'],
                ['professional_id' => $users['doctor']->id, 'evolution_type' => 'medical', 'visibility' => 'team']
            );

            if ($index < 8) {
                ClinicalAlert::firstOrCreate(
                    ['patient_id' => $patient->id, 'message' => $index % 2 === 0 ? 'Alergia medicamentosa registrada.' : 'Exame crítico aguardando revisão médica.'],
                    ['type' => $index % 2 === 0 ? 'allergy' : 'critical_exam', 'severity' => $index % 3 === 0 ? 'critical' : 'high', 'is_active' => true, 'created_by' => $users['nurse']->id]
                );
            }

            Exam::firstOrCreate(
                ['patient_id' => $patient->id, 'name' => 'Ureia e creatinina'],
                ['requested_by' => $users['doctor']->id, 'requested_at' => today()->subDays($index % 12), 'status' => $index % 3 === 0 ? 'requested' : 'resulted']
            );

            Prescription::firstOrCreate(
                ['patient_id' => $patient->id, 'prescribed_at' => today()->subDays($index % 10)],
                ['created_by' => $users['doctor']->id, 'status' => 'active', 'notes' => 'Prescricao demo para acompanhamento clinico.']
            );
        });
    }

    private function seedDialysis($patients, array $base, array $users): void
    {
        $dialysisPatients = $patients->filter(fn (Patient $patient): bool => $patient->treatment_phase?->value === 'dialysis')->values();

        collect(range(0, 9))->each(function (int $index) use ($dialysisPatients, $base, $users): void {
            $patient = $dialysisPatients[$index % max(1, $dialysisPatients->count())];
            $room = $base['rooms'][$index % $base['rooms']->count()];
            $equipment = $base['equipment'][$index % $base['equipment']->count()];

            $schedule = DialysisSchedule::updateOrCreate(
                ['patient_id' => $patient->id, 'scheduled_start_at' => today()->addHours(7 + $index)],
                ['unit_id' => $base['unit']->id, 'room_id' => $room->id, 'scheduled_end_at' => today()->addHours(11 + $index), 'status' => ['scheduled', 'waiting', 'in_progress', 'completed'][$index % 4]]
            );

            $session = DialysisSession::updateOrCreate(
                ['dialysis_schedule_id' => $schedule->id],
                [
                    'patient_id' => $patient->id,
                    'unit_id' => $base['unit']->id,
                    'room_id' => $room->id,
                    'equipment_id' => $equipment->id,
                    'responsible_professional_id' => $base['employees'][1]->id,
                    'started_at' => $index % 4 === 2 ? now()->subMinutes(80) : null,
                    'finished_at' => $index % 4 === 3 ? now()->subMinutes(20) : null,
                    'pre_weight' => 68 + $index,
                    'post_weight' => $index % 4 === 3 ? 66 + $index : null,
                    'pre_blood_pressure' => '140/90',
                    'post_blood_pressure' => $index % 4 === 3 ? '130/80' : null,
                    'status' => ['planned', 'waiting', 'in_progress', 'completed'][$index % 4],
                    'notes' => 'Sessao demo gerada para painel operacional.',
                ]
            );

            if ($index % 5 === 0) {
                DialysisIncident::firstOrCreate(
                    ['dialysis_session_id' => $session->id, 'description' => 'Hipotensao leve durante a sessao.'],
                    ['reported_by' => $users['nurse']->id, 'occurred_at' => now()->subMinutes(40), 'severity' => 'medium', 'action_taken' => 'Conduta assistencial registrada e paciente monitorado.']
                );
            }
        });
    }

    private function seedInventory(array $base, User $user): array
    {
        $products = collect([
            ['Heparina 5000 UI', 'medication', 'HEP-5000', 20, 14],
            ['Dialisador alto fluxo', 'material', 'DIA-HF', 30, 8],
            ['Linha arterial/venosa', 'material', 'LIN-AV', 25, 32],
            ['Soro fisiologico 0,9%', 'medication', 'SF-500', 40, 65],
            ['Agulha fistula 16G', 'material', 'AGF-16', 50, 22],
        ])->map(fn (array $data): Product => Product::updateOrCreate(
            ['sku' => $data[2]],
            ['name' => $data[0], 'type' => $data[1], 'unit_of_measure' => 'unit', 'minimum_stock' => $data[3], 'requires_lot_control' => true, 'is_active' => true]
        ));

        $batches = $products->map(fn (Product $product, int $index): StockBatch => StockBatch::updateOrCreate(
            ['product_id' => $product->id, 'lot_number' => 'L'.now()->format('ym').str_pad((string) $index, 3, '0', STR_PAD_LEFT)],
            ['supplier_id' => $base['suppliers'][$index % $base['suppliers']->count()]->id, 'expires_at' => today()->addDays(20 + ($index * 13)), 'current_quantity' => [14, 8, 32, 65, 22][$index]]
        ));

        return compact('products', 'batches');
    }

    private function seedStockMovements(array $inventory, Unit $unit, User $user): void
    {
        $inventory['products']->each(function (Product $product, int $index) use ($inventory, $unit, $user): void {
            StockMovement::firstOrCreate(
                ['product_id' => $product->id, 'stock_batch_id' => $inventory['batches'][$index]->id, 'type' => 'in'],
                ['unit_id' => $unit->id, 'user_id' => $user->id, 'quantity' => 50 + $index * 10, 'notes' => 'Entrada inicial demo.']
            );
        });
    }

    private function seedFinance($patients, $providers, $suppliers): void
    {
        $procedure = Procedure::updateOrCreate(
            ['code' => 'HD-001'],
            ['name' => 'Sessao de hemodialise', 'default_price' => 480.00, 'is_active' => true]
        );

        collect(range(0, 7))->each(function (int $index) use ($patients, $providers, $procedure): void {
            $patient = $patients[$index];
            $provider = $providers[$index % $providers->count()];

            $guide = BillingGuide::updateOrCreate(
                ['guide_number' => 'GUIA-'.str_pad((string) ($index + 1), 5, '0', STR_PAD_LEFT)],
                ['patient_id' => $patient->id, 'health_insurance_provider_id' => $provider->id, 'issued_at' => today()->subDays($index), 'status' => $index % 3 === 0 ? 'closed' : 'open', 'total_amount' => 1440.00]
            );

            $billing = Billing::updateOrCreate(
                ['billing_guide_id' => $guide->id, 'description' => 'Pacote semanal de hemodialise'],
                ['procedure_id' => $procedure->id, 'amount' => 1440.00, 'competence_date' => today()->startOfMonth(), 'status' => $index % 4 === 0 ? 'denied' : 'pending']
            );

            AccountReceivable::updateOrCreate(
                ['billing_id' => $billing->id],
                ['patient_id' => $patient->id, 'health_insurance_provider_id' => $provider->id, 'description' => 'Recebivel '.$guide->guide_number, 'amount' => 1440.00, 'due_date' => today()->addDays(10 - $index), 'received_at' => $index % 3 === 0 ? today()->subDays(1) : null, 'status' => $index % 3 === 0 ? 'received' : 'open']
            );

            if ($index % 4 === 0) {
                Denial::firstOrCreate(
                    ['billing_id' => $billing->id, 'reason' => 'Divergencia de autorizacao'],
                    ['amount' => 320.00, 'denied_at' => today()->subDays(2), 'appeal_notes' => 'Recurso em preparacao pelo faturamento.']
                );
            }
        });

        $suppliers->each(fn (Supplier $supplier, int $index) => AccountPayable::updateOrCreate(
            ['supplier_id' => $supplier->id, 'description' => 'Compra mensal '.$supplier->name],
            ['amount' => 2500 + ($index * 900), 'due_date' => today()->addDays(7 + $index), 'status' => 'open']
        ));
    }
}
