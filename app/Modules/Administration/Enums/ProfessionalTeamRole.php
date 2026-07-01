<?php

namespace App\Modules\Administration\Enums;

enum ProfessionalTeamRole: string
{
    case Coordinator = 'coordinator';
    case Physician = 'physician';
    case Nurse = 'nurse';
    case Technician = 'technician';
    case Specialist = 'specialist';
    case Assistant = 'assistant';
    case Observer = 'observer';

    public function label(): string
    {
        return match ($this) {
            self::Coordinator => 'Coordenador',self::Physician => 'Médico',self::Nurse => 'Enfermeiro',self::Technician => 'Técnico',self::Specialist => 'Especialista',self::Assistant => 'Assistente',self::Observer => 'Observador'
        };
    }
}
