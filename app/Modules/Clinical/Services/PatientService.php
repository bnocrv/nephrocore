<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Administration\Models\Unit;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PatientService
{
    public function __construct(
        private readonly PatientRegistrationService $registration,
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notifications,
        private readonly PatientTimelineService $timeline,
    ) {}

    public function create(array $data, User $actor, ?Request $request = null): Patient
    {
        return DB::transaction(function () use ($data, $actor, $request): Patient {
            $data = $this->registration->prepare($data);
            $this->registration->validateDuplicate($data);
            $data['registration_number'] ??= $this->registration->generate($data['unit_id'] ?? null);
            $data['status'] ??= 'active';
            $data['active'] = (bool) ($data['active'] ?? true);
            $data['created_by'] = $actor->id;
            $data['updated_by'] = $actor->id;

            $patient = Patient::query()->create($data);

            $this->audit('patients.created', $patient, [], $patient->only(['unit_id', 'registration_number', 'status']), $request);
            $this->timeline->automatic($patient, [
                'event_type' => 'admission',
                'category' => 'administrative',
                'title' => 'Paciente cadastrado',
                'summary' => "Cadastro inicial {$patient->registration_number}.",
                'severity' => 'info',
                'visibility' => 'normal',
                'metadata' => ['registration_number' => $patient->registration_number],
            ], $actor, $patient, $request);
            $this->notifications->notifyPermission('patients.view', [
                'title' => 'Paciente cadastrado',
                'message' => "Paciente {$patient->display_name} foi cadastrado.",
                'category' => 'clinical',
                'severity' => 'info',
                'unit_id' => $patient->unit_id,
                'metadata' => ['patient_id' => $patient->id, 'registration_number' => $patient->registration_number],
                'action_url' => route('clinical.patients.show', $patient),
                'action_label' => 'Ver paciente',
            ]);

            return $patient;
        });
    }

    public function update(Patient $patient, array $data, User $actor, ?Request $request = null): Patient
    {
        return DB::transaction(function () use ($patient, $data, $actor, $request): Patient {
            $data = $this->registration->prepare($data);
            $this->registration->validateDuplicate($data, $patient);
            $old = $patient->only(array_keys($data));
            $data['updated_by'] = $actor->id;
            $patient->fill($data)->save();

            $this->audit('patients.updated', $patient, $old, $patient->fresh()->only(array_keys($old)), $request);
            $this->timeline->automatic($patient, [
                'event_type' => 'administrative',
                'category' => 'administrative',
                'title' => 'Cadastro do paciente atualizado',
                'summary' => 'Dados cadastrais foram revisados.',
                'severity' => 'info',
                'visibility' => 'normal',
                'metadata' => ['changed_fields' => array_keys($old)],
            ], $actor, $patient, $request);

            return $patient->refresh();
        });
    }

    public function activate(Patient $patient, User $actor, ?Request $request = null): Patient
    {
        $this->assertNotDeceased($patient, 'Paciente com óbito registrado não pode ser ativado.');

        return $this->status($patient, 'active', true, $actor, 'patients.activated', $request);
    }

    public function deactivate(Patient $patient, User $actor, ?Request $request = null): Patient
    {
        return $this->status($patient, 'inactive', false, $actor, 'patients.deactivated', $request);
    }

    public function transfer(Patient $patient, int $unitId, User $actor, ?Request $request = null): Patient
    {
        $this->assertNotDeceased($patient, 'Paciente com óbito registrado não pode ser transferido.');

        if ((int) $patient->unit_id === $unitId) {
            throw ValidationException::withMessages(['unit_id' => 'A unidade de destino deve ser diferente da unidade atual.']);
        }

        if (! Unit::query()->active()->whereKey($unitId)->exists()) {
            throw ValidationException::withMessages(['unit_id' => 'A unidade de destino está inativa ou indisponível.']);
        }

        $old = $patient->only(['unit_id', 'status', 'active', 'is_active']);
        $patient->forceFill(['unit_id' => $unitId, 'status' => 'transferred', 'updated_by' => $actor->id])->save();

        $this->audit('patients.transferred', $patient, $old, $patient->only(['unit_id', 'status', 'active', 'is_active']), $request);
        $this->timeline->automatic($patient, [
            'event_type' => 'transfer',
            'category' => 'operational',
            'title' => 'Paciente transferido de unidade',
            'summary' => 'Transferência operacional registrada.',
            'severity' => 'warning',
            'visibility' => 'restricted',
            'is_important' => true,
            'metadata' => ['old_unit_id' => $old['unit_id'] ?? null, 'new_unit_id' => $unitId],
        ], $actor, $patient, $request);
        $this->notifications->notifyPermission('patients.view', [
            'title' => 'Paciente transferido',
            'message' => "Paciente {$patient->display_name} foi transferido de unidade.",
            'category' => 'clinical',
            'severity' => 'warning',
            'unit_id' => $unitId,
            'metadata' => ['patient_id' => $patient->id, 'registration_number' => $patient->registration_number],
            'action_url' => route('clinical.patients.show', $patient),
            'action_label' => 'Ver paciente',
        ]);

        return $patient->refresh();
    }

    public function markDeceased(Patient $patient, User $actor, ?Request $request = null): Patient
    {
        $this->assertNotDeceased($patient, 'Óbito já registrado para este paciente.');

        $old = $patient->only(['status', 'active', 'is_active', 'deceased_at']);
        $patient->forceFill(['status' => 'deceased', 'active' => false, 'deceased_at' => now(), 'updated_by' => $actor->id])->save();

        $this->audit('patients.marked_deceased', $patient, $old, $patient->only(['status', 'active', 'is_active', 'deceased_at']), $request);
        $this->timeline->automatic($patient, [
            'event_type' => 'discharge',
            'category' => 'medical',
            'title' => 'Óbito registrado',
            'summary' => 'Evento crítico registrado no histórico do paciente.',
            'severity' => 'critical',
            'visibility' => 'confidential',
            'is_important' => true,
            'metadata' => ['deceased_at' => $patient->deceased_at?->toDateTimeString()],
        ], $actor, $patient, $request);
        $this->notifications->notifyPermission('patients.view', [
            'title' => 'Óbito registrado',
            'message' => "Óbito do paciente {$patient->display_name} foi registrado.",
            'category' => 'clinical',
            'severity' => 'critical',
            'unit_id' => $patient->unit_id,
            'metadata' => ['patient_id' => $patient->id, 'registration_number' => $patient->registration_number],
            'action_url' => route('clinical.patients.show', $patient),
            'action_label' => 'Ver paciente',
        ]);

        return $patient->refresh();
    }

    private function status(Patient $patient, string $status, bool $active, User $actor, string $event, ?Request $request): Patient
    {
        $old = $patient->only(['status', 'active', 'is_active']);
        $patient->forceFill(['status' => $status, 'active' => $active, 'updated_by' => $actor->id])->save();
        $this->audit($event, $patient, $old, $patient->only(['status', 'active', 'is_active']), $request);
        $this->timeline->automatic($patient, [
            'event_type' => 'administrative',
            'category' => 'administrative',
            'title' => $active ? 'Paciente ativado' : 'Paciente desativado',
            'summary' => 'Alteração de status operacional do cadastro.',
            'severity' => $active ? 'info' : 'warning',
            'visibility' => 'normal',
            'metadata' => ['status' => $status, 'active' => $active],
        ], $actor, $patient, $request);

        return $patient->refresh();
    }

    private function assertNotDeceased(Patient $patient, string $message): void
    {
        if ($patient->status === PatientStatus::Deceased->value || $patient->deceased_at !== null) {
            throw ValidationException::withMessages(['patient' => $message]);
        }
    }

    private function audit(string $event, Patient $patient, array $old, array $new, ?Request $request): void
    {
        $this->auditLogger->log([
            'event' => $event,
            'auditable' => $patient,
            'old_values' => $old,
            'new_values' => $new,
            'metadata' => ['unit_id' => $patient->unit_id, 'patient_id' => $patient->id, 'registration_number' => $patient->registration_number],
            'request' => $request,
        ]);
    }
}
