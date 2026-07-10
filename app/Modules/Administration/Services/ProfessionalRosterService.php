<?php

namespace App\Modules\Administration\Services;

use App\Models\User;
use App\Modules\Administration\Enums\ProfessionalRosterStatus;
use App\Modules\Administration\Models\ProfessionalRoster;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Validation\ValidationException;

class ProfessionalRosterService
{
    public function __construct(private readonly AuditLogger $audit, private readonly NotificationService $notifications) {}

    public function create(array $d, User $a): ProfessionalRoster
    {
        $m = ProfessionalRoster::query()->create($d + ['status' => ProfessionalRosterStatus::Draft->value, 'created_by' => $a->id, 'updated_by' => $a->id]);
        $this->audit->success('professional_rosters.created', $m, $this->meta($m));

        return $m;
    }

    public function update(ProfessionalRoster $m, array $d, User $a): ProfessionalRoster
    {
        if ($m->status === ProfessionalRosterStatus::Published->value) {
            $this->audit->warning('professional_rosters.published_roster_changed', $m, $this->meta($m));
        }$m->fill($d + ['updated_by' => $a->id])->save();
        $this->audit->success('professional_rosters.updated', $m, $this->meta($m));

        return $m->refresh();
    }

    public function submit(ProfessionalRoster $m, User $a): ProfessionalRoster
    {
        return $this->status($m, ProfessionalRosterStatus::PendingApproval, $a);
    }

    public function approve(ProfessionalRoster $m, User $a): ProfessionalRoster
    {
        if ($m->status !== ProfessionalRosterStatus::PendingApproval->value) {
            throw ValidationException::withMessages(['status' => 'Somente escalas pendentes podem ser aprovadas.']);
        }

        return $this->status($m, ProfessionalRosterStatus::Approved, $a, ['approved_at' => now(), 'approved_by' => $a->id]);
    }

    public function publish(ProfessionalRoster $m, User $a): ProfessionalRoster
    {
        if ($m->status !== ProfessionalRosterStatus::Approved->value) {
            throw ValidationException::withMessages(['status' => 'Aprove a escala antes de publicar.']);
        }$m = $this->status($m, ProfessionalRosterStatus::Published, $a, ['published_at' => now(), 'published_by' => $a->id]);
        $this->notifications->notifyPermission('professional_rosters.view', ['title' => 'Escala publicada', 'message' => $m->name, 'category' => 'administration', 'severity' => 'info', 'unit_id' => $m->unit_id, 'metadata' => $this->meta($m)]);

        return $m;
    }

    public function archive(ProfessionalRoster $m, User $a): ProfessionalRoster
    {
        return $this->status($m, ProfessionalRosterStatus::Archived, $a);
    }

    private function status(ProfessionalRoster $m, ProfessionalRosterStatus $s, User $a, array $extra = []): ProfessionalRoster
    {
        $m->forceFill($extra + ['status' => $s->value, 'updated_by' => $a->id])->save();
        $this->audit->success('professional_rosters.'.$s->value, $m, $this->meta($m));

        return $m->refresh();
    }

    private function meta(ProfessionalRoster $m): array
    {
        return ['roster_id' => $m->id, 'unit_id' => $m->unit_id, 'status' => $m->status];
    }
}
