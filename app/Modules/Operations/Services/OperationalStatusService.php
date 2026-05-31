<?php

namespace App\Modules\Operations\Services;

use App\Modules\Operations\Enums\OperationalStatusLevel;

class OperationalStatusService
{
    public function status(array $summary, array $snapshot, array $alerts): array
    {
        $level = match (true) {
            ($snapshot['tdms']['status'] ?? null) === 'offline' => OperationalStatusLevel::Offline,
            ($summary['critical_alerts'] ?? 0) > 0 || ($summary['critical_events'] ?? 0) > 0 => OperationalStatusLevel::Critical,
            ($summary['occupancy_percent'] ?? 0) >= 90 && (($summary['late_appointments'] ?? 0) > 0 || ($summary['pending_checklists'] ?? 0) > 0) => OperationalStatusLevel::Overloaded,
            count($alerts) > 0 || ($summary['pending_checklists'] ?? 0) > 0 || ($summary['scheduling_conflicts'] ?? 0) > 0 => OperationalStatusLevel::Attention,
            default => OperationalStatusLevel::Normal,
        };

        return [
            'level' => $level->value,
            'label' => $level->label(),
            'tone' => $level->tone(),
            'description' => match ($level) {
                OperationalStatusLevel::Normal => 'Operação dentro dos parâmetros atuais.',
                OperationalStatusLevel::Attention => 'Há pendências ou alertas que exigem acompanhamento.',
                OperationalStatusLevel::Overloaded => 'A unidade combina alta ocupação com atrasos ou pendências.',
                OperationalStatusLevel::Critical => 'Existem alertas ou eventos críticos abertos.',
                OperationalStatusLevel::Offline => 'Integrações operacionais indisponíveis.',
            },
        ];
    }
}
