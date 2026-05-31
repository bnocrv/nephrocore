<?php

namespace App\Modules\Sus\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Sus\Enums\SusCompetencyStatus;
use App\Modules\Sus\Models\SusCompetency;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SusCompetencyService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function open(array $data, User $actor, ?Request $request = null): SusCompetency
    {
        $unitId = session('current_unit_id') ?? $data['unit_id'] ?? null;
        $exists = SusCompetency::query()->where('unit_id', $unitId)->where('month', $data['month'])->where('year', $data['year'])->exists();

        if ($exists) {
            throw ValidationException::withMessages(['reference' => 'Já existe competência SUS para o período nesta unidade.']);
        }

        $competency = SusCompetency::query()->create(array_merge($data, [
            'unit_id' => $unitId,
            'status' => SusCompetencyStatus::Open->value,
            'opened_at' => now(),
        ]));
        $this->audit->info('sus.competency_opened', $competency, $this->meta($competency), $request);

        return $competency;
    }

    public function close(SusCompetency $competency, User $actor, ?Request $request = null): SusCompetency
    {
        $this->assertCurrentUnit($competency);

        if (! $competency->isOpen()) {
            throw ValidationException::withMessages(['status' => 'Somente competência aberta pode ser fechada.']);
        }

        $competency->forceFill(['status' => SusCompetencyStatus::Closed->value, 'closed_at' => now(), 'closed_by' => $actor->id])->save();
        $this->audit->info('sus.competency_closed', $competency, $this->meta($competency), $request);

        return $competency->refresh();
    }

    public function assertOpen(SusCompetency $competency): void
    {
        $this->assertCurrentUnit($competency);

        if (! $competency->isOpen()) {
            throw ValidationException::withMessages(['competency_id' => 'Competência fechada não aceita novas produções.']);
        }
    }

    private function assertCurrentUnit(SusCompetency $competency): void
    {
        if ($competency->unit_id && session('current_unit_id') && (int) $competency->unit_id !== (int) session('current_unit_id')) {
            throw ValidationException::withMessages(['unit_id' => 'Competência não pertence à unidade ativa.']);
        }
    }

    private function meta(SusCompetency $competency): array
    {
        return ['competency_id' => $competency->id, 'unit_id' => $competency->unit_id, 'reference' => $competency->reference];
    }
}
