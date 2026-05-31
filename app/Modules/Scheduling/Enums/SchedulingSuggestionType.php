<?php

namespace App\Modules\Scheduling\Enums;

enum SchedulingSuggestionType: string
{
    case BestSlot = 'best_slot';
    case AlternativeProfessional = 'alternative_professional';
    case AlternativeStation = 'alternative_station';
    case AlternativeMachine = 'alternative_machine';
    case AlternativeShift = 'alternative_shift';
    case Reschedule = 'reschedule';
    case UrgentFit = 'urgent_fit';

    public function label(): string
    {
        return match ($this) {
            self::BestSlot => 'Melhor horário',
            self::AlternativeProfessional => 'Profissional alternativo',
            self::AlternativeStation => 'Cadeira alternativa',
            self::AlternativeMachine => 'Máquina alternativa',
            self::AlternativeShift => 'Turno alternativo',
            self::Reschedule => 'Reagendamento',
            self::UrgentFit => 'Encaixe urgente',
        };
    }
}
