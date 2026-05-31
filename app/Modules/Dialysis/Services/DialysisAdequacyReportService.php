<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Dialysis\Enums\DialysisAdequacyStatus;
use App\Modules\Dialysis\Models\DialysisSessionIndicator;
use App\Modules\Dialysis\Models\PatientDialysisTrend;

class DialysisAdequacyReportService
{
    public function report(array $filters = []): array
    {
        $start = $filters['start_date'] ?? now()->subDays(30)->toDateString();
        $end = $filters['end_date'] ?? today()->toDateString();
        $query = DialysisSessionIndicator::query()
            ->with(['patient:id,full_name,registration_number,unit_id'])
            ->forCurrentUnit()
            ->whereBetween('calculated_at', [$start.' 00:00:00', $end.' 23:59:59'])
            ->when($filters['status'] ?? null, fn ($q, string $status) => $q->where('overall_adequacy_status', $status));

        $indicators = $query->latest('calculated_at')->get();
        $total = $indicators->count();
        $adequate = $indicators->where('overall_adequacy_status', DialysisAdequacyStatus::Adequate->value)->count();
        $distribution = [
            '<0.8' => $indicators->filter(fn ($i): bool => $i->ktv_daugirdas !== null && (float) $i->ktv_daugirdas < 0.8)->count(),
            '0.8-1.0' => $indicators->filter(fn ($i): bool => $i->ktv_daugirdas !== null && (float) $i->ktv_daugirdas >= 0.8 && (float) $i->ktv_daugirdas < 1.0)->count(),
            '1.0-1.2' => $indicators->filter(fn ($i): bool => $i->ktv_daugirdas !== null && (float) $i->ktv_daugirdas >= 1.0 && (float) $i->ktv_daugirdas < 1.2)->count(),
            '>=1.2' => $indicators->filter(fn ($i): bool => $i->ktv_daugirdas !== null && (float) $i->ktv_daugirdas >= 1.2)->count(),
        ];

        return [
            'filters' => compact('start', 'end') + $filters,
            'kpis' => [
                'adequacy_rate' => $total > 0 ? round(($adequate / $total) * 100, 1) : 0,
                'sessions_total' => $total,
                'patients_inadequate' => $indicators->where('overall_adequacy_status', DialysisAdequacyStatus::Inadequate->value)->pluck('patient_id')->unique()->count(),
                'patients_worsening' => PatientDialysisTrend::query()->forCurrentUnit()->where('adequacy_trend', 'worsening')->count(),
                'patients_high_risk' => PatientDialysisTrend::query()->forCurrentUnit()->whereIn('risk_level', ['high', 'critical'])->count(),
            ],
            'distribution' => $distribution,
            'patients' => $indicators->where('overall_adequacy_status', DialysisAdequacyStatus::Inadequate->value)->map(fn ($indicator): array => [
                'patient' => $indicator->patient?->display_name,
                'registration' => $indicator->patient?->registration_number,
                'session_id' => $indicator->session_id,
                'ktv' => $indicator->ktv_daugirdas,
                'urr' => $indicator->urr_percent,
                'score' => $indicator->adequacy_score,
                'status' => $indicator->display_status,
            ])->values()->all(),
            'series' => $indicators->sortBy('calculated_at')->map(fn ($indicator): array => [
                'date' => $indicator->calculated_at?->toDateString(),
                'ktv' => $indicator->ktv_daugirdas,
                'score' => $indicator->adequacy_score,
            ])->values()->all(),
        ];
    }
}
