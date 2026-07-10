<?php

namespace Database\Seeders;

use App\Modules\NursingSAE\NANDA\Enums\NandaDiagnosticType;
use App\Modules\NursingSAE\NANDA\Models\NandaClass;
use App\Modules\NursingSAE\NANDA\Models\NandaDiagnosis;
use App\Modules\NursingSAE\NANDA\Models\NandaDomain;
use Illuminate\Database\Seeder;

class NandaSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PermissionsSeeder::class);
        $this->call(RolePermissionSeeder::class);

        $domains = [
            'D02' => ['name' => 'Nutrição', 'classes' => ['C05' => 'Hidratação', 'C01' => 'Ingestão']],
            'D04' => ['name' => 'Atividade e repouso', 'classes' => ['C04' => 'Respostas cardiovasculares', 'C02' => 'Mobilidade']],
            'D09' => ['name' => 'Enfrentamento', 'classes' => ['C02' => 'Respostas emocionais']],
            'D11' => ['name' => 'Segurança e proteção', 'classes' => ['C01' => 'Infecção', 'C02' => 'Lesão física', 'C03' => 'Violência/risco']],
            'D12' => ['name' => 'Conforto', 'classes' => ['C01' => 'Conforto físico']],
            'D05' => ['name' => 'Percepção/cognição', 'classes' => ['C04' => 'Cognição']],
        ];

        $classIds = [];
        foreach ($domains as $code => $payload) {
            $domain = NandaDomain::query()->updateOrCreate(['code' => $code], ['name' => $payload['name'], 'description' => 'Domínio NANDA resumido para uso assistencial no NephroCore.', 'active' => true]);
            foreach ($payload['classes'] as $classCode => $name) {
                $classIds["{$code}.{$classCode}"] = NandaClass::query()->updateOrCreate(['domain_id' => $domain->id, 'code' => $classCode], ['name' => $name, 'description' => 'Classe NANDA resumida.', 'active' => true])->id;
            }
        }

        foreach ($this->diagnoses() as $data) {
            $domain = NandaDomain::query()->where('code', $data['domain'])->firstOrFail();
            $diagnosis = NandaDiagnosis::query()->updateOrCreate(['code' => $data['code']], [
                'domain_id' => $domain->id,
                'class_id' => $classIds[$data['domain'].'.'.$data['class']],
                'title' => $data['title'],
                'definition' => $data['definition'],
                'diagnostic_type' => $data['type'],
                'active' => true,
                'version' => 'nephrocore-hd-base',
                'source_reference' => 'Conteúdo clínico resumido e próprio para demonstração; não substitui manual oficial.',
                'keywords_json' => $data['keywords'],
                'metadata_json' => ['hd_context' => true, 'care_plan' => $data['care_plan']],
            ]);
            $diagnosis->indicators()->delete();
            foreach ($data['indicators'] as $type => $items) {
                foreach ($items as $item) {
                    $diagnosis->indicators()->create(['indicator_type' => $type, 'description' => $item, 'weight' => 10, 'active' => true]);
                }
            }
        }
    }

    private function diagnoses(): array
    {
        $risk = NandaDiagnosticType::Risk->value;
        $problem = NandaDiagnosticType::ProblemFocused->value;

        return [
            $this->d('NHD-001', 'Risco de infecção', 'D11', 'C01', $risk, 'Maior vulnerabilidade a processo infeccioso, especialmente relacionado a acesso vascular e procedimentos invasivos.', ['infecção', 'febre', 'acesso vascular', 'flogístico'], ['risk_factor' => ['Acesso vascular para hemodiálise', 'Manipulação frequente do acesso', 'Técnica asséptica comprometida'], 'associated_condition' => ['Doença renal crônica', 'Imunossupressão clínica']], ['inspecionar acesso vascular', 'monitorar temperatura', 'reforçar técnica asséptica']),
            $this->d('NHD-002', 'Risco de sangramento', 'D11', 'C02', $risk, 'Vulnerabilidade a perda sanguínea associada a anticoagulação, punções e acesso vascular.', ['sangramento', 'heparina', 'punção', 'hematoma'], ['risk_factor' => ['Uso de anticoagulante', 'Sangramento em punção', 'Compressão inadequada do acesso']], ['monitorar sinais de sangramento', 'avaliar curativo', 'orientar compressão segura']),
            $this->d('NHD-003', 'Risco de queda', 'D11', 'C02', $risk, 'Vulnerabilidade a queda durante deslocamento, pré ou pós sessão.', ['queda', 'tontura', 'fraqueza'], ['risk_factor' => ['Hipotensão pós diálise', 'Fraqueza muscular', 'Histórico de queda']], ['acompanhar deambulação', 'orientar mudança postural', 'sinalizar risco no leito']),
            $this->d('NHD-004', 'Volume de líquidos excessivo', 'D02', 'C05', $problem, 'Retenção de líquidos acima da necessidade fisiológica, sugerida por edema, ganho interdialítico ou hipertensão.', ['líquidos', 'edema', 'ganho interdialítico', 'hipervolemia'], ['defining_characteristic' => ['Edema referido ou observado', 'Ganho interdialítico elevado', 'Pressão arterial elevada'], 'related_factor' => ['Restrição hídrica não aderida', 'Diurese reduzida']], ['orientar restrição hídrica', 'monitorar ganho interdialítico', 'avaliar edema']),
            $this->d('NHD-005', 'Dor aguda', 'D12', 'C01', $problem, 'Experiência sensorial desagradável de início recente relatada pelo paciente.', ['dor', 'punção', 'cãibra'], ['defining_characteristic' => ['Relato verbal de dor', 'Expressão facial de desconforto'], 'related_factor' => ['Punção vascular', 'Cãibra intradialítica']], ['avaliar escala de dor', 'comunicar equipe médica se persistente', 'promover conforto']),
            $this->d('NHD-006', 'Ansiedade', 'D09', 'C02', $problem, 'Resposta emocional de apreensão relacionada ao tratamento, sintomas ou ambiente de diálise.', ['ansiedade', 'medo', 'inquietação'], ['defining_characteristic' => ['Inquietação', 'Verbalização de medo'], 'related_factor' => ['Tratamento crônico', 'Intercorrência recente']], ['escuta qualificada', 'explicar procedimentos', 'acionar suporte multiprofissional']),
            $this->d('NHD-007', 'Conhecimento deficiente', 'D05', 'C04', $problem, 'Informação insuficiente sobre tratamento, dieta, acesso ou autocuidado.', ['educação', 'conhecimento', 'orientação'], ['defining_characteristic' => ['Dúvidas frequentes', 'Condutas incompatíveis com orientação'], 'related_factor' => ['Informação insuficiente', 'Baixa adesão percebida']], ['reforçar educação do paciente', 'validar compreensão', 'entregar orientações']),
            $this->d('NHD-008', 'Integridade da pele prejudicada', 'D11', 'C02', $problem, 'Alteração de pele, mucosa ou tecido, incluindo áreas de punção e pressão.', ['pele', 'lesão', 'ferida', 'curativo'], ['defining_characteristic' => ['Lesão cutânea observada', 'Hiperemia ou fragilidade da pele'], 'related_factor' => ['Punções repetidas', 'Mobilidade reduzida']], ['inspecionar pele', 'proteger áreas de pressão', 'registrar aspecto do acesso']),
            $this->d('NHD-009', 'Nutrição desequilibrada', 'D02', 'C01', $problem, 'Ingestão ou condição nutricional incompatível com necessidades clínicas do paciente renal.', ['nutrição', 'fósforo', 'albumina', 'apetite'], ['defining_characteristic' => ['Relato de baixa ingestão', 'Exames nutricionais alterados'], 'related_factor' => ['Restrição dietética complexa', 'Apetite reduzido']], ['acionar nutrição', 'orientar dieta renal', 'monitorar aceitação alimentar']),
            $this->d('NHD-010', 'Risco de pressão arterial instável', 'D04', 'C04', $risk, 'Vulnerabilidade a oscilações pressóricas durante ou ao redor da sessão de HD.', ['hipotensão', 'hipertensão', 'pressão arterial', 'pa'], ['risk_factor' => ['Hipotensão recorrente', 'UF elevada', 'Uso de anti-hipertensivos']], ['monitorar PA', 'avaliar sintomas', 'comunicar instabilidade']),
            $this->d('NHD-011', 'Risco de desequilíbrio eletrolítico', 'D02', 'C05', $risk, 'Vulnerabilidade a alteração de eletrólitos, especialmente potássio, cálcio ou fósforo.', ['potássio', 'eletrólito', 'hipercalemia'], ['risk_factor' => ['Exames alterados', 'Baixa adesão dietética', 'Intervalo interdialítico prolongado']], ['monitorar exames', 'reforçar dieta', 'observar sinais clínicos']),
            $this->d('NHD-012', 'Fadiga', 'D04', 'C02', $problem, 'Sensação persistente de cansaço que reduz energia e tolerância às atividades.', ['fadiga', 'cansaço', 'fraqueza'], ['defining_characteristic' => ['Relato de cansaço', 'Redução da tolerância à atividade'], 'related_factor' => ['Anemia', 'Tratamento dialítico']], ['avaliar fadiga', 'planejar repouso', 'comunicar piora clínica']),
            $this->d('NHD-013', 'Mobilidade física prejudicada', 'D04', 'C02', $problem, 'Limitação no movimento independente ou seguro.', ['mobilidade', 'deambulação', 'limitação'], ['defining_characteristic' => ['Dificuldade para deambular', 'Necessidade de auxílio'], 'related_factor' => ['Fraqueza', 'Dor', 'Instabilidade hemodinâmica']], ['apoiar transferências', 'prevenir quedas', 'estimular mobilidade segura']),
            $this->d('NHD-014', 'Risco de glicemia instável', 'D02', 'C05', $risk, 'Vulnerabilidade a variações glicêmicas no período dialítico.', ['glicemia', 'diabetes', 'hipoglicemia'], ['risk_factor' => ['Diabetes', 'Ingestão alimentar irregular', 'Sessão prolongada']], ['monitorar glicemia se indicado', 'observar sintomas', 'orientar alimentação segura']),
            $this->d('NHD-015', 'Perfusão tissular periférica ineficaz', 'D04', 'C04', $problem, 'Redução percebida ou observada da circulação periférica.', ['perfusão', 'extremidade', 'acesso vascular'], ['defining_characteristic' => ['Extremidade fria ou pálida', 'Dor ou alteração de pulso periférico'], 'related_factor' => ['Doença vascular', 'Acesso vascular comprometido']], ['avaliar perfusão', 'monitorar acesso', 'comunicar alteração vascular']),
        ];
    }

    private function d(string $code, string $title, string $domain, string $class, string $type, string $definition, array $keywords, array $indicators, array $carePlan): array
    {
        return compact('code', 'title', 'domain', 'class', 'type', 'definition', 'keywords', 'indicators') + ['care_plan' => $carePlan];
    }
}
