<?php

namespace App\Modules\Sus\Services;

use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Sus\Enums\SusApacItemStatus;
use App\Modules\Sus\Enums\SusApacStatus;
use App\Modules\Sus\Models\SusApac;
use App\Modules\Sus\Models\SusApacItem;
use App\Modules\Sus\Models\SusCompetency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SusApacService
{
    public function __construct(private readonly SusCompetencyService $competencies, private readonly AuditLogger $audit, private readonly NotificationService $notifications) {}

    public function create(Patient $patient, array $data, User $actor, ?Request $request = null): SusApac
    {
        $competency = SusCompetency::query()->findOrFail($data['competency_id']);
        $this->competencies->assertOpen($competency);
        if ($competency->unit_id !== null && (int) $competency->unit_id !== (int) $patient->unit_id) {
            throw ValidationException::withMessages(['patient_id' => 'Paciente e competência devem pertencer à mesma unidade.']);
        }$apac = SusApac::query()->create($data + ['unit_id' => $patient->unit_id, 'patient_id' => $patient->id, 'status' => $data['status'] ?? SusApacStatus::Active->value, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->info('sus.apac_created', $apac, $this->meta($apac), $request);

        return $apac;
    }

    public function update(SusApac $apac, array $data, User $actor, ?Request $request = null): SusApac
    {
        $this->competencies->assertOpen($apac->competency);
        $apac->fill($data + ['updated_by' => $actor->id])->save();
        $this->audit->info('sus.apac_updated', $apac, $this->meta($apac), $request);

        return $apac->refresh();
    }

    public function linkSession(SusApac $apac, HemodialysisSession $session, ?float $amount = null, ?Request $request = null): SusApacItem
    {
        return DB::transaction(function () use ($apac, $session, $amount, $request) {
            $this->competencies->assertOpen($apac->competency);
            if ($session->status !== HemodialysisSessionStatus::Completed->value) {
                throw ValidationException::withMessages(['hemodialysis_session_id' => 'Somente sessão HD concluída pode alimentar produção SUS.']);
            }if ((int) $session->patient_id !== (int) $apac->patient_id || (int) $session->unit_id !== (int) $apac->unit_id) {
                throw ValidationException::withMessages(['hemodialysis_session_id' => 'Sessão deve pertencer ao paciente e unidade da APAC.']);
            }if (! $apac->isValidOn($session->session_date)) {
                throw ValidationException::withMessages(['apac_id' => 'APAC expirada, esgotada ou inativa não pode faturar sessão.']);
            }$item = SusApacItem::query()->firstOrCreate(['apac_id' => $apac->id, 'hemodialysis_session_id' => $session->id], ['performed_at' => $session->ended_at ?? $session->session_date, 'procedure_code' => $apac->procedure_code, 'quantity' => 1, 'amount' => $amount, 'status' => SusApacItemStatus::Approved->value, 'metadata' => ['patient_id' => $session->patient_id, 'unit_id' => $session->unit_id]]);
            if ($item->wasRecentlyCreated) {
                $performed = $apac->items()->count();
                $apac->forceFill(['performed_sessions' => $performed, 'status' => $apac->approved_sessions !== null && $performed >= $apac->approved_sessions ? SusApacStatus::Completed->value : SusApacStatus::PartiallyUsed->value])->save();
                $this->audit->info('sus.apac_session_linked', $item, $this->meta($apac) + ['session_id' => $session->id, 'amount' => $amount], $request);
            }

            return $item;
        });
    }

    public function captureCompletedSession(HemodialysisSession $session): ?SusApacItem
    {
        $apac = SusApac::query()->where('patient_id', $session->patient_id)->where('unit_id', $session->unit_id)->whereIn('status', [SusApacStatus::Active->value, SusApacStatus::PartiallyUsed->value])->whereDate('start_date', '<=', $session->session_date)->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $session->session_date))->latest('start_date')->first();
        if (! $apac) {
            $meta = ['session_id' => $session->id, 'patient_id' => $session->patient_id, 'unit_id' => $session->unit_id];
            $this->audit->warning('sus.session_without_valid_apac', $session, $meta);
            $this->notifications->notifyPermission('sus_apacs.view', ['title' => 'Sessão HD sem APAC válida', 'message' => $session->patient->display_name.' - '.$session->session_number, 'category' => 'financial', 'severity' => 'warning', 'unit_id' => $session->unit_id, 'metadata' => $meta]);

            return null;
        }try {
            return $this->linkSession($apac, $session);
        } catch (ValidationException $e) {
            $this->audit->warning('sus.session_apac_link_blocked', $session, ['session_id' => $session->id, 'apac_id' => $apac->id, 'unit_id' => $session->unit_id, 'reason' => $e->getMessage()]);

            return null;
        }
    }

    private function meta(SusApac $a): array
    {
        return ['apac_id' => $a->id, 'competency_id' => $a->competency_id, 'patient_id' => $a->patient_id, 'procedure_code' => $a->procedure_code, 'unit_id' => $a->unit_id];
    }
}
