<?php

namespace App\Modules\Clinical\Enums;

enum ClinicalConditionType: string
{
    case Hypertension = 'hypertension';
    case Diabetes = 'diabetes';
    case ChronicKidneyDisease = 'chronic_kidney_disease';
    case HeartFailure = 'heart_failure';
    case CoronaryArteryDisease = 'coronary_artery_disease';
    case Arrhythmia = 'arrhythmia';
    case Stroke = 'stroke';
    case Hepatitis = 'hepatitis';
    case Hiv = 'hiv';
    case Autoimmune = 'autoimmune';
    case Obesity = 'obesity';
    case Cancer = 'cancer';
    case PulmonaryDisease = 'pulmonary_disease';
    case Psychiatric = 'psychiatric';
    case Neurological = 'neurological';
    case Infectious = 'infectious';
    case Transplant = 'transplant';
    case Anticoagulation = 'anticoagulation';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Hypertension => 'Hipertensão arterial',
            self::Diabetes => 'Diabetes',
            self::ChronicKidneyDisease => 'Doença renal crônica',
            self::HeartFailure => 'Insuficiência cardíaca',
            self::CoronaryArteryDisease => 'Doença arterial coronariana',
            self::Arrhythmia => 'Arritmia',
            self::Stroke => 'AVC',
            self::Hepatitis => 'Hepatite',
            self::Hiv => 'HIV',
            self::Autoimmune => 'Autoimune',
            self::Obesity => 'Obesidade',
            self::Cancer => 'Câncer',
            self::PulmonaryDisease => 'Doença pulmonar',
            self::Psychiatric => 'Psiquiátrica',
            self::Neurological => 'Neurológica',
            self::Infectious => 'Infecciosa',
            self::Transplant => 'Transplante',
            self::Anticoagulation => 'Anticoagulação',
            self::Other => 'Outra',
        };
    }
}
