<?php

namespace App\Modules\Clinical\Enums;

enum MultidisciplinaryDiscipline: string
{
    case Nursing = 'nursing';
    case Nutrition = 'nutrition';
    case Psychology = 'psychology';
    case Physiotherapy = 'physiotherapy';
    case SocialWork = 'social_work';
    case Pharmacy = 'pharmacy';
    case OccupationalTherapy = 'occupational_therapy';
    case SpeechTherapy = 'speech_therapy';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Nursing => 'Enfermagem',
            self::Nutrition => 'Nutrição',
            self::Psychology => 'Psicologia',
            self::Physiotherapy => 'Fisioterapia',
            self::SocialWork => 'Assistência social',
            self::Pharmacy => 'Farmácia clínica',
            self::OccupationalTherapy => 'Terapia ocupacional',
            self::SpeechTherapy => 'Fonoaudiologia',
            self::Other => 'Outra especialidade',
        };
    }

    public function permission(): ?string
    {
        return match ($this) {
            self::Nursing => 'multidisciplinary_notes.nursing',
            self::Nutrition => 'multidisciplinary_notes.nutrition',
            self::Psychology => 'multidisciplinary_notes.psychology',
            self::Physiotherapy => 'multidisciplinary_notes.physiotherapy',
            self::SocialWork => 'multidisciplinary_notes.social_work',
            self::Pharmacy => 'multidisciplinary_notes.pharmacy',
            default => null,
        };
    }

    public function fields(): array
    {
        return match ($this) {
            self::Nursing => ['observed_signs' => 'Sinais observados', 'guidance' => 'Orientações', 'intercurrences' => 'Intercorrências', 'care_performed' => 'Cuidados realizados', 'patient_response' => 'Resposta do paciente'],
            self::Nutrition => ['appetite' => 'Apetite', 'fluid_restriction' => 'Restrição hídrica', 'diet_adherence' => 'Adesão alimentar', 'estimated_dry_weight' => 'Peso seco estimado', 'nutrition_guidance' => 'Orientação nutricional'],
            self::Psychology => ['emotional_state' => 'Estado emocional', 'treatment_adherence' => 'Adesão ao tratamento', 'support_network' => 'Rede de apoio', 'psychosocial_risk' => 'Risco psicossocial', 'intervention' => 'Intervenção realizada'],
            self::Physiotherapy => ['mobility' => 'Mobilidade', 'strength' => 'Força', 'pain' => 'Dor', 'effort_tolerance' => 'Tolerância ao esforço', 'therapeutic_plan' => 'Plano terapêutico'],
            self::SocialWork => ['family_context' => 'Contexto familiar', 'social_vulnerability' => 'Vulnerabilidade social', 'benefits' => 'Benefícios', 'transport' => 'Transporte', 'referrals' => 'Encaminhamentos'],
            self::Pharmacy => ['medication_adherence' => 'Adesão medicamentosa', 'suspected_interaction' => 'Interação suspeita', 'pharmaceutical_guidance' => 'Orientação farmacêutica', 'reconciliation' => 'Conciliação preparada'],
            default => ['professional_focus' => 'Foco profissional', 'intervention' => 'Intervenção', 'recommendations' => 'Recomendações'],
        };
    }
}
