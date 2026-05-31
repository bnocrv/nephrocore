<?php

namespace App\Modules\Dialysis\Enums;

enum DialysisStationCompositeStatus: string
{
    case Available = 'available';
    case WaitingPatient = 'waiting_patient';
    case InSession = 'in_session';
    case Attention = 'attention';
    case Critical = 'critical';
    case Completed = 'completed';
    case Maintenance = 'maintenance';
    case Blocked = 'blocked';
    case Offline = 'offline';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponível',
            self::WaitingPatient => 'Aguardando paciente',
            self::InSession => 'Em sessão',
            self::Attention => 'Atenção',
            self::Critical => 'Crítico',
            self::Completed => 'Sessão finalizada',
            self::Maintenance => 'Manutenção',
            self::Blocked => 'Bloqueado',
            self::Offline => 'Offline',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Available => 'emerald',
            self::WaitingPatient => 'blue',
            self::InSession => 'teal',
            self::Attention => 'amber',
            self::Critical => 'red',
            self::Completed => 'slate',
            self::Maintenance => 'violet',
            self::Blocked, self::Offline => 'zinc',
        };
    }
}
