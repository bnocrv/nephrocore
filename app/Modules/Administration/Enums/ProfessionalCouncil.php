<?php

namespace App\Modules\Administration\Enums;

enum ProfessionalCouncil: string
{
    case Crm = 'crm';
    case Coren = 'coren';
    case Crn = 'crn';
    case Crp = 'crp';
    case Crefito = 'crefito';
    case Cress = 'cress';
    case Crf = 'crf';
    case Other = 'other';

    public function label(): string
    {
        return strtoupper($this->value);
    }
}
