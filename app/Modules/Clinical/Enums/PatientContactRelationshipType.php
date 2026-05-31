<?php

namespace App\Modules\Clinical\Enums;

enum PatientContactRelationshipType: string
{
    case Mother = 'mother';
    case Father = 'father';
    case Spouse = 'spouse';
    case Child = 'child';
    case Sibling = 'sibling';
    case Grandparent = 'grandparent';
    case UncleAunt = 'uncle_aunt';
    case Cousin = 'cousin';
    case LegalGuardian = 'legal_guardian';
    case Caregiver = 'caregiver';
    case Friend = 'friend';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Mother => 'Mãe',
            self::Father => 'Pai',
            self::Spouse => 'Cônjuge',
            self::Child => 'Filho(a)',
            self::Sibling => 'Irmão(ã)',
            self::Grandparent => 'Avô/Avó',
            self::UncleAunt => 'Tio(a)',
            self::Cousin => 'Primo(a)',
            self::LegalGuardian => 'Responsável legal',
            self::Caregiver => 'Cuidador(a)',
            self::Friend => 'Amigo(a)',
            self::Other => 'Outro',
        };
    }
}
