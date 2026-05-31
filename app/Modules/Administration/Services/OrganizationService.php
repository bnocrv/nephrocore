<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Models\Organization;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrganizationService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function create(array $data, Request $request): Organization
    {
        $organization = Organization::query()->create($data + [
            'uuid' => (string) Str::uuid(),
            'created_by' => $request->user()?->id,
            'updated_by' => $request->user()?->id,
        ]);

        $this->auditLogger->success('multiunit.organization_created', $organization, ['organization_id' => $organization->id], $request);

        return $organization;
    }

    public function update(Organization $organization, array $data, Request $request): Organization
    {
        $old = $organization->only(array_keys($data));
        $organization->fill($data + ['updated_by' => $request->user()?->id])->save();
        $this->auditLogger->forModel($organization, 'multiunit.organization_updated', $old, $organization->fresh()->only(array_keys($old)), $request);

        return $organization;
    }

    public function setActive(Organization $organization, bool $active, Request $request): Organization
    {
        return $this->update($organization, ['active' => $active], $request);
    }

    public function primary(): ?Organization
    {
        return Organization::query()->active()->oldest()->first();
    }
}
