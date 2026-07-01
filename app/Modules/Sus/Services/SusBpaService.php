<?php

namespace App\Modules\Sus\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Sus\Enums\SusApacItemStatus;
use App\Modules\Sus\Enums\SusBpaStatus;
use App\Modules\Sus\Models\SusBpa;
use App\Modules\Sus\Models\SusCompetency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SusBpaService
{
    public function __construct(private readonly SusCompetencyService $competencies, private readonly AuditLogger $audit) {}

    public function generate(SusCompetency $competency, User $actor, ?Request $request = null): SusBpa
    {
        return DB::transaction(function () use ($competency, $request) {
            $this->competencies->assertOpen($competency);
            $bpa = SusBpa::query()->create(['unit_id' => $competency->unit_id, 'competency_id' => $competency->id, 'bpa_number' => 'BPA-'.$competency->reference.'-'.str_pad((string) ($competency->bpas()->count() + 1), 3, '0', STR_PAD_LEFT), 'status' => SusBpaStatus::Generated->value, 'generated_at' => now()]);
            $groups = DB::table('sus_apac_items')->join('sus_apacs', 'sus_apacs.id', '=', 'sus_apac_items.apac_id')->whereNull('sus_apac_items.deleted_at')->where('sus_apacs.competency_id', $competency->id)->where('sus_apac_items.status', SusApacItemStatus::Approved->value)->selectRaw('sus_apacs.patient_id,sus_apacs.procedure_code,sus_apacs.procedure_name,sum(sus_apac_items.quantity) quantity,sum(coalesce(sus_apac_items.amount,0)) amount,max(sus_apac_items.performed_at) performed_at')->groupBy('sus_apacs.patient_id', 'sus_apacs.procedure_code', 'sus_apacs.procedure_name')->get();
            foreach ($groups as $g) {
                $bpa->items()->create((array) $g + ['status' => SusApacItemStatus::Approved->value]);
            }$this->audit->info('sus.bpa_generated', $bpa, ['competency_id' => $competency->id, 'unit_id' => $competency->unit_id, 'items' => $bpa->items()->count()], $request);

            return $bpa->load('items');
        });
    }
}
