<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Models\Clinic;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ClinicService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function create(array $data, Request $request): Clinic
    {
        $clinic = Clinic::query()->create($data + [
            'uuid' => (string) Str::uuid(),
            'created_by' => $request->user()?->id,
            'updated_by' => $request->user()?->id,
        ]);

        $this->auditLogger->success('multiunit.clinic_created', $clinic, ['organization_id' => $clinic->organization_id, 'clinic_id' => $clinic->id], $request);

        return $clinic;
    }

    public function update(Clinic $clinic, array $data, Request $request): Clinic
    {
        $old = $clinic->only(array_keys($data));
        $clinic->fill($data + ['updated_by' => $request->user()?->id])->save();
        $this->auditLogger->forModel($clinic, 'multiunit.clinic_updated', $old, $clinic->fresh()->only(array_keys($old)), $request);

        return $clinic;
    }

    public function setActive(Clinic $clinic, bool $active, Request $request): Clinic
    {
        return $this->update($clinic, ['active' => $active], $request);
    }

    public function listByOrganization(int $organizationId)
    {
        return Clinic::query()->active()->byOrganization($organizationId)->orderBy('trade_name')->get();
    }
}
