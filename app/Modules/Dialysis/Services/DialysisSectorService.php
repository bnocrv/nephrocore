<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Dialysis\Models\DialysisSector;
use Illuminate\Http\Request;

class DialysisSectorService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $data, User $actor, ?Request $request = null): DialysisSector
    {
        $sector = DialysisSector::query()->create($data + ['unit_id' => session('current_unit_id'), 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->success('dialysis_sector.created', $sector, ['unit_id' => $sector->unit_id, 'sector_id' => $sector->id], $request);

        return $sector->refresh();
    }

    public function update(DialysisSector $sector, array $data, User $actor, ?Request $request = null): DialysisSector
    {
        $old = $sector->only(array_keys($data));
        $sector->fill($data + ['updated_by' => $actor->id])->save();
        $this->audit->log(['event' => 'dialysis_sector.updated', 'auditable' => $sector, 'old_values' => $old, 'new_values' => $sector->only(array_keys($data)), 'metadata' => ['unit_id' => $sector->unit_id, 'sector_id' => $sector->id], 'request' => $request]);

        return $sector->refresh();
    }
}
