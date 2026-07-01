<?php

namespace App\Modules\Administration\Services;

use App\Models\User;
use App\Modules\Administration\Models\ProfessionalRosterShift;
use App\Modules\Administration\Models\ProfessionalShiftAttendanceRecord;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Carbon\Carbon;

class ProfessionalShiftAttendanceService
{
    public function __construct(private readonly AuditLogger $audit, private readonly NotificationService $notifications) {}

    public function checkIn(ProfessionalRosterShift $s, User $a, ?Carbon $at = null): ProfessionalShiftAttendanceRecord
    {
        $at ??= now();
        $r = $this->record($s, $a);
        $delay = max(0, (int) $s->starts_at->diffInMinutes($at, false));
        $r->forceFill(['status' => $delay > 0 ? 'late' : 'present', 'checked_in_at' => $at, 'delay_minutes' => $delay, 'recorded_by' => $a->id])->save();
        $this->audit->success('professional_rosters.attendance_check_in', $r, $this->meta($r));

        return $r->refresh();
    }

    public function checkOut(ProfessionalRosterShift $s, User $a, ?Carbon $at = null): ProfessionalShiftAttendanceRecord
    {
        $at ??= now();
        $r = $this->record($s, $a);
        $r->forceFill(['status' => 'completed', 'checked_out_at' => $at, 'worked_minutes' => $r->checked_in_at ? max(0, (int) $r->checked_in_at->diffInMinutes($at)) : 0, 'recorded_by' => $a->id])->save();
        $s->forceFill(['status' => 'completed', 'updated_by' => $a->id])->save();
        $this->audit->success('professional_rosters.attendance_check_out', $r, $this->meta($r));

        return $r->refresh();
    }

    public function absence(ProfessionalRosterShift $s, User $a, ?string $reason = null): ProfessionalShiftAttendanceRecord
    {
        $r = $this->record($s, $a);
        $r->forceFill(['status' => $reason ? 'justified_absence' : 'absent', 'absence_reason' => $reason, 'recorded_by' => $a->id])->save();
        $s->forceFill(['status' => 'missed', 'updated_by' => $a->id])->save();
        $this->audit->warning('professional_rosters.attendance_absence', $r, $this->meta($r));
        $this->notifications->notifyPermission('professional_shift_attendance.manage', ['title' => 'Falta em plantão registrada', 'message' => $s->professional->full_name, 'category' => 'administration', 'severity' => 'warning', 'unit_id' => $s->unit_id, 'metadata' => $this->meta($r)]);

        return $r->refresh();
    }

    private function record(ProfessionalRosterShift $s, User $a): ProfessionalShiftAttendanceRecord
    {
        return ProfessionalShiftAttendanceRecord::query()->firstOrCreate(['roster_shift_id' => $s->id], ['unit_id' => $s->unit_id, 'professional_id' => $s->professional_id, 'status' => 'expected', 'expected_start_at' => $s->starts_at, 'expected_end_at' => $s->ends_at, 'recorded_by' => $a->id]);
    }

    private function meta($r): array
    {
        return ['shift_id' => $r->roster_shift_id, 'professional_id' => $r->professional_id, 'unit_id' => $r->unit_id, 'status' => $r->status];
    }
}
