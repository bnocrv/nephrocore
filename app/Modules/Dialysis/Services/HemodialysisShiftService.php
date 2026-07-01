<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Dialysis\Models\HemodialysisShift;
use Illuminate\Http\Request;

class HemodialysisShiftService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function save(array $data, User $actor, ?HemodialysisShift $shift = null, ?Request $request = null): HemodialysisShift
    {
        $shift ??= new HemodialysisShift;
        $shift->fill($data + ['unit_id' => (int) session('current_unit_id'), 'created_by' => $actor->id])->forceFill(['updated_by' => $actor->id])->save();
        $this->audit->info($shift->wasRecentlyCreated ? 'hemodialysis_shift.created' : 'hemodialysis_shift.updated', $shift, ['unit_id' => $shift->unit_id, 'shift_id' => $shift->id], $request);

        return $shift->refresh();
    }
}
