<?php

namespace App\Modules\NursingSAE\NOC\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\NursingSAE\NOC\Models\NursingOutcome;
use Illuminate\Support\Facades\DB;

class NursingOutcomeService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $data, ?User $user = null): NursingOutcome
    {
        return DB::transaction(function () use ($data, $user): NursingOutcome {
            $indicators = $data['indicators'] ?? [];
            unset($data['indicators']);

            $outcome = NursingOutcome::query()->create($data);

            foreach ($indicators as $indicator) {
                $outcome->indicators()->create($indicator);
            }

            $this->audit->success('nursing_sae.noc_outcome_created', $outcome, ['user_id' => $user?->id]);

            return $outcome->load('indicators');
        });
    }

    public function update(NursingOutcome $outcome, array $data, ?User $user = null): NursingOutcome
    {
        $old = $outcome->only(array_keys($data));
        $outcome->fill($data)->save();

        $this->audit->forModel($outcome, 'nursing_sae.noc_outcome_updated', $old, $outcome->only(array_keys($data)));

        return $outcome->refresh();
    }

    public function addIndicator(NursingOutcome $outcome, array $data, ?User $user = null)
    {
        $indicator = $outcome->indicators()->create($data);
        $this->audit->success('nursing_sae.noc_indicator_created', $indicator, ['outcome_id' => $outcome->id, 'user_id' => $user?->id]);

        return $indicator;
    }
}
