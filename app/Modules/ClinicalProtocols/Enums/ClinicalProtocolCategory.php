<?php

namespace App\Modules\ClinicalProtocols\Enums;

enum ClinicalProtocolCategory: string
{
    case Anemia = 'anemia';
    case AcessoVascular = 'acesso_vascular';
    case AdequacaoDialitica = 'adequacao_dialitica';
    case Hipotensao = 'hipotensao';
    case Hipertensao = 'hipertensao';
    case Hipercalemia = 'hipercalemia';
    case Hiperfosfatemia = 'hiperfosfatemia';
    case Infeccao = 'infeccao';
    case Medicacao = 'medicacao';
    case Nutricao = 'nutricao';
    case Qualidade = 'qualidade';
    case Seguranca = 'seguranca';

    public function label(): string
    {
        return match ($this) {
            self::Anemia => 'Anemia',
            self::AcessoVascular => 'Acesso vascular',
            self::AdequacaoDialitica => 'Adequação dialítica',
            self::Hipotensao => 'Hipotensão',
            self::Hipertensao => 'Hipertensão',
            self::Hipercalemia => 'Hipercalemia',
            self::Hiperfosfatemia => 'Hiperfosfatemia',
            self::Infeccao => 'Infecção',
            self::Medicacao => 'Medicação',
            self::Nutricao => 'Nutrição',
            self::Qualidade => 'Qualidade',
            self::Seguranca => 'Segurança',
        };
    }
}
