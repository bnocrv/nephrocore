<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Models\ExamRequestItem;
use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Models\MedicalSoapNote;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientDocument;
use App\Modules\Clinical\Models\PatientTimelineEvent;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class PatientTimelineInsightService
{
    public function forPatient(Patient $patient, User $user): array
    {
        $query = PatientTimelineEvent::query()
            ->where('patient_id', $patient->id)
            ->forCurrentUnit()
            ->when(! $user->hasPermission('patient_timeline.view_confidential'), fn ($query) => $query->where('visibility', '!=', 'confidential'))
            ->when(! $user->hasPermission('patient_timeline.view_restricted'), fn ($query) => $query->whereNotIn('visibility', ['restricted', 'confidential']));

        return [
            'cards' => collect([
                ['label' => 'Críticos', 'value' => (clone $query)->critical()->count(), 'tone' => 'red', 'icon' => 'alert-triangle'],
                ['label' => 'Exigem atenção', 'value' => (clone $query)->requiresAttention()->count(), 'tone' => 'amber', 'icon' => 'bell'],
                ['label' => 'Sem revisão', 'value' => (clone $query)->unreviewed()->count(), 'tone' => 'blue', 'icon' => 'check-circle'],
                ['label' => 'Liberados ao portal', 'value' => (clone $query)->patientVisible()->count(), 'tone' => 'emerald', 'icon' => 'globe-2'],
            ]),
            'recent' => (clone $query)->latestFirst()->limit(5)->get(),
            'attention' => (clone $query)->requiresAttention()->latestFirst()->limit(5)->get(),
            'critical_unreviewed' => (clone $query)->critical()->unreviewed()->latestFirst()->limit(5)->get(),
            'milestones' => $this->milestones($query),
            'module_counts' => $this->moduleCounts($patient),
        ];
    }

    private function milestones($query): Collection
    {
        return (clone $query)
            ->where(fn ($query) => $query->where('is_pinned', true)->orWhere('is_important', true)->orWhere('severity', 'critical'))
            ->latestFirst()
            ->limit(6)
            ->get();
    }

    private function moduleCounts(Patient $patient): Collection
    {
        return collect([
            ['label' => 'Documentos recentes', 'value' => $this->count('patient_documents', fn () => PatientDocument::query()->where('patient_id', $patient->id)->forCurrentUnit()->where('updated_at', '>=', now()->subDays(30))->count())],
            ['label' => 'Resultados críticos', 'value' => $this->count('exam_request_items', fn () => ExamRequestItem::query()->where('patient_id', $patient->id)->forCurrentUnit()->where('is_critical', true)->count())],
            ['label' => 'Prescrições recentes', 'value' => $this->count('medical_prescriptions', fn () => MedicalPrescription::query()->where('patient_id', $patient->id)->forCurrentUnit()->where('created_at', '>=', now()->subDays(30))->count())],
            ['label' => 'Evoluções recentes', 'value' => $this->count('medical_soap_notes', fn () => MedicalSoapNote::query()->where('patient_id', $patient->id)->forCurrentUnit()->where('updated_at', '>=', now()->subDays(30))->count())],
        ]);
    }

    private function count(string $table, callable $callback): int
    {
        try {
            return Schema::hasTable($table) ? (int) $callback() : 0;
        } catch (\Throwable) {
            return 0;
        }
    }
}
