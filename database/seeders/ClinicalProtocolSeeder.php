<?php

namespace Database\Seeders;

use App\Modules\ClinicalProtocols\Enums\ClinicalProtocolCategory;
use App\Modules\ClinicalProtocols\Enums\ClinicalProtocolPriority;
use App\Modules\ClinicalProtocols\Models\ClinicalProtocol;
use Illuminate\Database\Seeder;

class ClinicalProtocolSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PermissionsSeeder::class);
        $this->call(RolePermissionSeeder::class);

        foreach ($this->protocols() as $definition) {
            $rules = $definition['rules'];
            unset($definition['rules']);

            $protocol = ClinicalProtocol::query()->updateOrCreate(
                ['code' => $definition['code']],
                $definition + ['active' => true, 'requires_approval' => true, 'version' => '1.0']
            );

            foreach ($rules as $rule) {
                $protocol->rules()->updateOrCreate(
                    ['rule_type' => $rule['rule_type'], 'metric' => $rule['metric'] ?? $rule['rule_type']],
                    $rule + ['active' => true]
                );
            }
        }
    }

    private function protocols(): array
    {
        return [
            $this->protocol('Anemia Dialítica', 'ANEMIA_DIALITICA', ClinicalProtocolCategory::Anemia, ClinicalProtocolPriority::High, 'Hb abaixo da meta em paciente dialítico.', [
                ['rule_type' => 'laboratory', 'metric' => 'hb', 'operator' => '<', 'threshold' => 10],
            ], ['summary' => 'Hemoglobina abaixo de 10 g/dL.', 'detail' => 'Sugerir revisão de eritropoetina, ferro, ferritina e saturação de transferrina. A conduta exige aprovação médica.', 'actions' => ['Revisar eritropoetina', 'Revisar ferro', 'Solicitar ferritina', 'Solicitar saturação de transferrina'], 'task_type' => 'medical_review', 'task_title' => 'Revisar anemia dialítica']),
            $this->protocol('Hipotensão Intradialítica', 'HIPOTENSAO_INTRADIALITICA', ClinicalProtocolCategory::Hipotensao, ClinicalProtocolPriority::High, 'Episódios recorrentes de hipotensão em sessões recentes.', [
                ['rule_type' => 'event_frequency', 'metric' => 'hypotension_episodes_30d', 'operator' => '>=', 'threshold' => 2, 'parameters_json' => ['sessions_window' => 6]],
            ], ['summary' => 'Hipotensão recorrente em sessões recentes.', 'detail' => 'Sugerir revisão de UF, peso seco, anti-hipertensivos e investigação clínica.', 'actions' => ['Revisar UF', 'Revisar peso seco', 'Revisar anti-hipertensivos', 'Investigar causas clínicas'], 'task_type' => 'nursing_medical_review', 'task_title' => 'Revisar hipotensão intradialítica']),
            $this->protocol('Hipertensão Persistente', 'HIPERTENSAO_PERSISTENTE', ClinicalProtocolCategory::Hipertensao, ClinicalProtocolPriority::Medium, 'PA sistólica elevada de forma persistente.', [
                ['rule_type' => 'blood_pressure', 'metric' => 'session.post_systolic_bp', 'operator' => '>', 'threshold' => 180],
            ], ['summary' => 'Pressão arterial sistólica elevada após sessão.', 'detail' => 'Sugerir revisão de volemia, peso seco, adesão medicamentosa e anti-hipertensivos.', 'task_type' => 'medical_review', 'task_title' => 'Revisar hipertensão persistente']),
            $this->protocol('Kt/V Inadequado', 'KTV_INADEQUADO', ClinicalProtocolCategory::AdequacaoDialitica, ClinicalProtocolPriority::High, 'Kt/V abaixo da meta mínima.', [
                ['rule_type' => 'dialysis_indicator', 'metric' => 'ktv', 'operator' => '<', 'threshold' => 1.2],
            ], ['summary' => 'Kt/V abaixo da meta.', 'detail' => 'Sugerir revisão do tempo de sessão, fluxo sanguíneo, acesso vascular e investigação de recirculação.', 'actions' => ['Revisar tempo de sessão', 'Revisar fluxo sanguíneo', 'Revisar acesso vascular', 'Investigar recirculação'], 'task_type' => 'medical_review', 'task_title' => 'Revisar Kt/V inadequado']),
            $this->protocol('URR Inadequada', 'URR_INADEQUADA', ClinicalProtocolCategory::AdequacaoDialitica, ClinicalProtocolPriority::High, 'URR abaixo da meta.', [
                ['rule_type' => 'dialysis_indicator', 'metric' => 'urr', 'operator' => '<', 'threshold' => 65],
            ], ['summary' => 'URR abaixo da meta.', 'detail' => 'Sugerir revisão de dose dialítica, coleta laboratorial e eficiência da sessão.', 'task_type' => 'medical_review', 'task_title' => 'Revisar URR inadequada']),
            $this->protocol('Hipercalemia', 'HIPERCALEMIA', ClinicalProtocolCategory::Hipercalemia, ClinicalProtocolPriority::Critical, 'Potássio acima do limiar de segurança.', [
                ['rule_type' => 'laboratory', 'metric' => 'potassium', 'operator' => '>', 'threshold' => 5.5],
            ], ['summary' => 'Potássio elevado.', 'detail' => 'Sugerir revisão médica, dieta, medicações, banho de diálise e necessidade de reavaliação laboratorial.', 'task_type' => 'medical_review', 'task_title' => 'Avaliar hipercalemia']),
            $this->protocol('Hiperfosfatemia', 'HIPERFOSFATEMIA', ClinicalProtocolCategory::Hiperfosfatemia, ClinicalProtocolPriority::Medium, 'Fósforo acima da meta.', [
                ['rule_type' => 'laboratory', 'metric' => 'phosphorus', 'operator' => '>', 'threshold' => 5.5],
            ], ['summary' => 'Fósforo acima da meta.', 'detail' => 'Sugerir revisão nutricional, adesão a quelantes e prescrição médica.', 'task_type' => 'nutrition_review', 'task_title' => 'Revisar hiperfosfatemia']),
            $this->protocol('Revisão de Acesso Vascular', 'REVISAO_ACESSO_VASCULAR', ClinicalProtocolCategory::AcessoVascular, ClinicalProtocolPriority::High, 'Sinais indiretos de possível problema de acesso vascular.', [
                ['rule_type' => 'dialysis_indicator', 'metric' => 'ktv', 'operator' => '<', 'threshold' => 1.2],
                ['rule_type' => 'trend', 'metric' => 'ktv_series', 'operator' => 'trend_down', 'parameters_json' => ['series' => 'ktv_series']],
            ], ['summary' => 'Queda de adequação pode sugerir revisão de acesso.', 'detail' => 'Sugerir avaliação do acesso vascular, fluxo, pressões e recirculação.', 'task_type' => 'vascular_access_review', 'task_title' => 'Avaliar acesso vascular']),
            $this->protocol('Falta de Exames', 'FALTA_EXAMES', ClinicalProtocolCategory::Qualidade, ClinicalProtocolPriority::Medium, 'Ausência de exames recentes.', [
                ['rule_type' => 'exam_gap', 'metric' => 'missing_recent_exams_days', 'operator' => '>', 'threshold' => 45],
            ], ['summary' => 'Paciente sem exames recentes registrados.', 'detail' => 'Sugerir solicitação de exames periódicos conforme protocolo da unidade.', 'task_type' => 'exam_request', 'task_title' => 'Solicitar exames pendentes']),
            $this->protocol('Revisão Nutricional', 'REVISAO_NUTRICIONAL', ClinicalProtocolCategory::Nutricao, ClinicalProtocolPriority::Medium, 'Critérios para avaliação nutricional.', [
                ['rule_type' => 'laboratory', 'metric' => 'phosphorus', 'operator' => '>', 'threshold' => 5.5],
            ], ['summary' => 'Critérios para revisão nutricional.', 'detail' => 'Sugerir avaliação nutricional dirigida e reforço de plano alimentar.', 'task_type' => 'nutrition_review', 'task_title' => 'Avaliação nutricional']),
        ];
    }

    private function protocol(string $name, string $code, ClinicalProtocolCategory $category, ClinicalProtocolPriority $priority, string $description, array $rules, array $template): array
    {
        return compact('name', 'code', 'description', 'rules') + [
            'category' => $category->value,
            'priority' => $priority->value,
            'recommendation_template' => $template,
        ];
    }
}
