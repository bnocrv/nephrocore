<?php

namespace App\Modules\Sus\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Sus\Enums\SusApacItemStatus;
use App\Modules\Sus\Enums\SusBillingStatus;
use App\Modules\Sus\Enums\SusBillingType;
use App\Modules\Sus\Models\SusApacItem;
use App\Modules\Sus\Models\SusBilling;
use App\Modules\Sus\Models\SusCompetency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SusBillingService
{
    public function __construct(private readonly SusCompetencyService $competencies, private readonly SusBillingValidationService $validation, private readonly SusExportService $exporter, private readonly AuditLogger $audit) {}

    public function generate(SusCompetency $competency, SusBillingType $type, User $actor, ?Request $request = null): SusBilling
    {
        return DB::transaction(function () use ($competency, $type, $request) {
            $this->competencies->assertOpen($competency);
            $billing = SusBilling::query()->create(['unit_id' => $competency->unit_id, 'competency_id' => $competency->id, 'billing_type' => $type->value, 'status' => SusBillingStatus::Draft->value]);
            $items = DB::table('sus_apac_items')->join('sus_apacs', 'sus_apacs.id', '=', 'sus_apac_items.apac_id')->whereNull('sus_apac_items.deleted_at')->where('sus_apacs.competency_id', $competency->id)->where('sus_apac_items.status', SusApacItemStatus::Approved->value)->select('sus_apac_items.*', 'sus_apacs.patient_id')->get();
            foreach ($items as $item) {
                $billing->items()->create(['patient_id' => $item->patient_id, 'reference_type' => SusApacItem::class, 'reference_id' => $item->id, 'procedure_code' => $item->procedure_code, 'quantity' => $item->quantity, 'amount' => $item->amount, 'status' => SusApacItemStatus::Pending->value, 'metadata' => ['session_id' => $item->hemodialysis_session_id]]);
            }$this->recalculate($billing);
            $this->audit->info('sus.billing_generated', $billing, $this->meta($billing), $request);

            return $billing->load('items');
        });
    }

    public function validate(SusBilling $billing, User $actor, ?Request $request = null): SusBilling
    {
        $billing->forceFill(['status' => SusBillingStatus::Processing->value])->save();
        $result = $this->validation->validate($billing);
        $billing->forceFill(['status' => SusBillingStatus::Validated->value, 'processed_at' => now(), 'processed_by' => $actor->id, 'metadata' => array_merge($billing->metadata ?? [], ['validation' => $result])])->save();
        $this->recalculate($billing);
        $this->audit->info('sus.billing_validated', $billing, $this->meta($billing) + $result, $request);

        return $billing->refresh();
    }

    public function export(SusBilling $billing, User $actor, ?Request $request = null): string
    {
        return $this->exporter->export($billing, $actor, $request);
    }

    private function recalculate(SusBilling $billing): void
    {
        $billing->forceFill(['total_items' => $billing->items()->count(), 'total_amount' => $billing->items()->sum(DB::raw('coalesce(amount,0) * quantity'))])->save();
    }

    private function meta(SusBilling $b): array
    {
        return ['billing_id' => $b->id, 'competency_id' => $b->competency_id, 'unit_id' => $b->unit_id, 'amount' => $b->total_amount, 'total_items' => $b->total_items];
    }
}
