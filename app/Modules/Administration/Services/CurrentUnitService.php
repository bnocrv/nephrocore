<?php

namespace App\Modules\Administration\Services;

use App\Models\User;
use App\Modules\Administration\Models\Unit;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class CurrentUnitService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function current(?User $user = null): ?Unit
    {
        $user ??= auth()->user();
        $unitId = session('current_unit_id');

        if (! $this->multiunitTablesReady()) {
            return null;
        }

        if ($user && $unitId && $this->userCanAccess($user, (int) $unitId)) {
            return Unit::query()->with('clinic.organization')->find($unitId);
        }

        return $user ? $this->fallback($user) : null;
    }

    public function fallback(User $user): ?Unit
    {
        if (! $this->multiunitTablesReady()) {
            return null;
        }

        $unit = $user->defaultUnit();

        if ($unit) {
            session(['current_unit_id' => $unit->id]);
        }

        return $unit;
    }

    public function switch(User $user, Unit $unit, Request $request): void
    {
        abort_unless($this->userCanAccess($user, $unit->id), 403, 'Usuário sem vínculo ativo com esta unidade.');

        session(['current_unit_id' => $unit->id]);

        $this->auditLogger->success('multiunit.current_unit_switched', $unit, [
            'organization_id' => $unit->organization_id,
            'clinic_id' => $unit->clinic_id,
            'unit_id' => $unit->id,
        ], $request);

        app(NotificationService::class)->notifyUser($user, [
            'title' => 'Unidade ativa alterada',
            'message' => "Seu contexto operacional foi alterado para {$unit->name}.",
            'category' => 'system',
            'severity' => 'info',
            'unit_id' => $unit->id,
            'metadata' => ['unit_id' => $unit->id, 'clinic_id' => $unit->clinic_id],
        ]);
    }

    public function userCanAccess(User $user, int $unitId): bool
    {
        if (! $this->multiunitTablesReady()) {
            return false;
        }

        if ($user->isMaster()) {
            return Unit::query()->whereKey($unitId)->where('active', true)->exists();
        }

        return $user->activeUnits()->where('units.id', $unitId)->exists();
    }

    private function multiunitTablesReady(): bool
    {
        try {
            return Schema::hasTable('units')
                && Schema::hasTable('unit_user')
                && Schema::hasColumn('units', 'active')
                && Schema::hasColumn('units', 'deleted_at');
        } catch (\Throwable) {
            return false;
        }
    }
}
