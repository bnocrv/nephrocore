<?php

namespace App\Modules\NursingSAE\NANDA\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\NursingSAE\Models\NursingDiagnosis;
use App\Modules\NursingSAE\NANDA\Models\NandaDiagnosis;
use Illuminate\Validation\ValidationException;

class NandaDiagnosisLinkService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function link(NursingDiagnosis $diagnosis, NandaDiagnosis $nanda, array $indicatorIds, User $user, ?float $score = null): NursingDiagnosis
    {
        $valid = $nanda->indicators()->whereIn('id', $indicatorIds)->pluck('id')->all();
        if (count($valid) !== count($indicatorIds)) {
            throw ValidationException::withMessages(['selected_indicators' => 'Indicadores selecionados não pertencem ao diagnóstico NANDA.']);
        } $diagnosis->forceFill(['nanda_diagnosis_id' => $nanda->id, 'nanda_code' => $nanda->code, 'nanda_title' => $nanda->title, 'diagnostic_type' => $nanda->diagnostic_type, 'selected_nanda_indicators_json' => $valid, 'diagnosis_code' => $diagnosis->diagnosis_code ?: $nanda->code, 'title' => $diagnosis->title ?: $nanda->title])->save();
        $diagnosis->nandaLink()->updateOrCreate(['nursing_diagnosis_id' => $diagnosis->id], ['nanda_diagnosis_id' => $nanda->id, 'selected_indicators_json' => $valid, 'confidence_score' => $score, 'linked_by' => $user->id, 'linked_at' => now()]);
        $this->audit->success('nursing_sae.nanda_linked', $diagnosis, ['nanda_code' => $nanda->code]);

        return $diagnosis->refresh();
    }

    public function unlink(NursingDiagnosis $diagnosis, User $user): NursingDiagnosis
    {
        $code = $diagnosis->nanda_code;
        $diagnosis->nandaLink()?->delete();
        $diagnosis->forceFill(['nanda_diagnosis_id' => null, 'nanda_code' => null, 'nanda_title' => null, 'diagnostic_type' => null, 'selected_nanda_indicators_json' => null])->save();
        $this->audit->warning('nursing_sae.nanda_unlinked', $diagnosis, ['nanda_code' => $code, 'user_id' => $user->id]);

        return $diagnosis->refresh();
    }
}
