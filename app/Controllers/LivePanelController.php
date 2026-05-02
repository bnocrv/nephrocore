<?php
/**
 * NephroCore - Controller do Painel em Tempo Real.
 *
 * Busca apenas os dados necessários para o painel, priorizando performance.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/Core/session.php';

class LivePanelController
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        startSecureSession();
    }

    /**
     * Retorna sessões de hoje em andamento e agendadas.
     */
    public function todaySessions(): array
    {
        $statement = $this->pdo->prepare(
            "SELECT ds.id,
                    ds.shift,
                    ds.status,
                    ds.chair_number,
                    ds.machine_number,
                    ds.start_time,
                    ds.end_time,
                    ds.pre_weight,
                    ds.post_weight,
                    ds.systolic_pressure_start,
                    ds.diastolic_pressure_start,
                    ds.systolic_pressure_end,
                    ds.diastolic_pressure_end,
                    ds.heart_rate_start,
                    ds.heart_rate_end,
                    ds.temperature_start,
                    ds.temperature_end,
                    p.full_name AS patient_name
             FROM dialysis_sessions ds
             INNER JOIN patients p ON p.id = ds.patient_id
             WHERE ds.session_date = CURDATE()
               AND ds.status IN ('agendada', 'em_andamento')
             ORDER BY FIELD(ds.status, 'em_andamento', 'agendada'), FIELD(ds.shift, 'manha', 'tarde', 'noite'), ds.chair_number"
        );
        $statement->execute();

        return array_map(fn (array $row): array => $this->formatSession($row), $statement->fetchAll());
    }

    public function auditAccess(): void
    {
        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO audit_logs (user_id, action, table_name, ip_address, user_agent, created_at)
                 VALUES (:user_id, :action, :table_name, :ip_address, :user_agent, NOW())'
            );
            $statement->execute([
                'user_id' => $_SESSION['user_id'] ?? null,
                'action' => 'live_panel_accessed',
                'table_name' => 'dialysis_sessions',
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Throwable $exception) {
            error_log('[' . date('Y-m-d H:i:s') . '] Erro auditoria painel: ' . $exception->getMessage() . PHP_EOL, 3, dirname(__DIR__, 2) . '/logs/app.log');
        }
    }

    private function formatSession(array $row): array
    {
        $systolic = $row['systolic_pressure_end'] ?? $row['systolic_pressure_start'];
        $diastolic = $row['diastolic_pressure_end'] ?? $row['diastolic_pressure_start'];
        $heartRate = $row['heart_rate_end'] ?? $row['heart_rate_start'];
        $temperature = $row['temperature_end'] ?? $row['temperature_start'];

        return [
            'id' => (int) $row['id'],
            'patient_name' => (string) $row['patient_name'],
            'shift' => (string) $row['shift'],
            'chair_number' => (string) $row['chair_number'],
            'machine_number' => (string) ($row['machine_number'] ?? ''),
            'status' => (string) $row['status'],
            'start_time' => $row['start_time'] ? substr((string) $row['start_time'], 0, 5) : '',
            'end_time' => $row['end_time'] ? substr((string) $row['end_time'], 0, 5) : '',
            'blood_pressure' => $systolic && $diastolic ? $systolic . '/' . $diastolic : '',
            'systolic_pressure' => $systolic === null ? null : (int) $systolic,
            'heart_rate' => $heartRate === null ? null : (int) $heartRate,
            'temperature' => $temperature === null ? null : (float) $temperature,
            'pre_weight' => $row['pre_weight'] === null ? null : (float) $row['pre_weight'],
            'post_weight' => $row['post_weight'] === null ? null : (float) $row['post_weight'],
            'critical' => $this->isCritical($systolic, $heartRate, $temperature),
            'alerts' => $this->alerts($systolic, $heartRate, $temperature),
        ];
    }

    private function isCritical($systolic, $heartRate, $temperature): bool
    {
        return ((int) $systolic > 180) || ((float) $temperature > 37.8) || ((int) $heartRate > 120);
    }

    private function alerts($systolic, $heartRate, $temperature): array
    {
        $alerts = [];
        if ($systolic !== null && (int) $systolic > 180) $alerts[] = 'Pressão sistólica > 180';
        if ($systolic !== null && (int) $systolic < 90) $alerts[] = 'Pressão sistólica < 90';
        if ($temperature !== null && (float) $temperature > 37.8) $alerts[] = 'Temperatura > 37.8';
        if ($heartRate !== null && (int) $heartRate > 120) $alerts[] = 'Frequência cardíaca > 120';
        return $alerts;
    }
}