<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Models\ProfessionalRosterShift;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class ProfessionalRosterConflictService
{
    public function validate(HealthcareProfessional $p, int $unitId, Carbon $start, Carbon $end, ?int $ignore = null): void
    {
        if (! $p->active || $p->professional_status !== 'active') {
            throw ValidationException::withMessages(['professional_id' => 'Profissional inativo ou suspenso não pode ser escalado.']);
        }if (! $p->activeAssignmentFor($unitId)) {
            throw ValidationException::withMessages(['professional_id' => 'Profissional sem vínculo ativo com a unidade.']);
        }if (ProfessionalRosterShift::query()->active()->where('professional_id', $p->id)->when($ignore, fn ($q) => $q->whereKeyNot($ignore))->where('starts_at', '<', $end)->where('ends_at', '>', $start)->exists()) {
            throw ValidationException::withMessages(['starts_at' => 'Profissional já possui plantão sobreposto.']);
        }
    }

    public function hasPublishedShift(int $professionalId, Carbon $start, Carbon $end): bool
    {
        return ProfessionalRosterShift::query()->published()->active()->where('professional_id', $professionalId)->where('starts_at', '<', $end)->where('ends_at', '>', $start)->exists();
    }
}
