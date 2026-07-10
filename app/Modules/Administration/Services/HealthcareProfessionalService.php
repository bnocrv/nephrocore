<?php

namespace App\Modules\Administration\Services;

use App\Models\User;
use App\Modules\Administration\Enums\HealthcareProfessionalStatus;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HealthcareProfessionalService
{
    public function __construct(private readonly ProfessionalCapabilityService $capabilities, private readonly AuditLogger $audit, private readonly NotificationService $notifications) {}

    public function create(array $data, User $actor): HealthcareProfessional
    {
        return DB::transaction(function () use ($data, $actor) {
            $this->capabilities->validateCouncil($data);
            $p = HealthcareProfessional::query()->create($data + ['created_by' => $actor->id, 'updated_by' => $actor->id]);
            $this->audit->success('healthcare_professionals.created', $p, $this->meta($p));
            $this->notifyMissingCouncil($p);

            return $p;
        });
    }

    public function update(HealthcareProfessional $p, array $data, User $actor): HealthcareProfessional
    {
        $merged = $data + $p->toArray();
        $this->capabilities->validateCouncil($merged);
        $old = $p->only(array_keys($data));
        $oldUserId = $p->user_id;
        $p->fill($data + ['updated_by' => $actor->id])->save();
        $this->audit->log(['event' => 'healthcare_professionals.updated', 'auditable' => $p, 'old_values' => $old, 'new_values' => $p->fresh()->only(array_keys($data)), 'metadata' => $this->meta($p)]);
        if (array_key_exists('user_id', $data) && $oldUserId !== $p->user_id) {
            $this->audit->success('healthcare_professionals.user_linked', $p, $this->meta($p));
        }if (($data['professional_status'] ?? null) === HealthcareProfessionalStatus::Suspended->value) {
            $this->notifications->notifyPermission('healthcare_professionals.view', ['title' => 'Profissional suspenso', 'message' => $p->full_name, 'category' => 'administration', 'severity' => 'warning', 'metadata' => $this->meta($p)]);
        }if ((isset($data['active']) && ! $data['active']) || in_array($data['professional_status'] ?? null, ['inactive', 'terminated'], true)) {
            $this->notifyFutureAppointments($p);
        }

        return $p->refresh();
    }

    public function linkUser(HealthcareProfessional $p, ?User $user, User $actor): HealthcareProfessional
    {
        $p->forceFill(['user_id' => $user?->id, 'updated_by' => $actor->id])->save();
        $this->audit->success('healthcare_professionals.user_linked', $p, $this->meta($p));

        return $p->refresh();
    }

    public function meta(HealthcareProfessional $p): array
    {
        return ['professional_id' => $p->id, 'user_id' => $p->user_id, 'professional_type' => $p->professional_type, 'council' => $p->primary_council, 'status' => $p->professional_status];
    }

    private function notifyMissingCouncil(HealthcareProfessional $p): void
    {
        if (blank($p->primary_council) || blank($p->council_number)) {
            $this->notifications->notifyPermission('healthcare_professionals.update', ['title' => 'Profissional sem conselho preenchido', 'message' => $p->full_name, 'category' => 'administration', 'severity' => 'warning', 'metadata' => $this->meta($p)]);
        }
    }

    private function notifyFutureAppointments(HealthcareProfessional $p): void
    {
        if ($p->user_id && Schema::hasTable('medical_appointments') && MedicalAppointment::query()->where('professional_user_id', $p->user_id)->where('scheduled_at', '>', now())->open()->exists()) {
            $this->notifications->notifyPermission('medical_appointments.view', ['title' => 'Profissional desativado com agenda futura', 'message' => $p->full_name, 'category' => 'administration', 'severity' => 'warning', 'metadata' => $this->meta($p)]);
        }
    }
}
