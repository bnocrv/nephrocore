<?php

namespace App\Modules\Administration\Services;

use App\Models\User;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Models\ProfessionalRosterShift;
use App\Modules\Administration\Models\ProfessionalShiftSwapRequest;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProfessionalShiftSwapService
{
    public function __construct(private readonly ProfessionalRosterConflictService $conflicts, private readonly AuditLogger $audit, private readonly NotificationService $notifications) {}

    public function request(ProfessionalRosterShift $s, array $d, User $a): ProfessionalShiftSwapRequest
    {
        $requester = $d['requester_professional_id'] ?? $a->healthcareProfessional?->id;
        if ((int) $requester !== (int) $s->professional_id) {
            throw ValidationException::withMessages(['requester_professional_id' => 'Solicitante deve ser responsável pelo plantão original.']);
        }$m = ProfessionalShiftSwapRequest::query()->create($d + ['unit_id' => $s->unit_id, 'original_shift_id' => $s->id, 'requester_professional_id' => $requester, 'status' => 'requested']);
        $this->audit->success('professional_rosters.swap_requested', $m, $this->meta($m));
        $this->notify($m, 'Troca de plantão solicitada');

        return $m;
    }

    public function approve(ProfessionalShiftSwapRequest $m, User $a, ?string $notes = null): ProfessionalShiftSwapRequest
    {
        return DB::transaction(function () use ($m, $a, $notes) {
            if ($m->status !== 'requested' || ! $m->substitute_professional_id) {
                throw ValidationException::withMessages(['status' => 'Troca pendente exige substituto definido.']);
            }$sub = HealthcareProfessional::query()->findOrFail($m->substitute_professional_id);
            $s = $m->originalShift;
            $this->conflicts->validate($sub, (int) $s->unit_id, $s->starts_at, $s->ends_at, $s->id);
            $s->forceFill(['professional_id' => $sub->id, 'coverage_type' => 'replacement', 'status' => 'swapped', 'updated_by' => $a->id])->save();
            $m->forceFill(['status' => 'approved', 'approved_at' => now(), 'approved_by' => $a->id, 'approver_notes' => $notes])->save();
            $this->audit->success('professional_rosters.swap_approved', $m, $this->meta($m));
            $this->notify($m, 'Troca de plantão aprovada');

            return $m->refresh();
        });
    }

    public function reject(ProfessionalShiftSwapRequest $m, User $a, ?string $notes = null): ProfessionalShiftSwapRequest
    {
        $m->forceFill(['status' => 'rejected', 'rejected_at' => now(), 'rejected_by' => $a->id, 'approver_notes' => $notes])->save();
        $this->audit->warning('professional_rosters.swap_rejected', $m, $this->meta($m));
        $this->notify($m, 'Troca de plantão rejeitada');

        return $m->refresh();
    }

    public function cancel(ProfessionalShiftSwapRequest $m, User $a): ProfessionalShiftSwapRequest
    {
        $m->forceFill(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => $a->id])->save();
        $this->audit->warning('professional_rosters.swap_cancelled', $m, $this->meta($m));

        return $m->refresh();
    }

    private function notify($m, string $title): void
    {
        $this->notifications->notifyPermission('professional_shift_swaps.view', ['title' => $title, 'message' => $m->requesterProfessional->full_name, 'category' => 'administration', 'severity' => 'info', 'unit_id' => $m->unit_id, 'metadata' => $this->meta($m)]);
    }

    private function meta($m): array
    {
        return ['shift_id' => $m->original_shift_id, 'professional_id' => $m->requester_professional_id, 'unit_id' => $m->unit_id, 'status' => $m->status];
    }
}
