<?php

namespace App\Modules\Administration\Enums;

enum HealthcareProfessionalType: string
{
    case Physician = 'physician';
    case Nurse = 'nurse';
    case NursingTechnician = 'nursing_technician';
    case Nutritionist = 'nutritionist';
    case Psychologist = 'psychologist';
    case Physiotherapist = 'physiotherapist';
    case SocialWorker = 'social_worker';
    case Pharmacist = 'pharmacist';
    case Administrative = 'administrative';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Physician => 'Médico',self::Nurse => 'Enfermeiro',self::NursingTechnician => 'Técnico de enfermagem',self::Nutritionist => 'Nutricionista',self::Psychologist => 'Psicólogo',self::Physiotherapist => 'Fisioterapeuta',self::SocialWorker => 'Assistente social',self::Pharmacist => 'Farmacêutico',self::Administrative => 'Administrativo',self::Other => 'Outro'
        };
    }
}
