<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Clinical\Services\PatientTimelineService;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Dialysis\Enums\HemodialysisScheduleRecurrenceType;
use App\Modules\Dialysis\Enums\HemodialysisScheduleStatus;
use App\Modules\Dialysis\Models\DialysisPrescription;
use App\Modules\Dialysis\Models\HemodialysisScheduleTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HemodialysisScheduleTemplateService
{
    public function __construct(private readonly AuditLogger $audit, private readonly PatientTimelineService $timeline, private readonly HemodialysisScheduleSlotService $slots) {}

    public function create(array $data, User $actor, ?Request $request = null): HemodialysisScheduleTemplate
    {
        return DB::transaction(function () use ($data, $actor, $request) {
            $data['dialysis_prescription_id'] ??= DialysisPrescription::query()->where('patient_id', $data['patient_id'])->current()->active()->value('id');
            $template = HemodialysisScheduleTemplate::query()->create($data + ['unit_id' => (int) session('current_unit_id'), 'status' => HemodialysisScheduleStatus::Active->value, 'recurrence_type' => HemodialysisScheduleRecurrenceType::Weekly->value, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
            $this->syncSlots($template, $data['slots'] ?? [], $actor);
            $meta = ['patient_id' => $template->patient_id, 'template_id' => $template->id, 'unit_id' => $template->unit_id];
            $this->audit->info('hemodialysis_schedule_template.created', $template, $meta, $request);
            $this->timeline->automatic($template->patient, ['event_type' => 'dialysis_preparation', 'category' => 'medical_record', 'title' => 'Agenda fixa HD criada', 'summary' => 'Escala operacional recorrente cadastrada.', 'severity' => 'info', 'visibility' => 'restricted', 'metadata' => $meta], $actor, $template, $request);

            return $template->refresh();
        });
    }

    public function update(HemodialysisScheduleTemplate $template, array $data, User $actor, ?Request $request = null): HemodialysisScheduleTemplate
    {
        return DB::transaction(function () use ($template, $data, $actor, $request) {
            $template->fill($data)->forceFill(['updated_by' => $actor->id])->save();
            $template->slots()->delete();
            $this->syncSlots($template, $data['slots'] ?? [], $actor);
            $this->audit->info('hemodialysis_schedule_template.updated', $template, ['patient_id' => $template->patient_id, 'template_id' => $template->id, 'unit_id' => $template->unit_id], $request);

            return $template->refresh();
        });
    }

    private function syncSlots(HemodialysisScheduleTemplate $template, array $slots, User $actor): void
    {
        foreach ($slots as $slot) {
            $this->slots->create($slot + ['template_id' => $template->id, 'patient_id' => $template->patient_id], $actor);
        }
    }
}
