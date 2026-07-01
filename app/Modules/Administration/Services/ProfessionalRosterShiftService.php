<?php

namespace App\Modules\Administration\Services;

use App\Models\User;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Models\ProfessionalRoster;
use App\Modules\Administration\Models\ProfessionalRosterShift;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Scheduling\Enums\SchedulingContextType;
use App\Modules\Scheduling\Services\SchedulingEngineService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class ProfessionalRosterShiftService
{
    public function __construct(private readonly ProfessionalRosterConflictService $conflicts, private readonly AuditLogger $audit, private readonly NotificationService $notifications, private readonly SchedulingEngineService $schedulingEngine) {}

    public function create(ProfessionalRoster $r, array $d, User $a): ProfessionalRosterShift
    {
        $d = $this->normalize($d);
        $p = HealthcareProfessional::query()->findOrFail($d['professional_id']);
        $this->validate($r, $p, $d, null, $a);
        $m = $r->shifts()->create($d + ['unit_id' => $r->unit_id, 'created_by' => $a->id, 'updated_by' => $a->id]);
        $this->audit->success('professional_rosters.shift_created', $m, $this->meta($m));
        $this->notifications->notifyPermission('professional_rosters.view', ['title' => 'Plantão atribuído', 'message' => $p->full_name.' · '.$m->starts_at->format('d/m H:i'), 'category' => 'administration', 'severity' => 'info', 'unit_id' => $m->unit_id, 'metadata' => $this->meta($m)]);

        return $m;
    }

    public function update(ProfessionalRosterShift $m, array $d, User $a): ProfessionalRosterShift
    {
        $d = $this->normalize($d + $m->toArray());
        $p = HealthcareProfessional::query()->findOrFail($d['professional_id']);
        $this->validate($m->roster, $p, $d, $m->id, $a);
        if ($m->roster->status === 'published') {
            $this->audit->warning('professional_rosters.published_shift_changed', $m, $this->meta($m));
        }$m->fill($d + ['updated_by' => $a->id])->save();
        $this->audit->success('professional_rosters.shift_updated', $m, $this->meta($m));

        return $m->refresh();
    }

    public function cancel(ProfessionalRosterShift $m, User $a): ProfessionalRosterShift
    {
        $m->forceFill(['status' => 'cancelled', 'updated_by' => $a->id])->save();
        $this->audit->warning('professional_rosters.shift_cancelled', $m, $this->meta($m));

        return $m->refresh();
    }

    private function validate(ProfessionalRoster $r, HealthcareProfessional $p, array $d, ?int $ignore = null, ?User $actor = null): void
    {
        if ((int) $r->unit_id !== (int) ($d['unit_id'] ?? $r->unit_id)) {
            throw ValidationException::withMessages(['unit_id' => 'Plantão deve pertencer à unidade da escala.']);
        }if (isset($d['professional_type']) && $d['professional_type'] !== $p->professional_type) {
            throw ValidationException::withMessages(['professional_id' => 'Tipo profissional incompatível com o plantão.']);
        }$this->schedulingEngine->assertAllows(SchedulingContextType::ProfessionalRoster->value, ['unit_id' => (int) $r->unit_id, 'professional_id' => $p->id, 'starts_at' => Carbon::parse($d['starts_at']), 'ends_at' => Carbon::parse($d['ends_at']), 'ignore_shift_id' => $ignore], $actor);
        $this->conflicts->validate($p, (int) $r->unit_id, Carbon::parse($d['starts_at']), Carbon::parse($d['ends_at']), $ignore);
    }

    private function normalize(array $d): array
    {
        $d['starts_at'] = Carbon::parse($d['starts_at']);
        $d['ends_at'] = Carbon::parse($d['ends_at']);
        $d['shift_date'] = $d['shift_date'] ?? $d['starts_at']->toDateString();

        return $d;
    }

    private function meta(ProfessionalRosterShift $m): array
    {
        return ['roster_id' => $m->roster_id, 'shift_id' => $m->id, 'professional_id' => $m->professional_id, 'unit_id' => $m->unit_id, 'status' => $m->status];
    }
}
