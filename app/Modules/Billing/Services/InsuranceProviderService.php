<?php

namespace App\Modules\Billing\Services;

use App\Models\User;
use App\Modules\Billing\Models\InsuranceProvider;
use App\Modules\Compliance\Services\AuditLogger;

class InsuranceProviderService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function create(array $data, User $actor): InsuranceProvider
    {
        $provider = InsuranceProvider::query()->create($data + ['created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->auditLogger->success('insurance.provider_created', $provider, ['provider_id' => $provider->id, 'unit_id' => $provider->unit_id]);

        return $provider;
    }

    public function update(InsuranceProvider $provider, array $data, User $actor): InsuranceProvider
    {
        $old = $provider->only(array_keys($data));
        $provider->fill($data + ['updated_by' => $actor->id])->save();
        $this->auditLogger->forModel($provider, 'insurance.provider_updated', $old, $provider->fresh()->only(array_keys($old)));

        return $provider->refresh();
    }

    public function setActive(InsuranceProvider $provider, bool $active, User $actor): InsuranceProvider
    {
        $provider->forceFill(['active' => $active, 'updated_by' => $actor->id])->save();
        $this->auditLogger->success($active ? 'insurance.provider_activated' : 'insurance.provider_deactivated', $provider, ['provider_id' => $provider->id]);

        return $provider->refresh();
    }
}
