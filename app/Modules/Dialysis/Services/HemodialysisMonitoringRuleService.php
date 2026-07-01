<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Administration\Services\SystemSettingService;
use App\Modules\Dialysis\Enums\MonitoringAlertLevel;
use App\Modules\Dialysis\Enums\MonitoringAlertType;
use App\Modules\Dialysis\Models\HemodialysisSession;

class HemodialysisMonitoringRuleService
{
    public function __construct(private readonly SystemSettingService $settings) {}

    public function evaluate(HemodialysisSession $session, array $data): array
    {
        $alerts = [];
        $sysLow = (int) $this->settings->get('monitoring_bp_systolic_low', 90, 'operations');
        $sysHigh = (int) $this->settings->get('monitoring_bp_systolic_high', 180, 'operations');
        $hrLow = (int) $this->settings->get('monitoring_hr_low', 50, 'operations');
        $hrHigh = (int) $this->settings->get('monitoring_hr_high', 120, 'operations');
        $tempWarn = (float) $this->settings->get('monitoring_temperature_warning', 37.8, 'operations');
        $tempCrit = (float) $this->settings->get('monitoring_temperature_critical', 38.5, 'operations');

        if (($data['systolic_bp'] ?? null) !== null && (int) $data['systolic_bp'] < $sysLow) {
            $alerts[] = $this->alert(MonitoringAlertType::BloodPressure, MonitoringAlertLevel::Critical, 'PA sistólica baixa', 'Pressão sistólica abaixo do limite operacional.');
        }
        if (($data['systolic_bp'] ?? null) !== null && (int) $data['systolic_bp'] > $sysHigh) {
            $alerts[] = $this->alert(MonitoringAlertType::BloodPressure, MonitoringAlertLevel::Warning, 'PA sistólica elevada', 'Pressão sistólica acima do limite operacional.');
        }
        if (($data['diastolic_bp'] ?? null) !== null && (int) $data['diastolic_bp'] > 110) {
            $alerts[] = $this->alert(MonitoringAlertType::BloodPressure, MonitoringAlertLevel::Warning, 'PA diastólica elevada', 'Pressão diastólica acima do limite operacional.');
        }
        if (($data['heart_rate'] ?? null) !== null && ((int) $data['heart_rate'] < $hrLow || (int) $data['heart_rate'] > $hrHigh)) {
            $alerts[] = $this->alert(MonitoringAlertType::HeartRate, MonitoringAlertLevel::Warning, 'Frequência cardíaca em atenção', 'Frequência cardíaca fora da faixa operacional.');
        }
        if (($data['temperature'] ?? null) !== null && (float) $data['temperature'] >= $tempCrit) {
            $alerts[] = $this->alert(MonitoringAlertType::Temperature, MonitoringAlertLevel::Critical, 'Temperatura crítica', 'Temperatura acima do limite crítico operacional.');
        } elseif (($data['temperature'] ?? null) !== null && (float) $data['temperature'] >= $tempWarn) {
            $alerts[] = $this->alert(MonitoringAlertType::Temperature, MonitoringAlertLevel::Warning, 'Temperatura em atenção', 'Temperatura acima do limite de atenção.');
        }
        if (($data['glucose'] ?? null) !== null && ((float) $data['glucose'] < 70 || (float) $data['glucose'] > 250)) {
            $alerts[] = $this->alert(MonitoringAlertType::Glucose, MonitoringAlertLevel::Warning, 'Glicemia em atenção', 'Glicemia fora da faixa operacional.');
        }
        if (filled($data['alarm_code'] ?? null) || filled($data['alarm_message'] ?? null)) {
            $alerts[] = $this->alert(MonitoringAlertType::MachineAlarm, MonitoringAlertLevel::Warning, 'Alarme operacional da máquina', $data['alarm_message'] ?? 'Alarme informado.');
        }

        foreach ($this->prescriptionDeviationAlerts($session, $data) as $alert) {
            $alerts[] = $alert;
        }

        return $alerts;
    }

    public function hasPrescriptionDeviation(HemodialysisSession $session, array $data): ?string
    {
        $alerts = $this->prescriptionDeviationAlerts($session, $data);

        return $alerts ? implode('; ', array_column($alerts, 'message')) : null;
    }

    private function prescriptionDeviationAlerts(HemodialysisSession $session, array $data): array
    {
        $application = $session->sessionPrescription;
        if (! $application) {
            return [];
        }
        $snapshot = $application->prescription_snapshot ?? [];
        $tolerance = (float) $this->settings->get('monitoring_prescription_deviation_tolerance_percent', 10, 'operations');
        $alerts = [];

        foreach (['blood_flow_rate' => 'QB', 'dialysate_flow_rate' => 'QD'] as $field => $label) {
            if (($data[$field] ?? null) !== null && ($snapshot[$field] ?? null)) {
                $expected = (float) $snapshot[$field];
                $actual = (float) $data[$field];
                if ($expected > 0 && abs($actual - $expected) / $expected * 100 > $tolerance) {
                    $alerts[] = $this->alert(MonitoringAlertType::PrescriptionDeviation, MonitoringAlertLevel::Warning, "Desvio de {$label}", "{$label} monitorado difere da prescrição aplicada.");
                }
            }
        }

        if (($data['ultrafiltration_volume'] ?? null) !== null && ($snapshot['target_ultrafiltration'] ?? null) && (float) $data['ultrafiltration_volume'] > (float) $snapshot['target_ultrafiltration']) {
            $alerts[] = $this->alert(MonitoringAlertType::UltrafiltrationAlarm, MonitoringAlertLevel::Warning, 'UF acima do alvo', 'UF monitorada acima do alvo prescrito.');
        }

        return $alerts;
    }

    private function alert(MonitoringAlertType $type, MonitoringAlertLevel $level, string $title, string $message): array
    {
        return ['alert_type' => $type->value, 'alert_level' => $level->value, 'title' => $title, 'message' => $message];
    }
}
