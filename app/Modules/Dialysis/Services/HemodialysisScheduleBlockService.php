<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Dialysis\Models\HemodialysisScheduleBlock;
use Illuminate\Http\Request;

class HemodialysisScheduleBlockService
{
    public function __construct(private readonly AuditLogger $audit, private readonly NotificationService $notifications) {}

    public function save(array $data, User $actor, ?HemodialysisScheduleBlock $block = null, ?Request $request = null): HemodialysisScheduleBlock
    {
        $block ??= new HemodialysisScheduleBlock;
        $block->fill($data + ['unit_id' => (int) session('current_unit_id'), 'created_by' => $actor->id])->forceFill(['updated_by' => $actor->id])->save();
        $meta = ['unit_id' => $block->unit_id, 'room_id' => $block->room_id, 'station_id' => $block->station_id, 'machine_id' => $block->machine_id, 'shift_id' => $block->shift_id];
        $this->audit->info('hemodialysis_schedule.block_saved', $block, $meta, $request);
        $this->notifications->notifyPermission('hemodialysis_schedule_blocks.view', ['title' => 'Bloqueio operacional HD', 'message' => $block->title, 'category' => 'dialysis', 'severity' => 'warning', 'unit_id' => $block->unit_id, 'metadata' => $meta]);

        return $block->refresh();
    }
}
