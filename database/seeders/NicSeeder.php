<?php

namespace Database\Seeders;

use App\Modules\NursingSAE\NANDA\Models\NandaDiagnosis;
use App\Modules\NursingSAE\NIC\Enums\NicActivityType;
use App\Modules\NursingSAE\NIC\Enums\NicMappingStrength;
use App\Modules\NursingSAE\NIC\Enums\NicPrescriptionFrequency;
use App\Modules\NursingSAE\NIC\Enums\NicPrescriptionShift;
use App\Modules\NursingSAE\NIC\Models\NandaNicMapping;
use App\Modules\NursingSAE\NIC\Models\NicClass;
use App\Modules\NursingSAE\NIC\Models\NicDomain;
use App\Modules\NursingSAE\NIC\Models\NicIntervention;
use Illuminate\Database\Seeder;

class NicSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([NandaSeeder::class, PermissionsSeeder::class, RolePermissionSeeder::class]);
        $domains = [
            'D1' => ['name' => 'Fisiológico básico', 'description' => 'Cuidados diretos, conforto, pele, dor e nutrição.', 'classes' => ['C1' => 'Conforto e proteção', 'C2' => 'Nutrição e líquidos']],
            'D2' => ['name' => 'Fisiológico complexo', 'description' => 'Monitorização clínica e intervenções em hemodiálise.', 'classes' => ['C3' => 'Hemodinâmica e acesso vascular', 'C4' => 'Controle de riscos']],
            'D3' => ['name' => 'Comportamental', 'description' => 'Educação, adesão e apoio emocional.', 'classes' => ['C5' => 'Educação em saúde', 'C6' => 'Apoio psicossocial']],
            'D4' => ['name' => 'Segurança', 'description' => 'Prevenção de eventos evitáveis e documentação assistencial.', 'classes' => ['C7' => 'Segurança do paciente', 'C8' => 'Comunicação e registro']],
        ];
        $classMap = [];
        foreach ($domains as $code => $data) {
            $domain = NicDomain::query()->updateOrCreate(['code' => $code], ['name' => $data['name'], 'description' => $data['description'], 'sort_order' => (int) substr($code, 1), 'active' => true]);
            foreach ($data['classes'] as $classCode => $name) {
                $classMap[$classCode] = NicClass::query()->updateOrCreate(['domain_id' => $domain->id, 'code' => $classCode], ['name' => $name, 'description' => "Classe NIC institucional: {$name}.", 'sort_order' => (int) substr($classCode, 1), 'active' => true]);
            }
        }
        $items = $this->interventions();
        foreach ($items as $code => $data) {
            $class = $classMap[$data['class']];
            $intervention = NicIntervention::query()->updateOrCreate(['code' => $code], ['domain_id' => $class->domain_id, 'class_id' => $class->id, 'title' => $data['title'], 'definition' => $data['definition'], 'active' => true, 'version' => 'nephrocore-hd-1', 'source_reference' => 'Conteúdo institucional resumido para hemodiálise; não reproduz manual comercial.', 'keywords_json' => $data['keywords'], 'metadata_json' => ['context' => 'hemodialysis', 'category' => $data['category']]]);
            $intervention->activities()->delete();
            foreach ($data['activities'] as $index => $activity) {
                $intervention->activities()->create(['description' => $activity[0], 'activity_type' => $activity[1], 'default_frequency' => $activity[2] ?? NicPrescriptionFrequency::EverySession->value, 'default_shift' => $activity[3] ?? NicPrescriptionShift::All->value, 'requires_check' => $activity[4] ?? true, 'active' => true, 'sort_order' => $index + 1]);
            }
        }
        foreach ($this->mappings() as $nandaCode => $nicCodes) {
            $nanda = NandaDiagnosis::query()->where('code', $nandaCode)->first();
            if (! $nanda) {
                continue;
            }
            foreach ($nicCodes as $nicCode => $strength) {
                $nic = NicIntervention::query()->where('code', $nicCode)->first();
                if ($nic) {
                    NandaNicMapping::query()->updateOrCreate(['nanda_diagnosis_id' => $nanda->id, 'nic_intervention_id' => $nic->id], ['strength' => $strength, 'rationale' => 'Mapeamento institucional SAE para apoiar seleção profissional de intervenções NIC.', 'active' => true]);
                }
            }
        }
    }

    private function interventions(): array
    {
        return [
            'NIC-HD-001' => ['class' => 'C4', 'title' => 'Controle de infecção', 'definition' => 'Reduzir risco de contaminação por técnica limpa, vigilância de sinais infecciosos e orientação segura.', 'category' => 'safety', 'keywords' => ['infecção', 'febre', 'assepsia', 'hemodialise'], 'activities' => [['Verificar temperatura e sinais sistêmicos antes e após sessão', NicActivityType::Monitoring->value, NicPrescriptionFrequency::EverySession->value, NicPrescriptionShift::PreSession->value], ['Reforçar higienização de mãos e técnica asséptica no cuidado', NicActivityType::Prevention->value, NicPrescriptionFrequency::EverySession->value, NicPrescriptionShift::All->value]]],
            'NIC-HD-002' => ['class' => 'C3', 'title' => 'Monitorização de sinais vitais', 'definition' => 'Acompanhar parâmetros vitais para identificar instabilidade clínica durante o cuidado dialítico.', 'category' => 'hemodialysis', 'keywords' => ['pressão', 'pulso', 'temperatura', 'monitorização'], 'activities' => [['Aferir PA, pulso e sintomas conforme rotina da sessão', NicActivityType::Monitoring->value, NicPrescriptionFrequency::Every30Minutes->value, NicPrescriptionShift::IntraSession->value], ['Registrar variações relevantes e comunicar equipe responsável', NicActivityType::Documentation->value, NicPrescriptionFrequency::EverySession->value, NicPrescriptionShift::All->value]]],
            'NIC-HD-003' => ['class' => 'C3', 'title' => 'Cuidados com acesso vascular', 'definition' => 'Avaliar e proteger acesso vascular, mantendo vigilância para sinais de complicação.', 'category' => 'hemodialysis', 'keywords' => ['fístula', 'cateter', 'acesso', 'sangramento'], 'activities' => [['Inspecionar frêmito, hiperemia, dor, edema ou secreção', NicActivityType::Assessment->value, NicPrescriptionFrequency::EverySession->value, NicPrescriptionShift::PreSession->value], ['Manter curativo e conexão conforme protocolo institucional', NicActivityType::Procedure->value, NicPrescriptionFrequency::EverySession->value, NicPrescriptionShift::IntraSession->value]]],
            'NIC-HD-004' => ['class' => 'C2', 'title' => 'Controle de líquidos', 'definition' => 'Apoiar controle hídrico com monitorização de peso, edema, ingesta e ganho interdialítico.', 'category' => 'hemodialysis', 'keywords' => ['líquidos', 'peso', 'edema', 'hipervolemia'], 'activities' => [['Comparar peso pré sessão com meta e ganho interdialítico', NicActivityType::Assessment->value, NicPrescriptionFrequency::EverySession->value, NicPrescriptionShift::PreSession->value], ['Orientar registro de ingesta hídrica e sinais de sobrecarga', NicActivityType::Education->value, NicPrescriptionFrequency::EverySession->value, NicPrescriptionShift::PostSession->value]]],
            'NIC-HD-005' => ['class' => 'C4', 'title' => 'Controle de sangramento', 'definition' => 'Prevenir, monitorar e comunicar sangramentos relacionados ao acesso vascular ou anticoagulação.', 'category' => 'safety', 'keywords' => ['sangramento', 'hemostasia', 'anticoagulação'], 'activities' => [['Observar sangramento no acesso e tempo de hemostasia', NicActivityType::Monitoring->value, NicPrescriptionFrequency::EverySession->value, NicPrescriptionShift::PostSession->value], ['Aplicar compressão e comunicar persistência conforme protocolo', NicActivityType::Procedure->value, NicPrescriptionFrequency::AsNeeded->value, NicPrescriptionShift::All->value]]],
            'NIC-HD-006' => ['class' => 'C7', 'title' => 'Prevenção de quedas', 'definition' => 'Reduzir risco de queda por orientação, ambiente seguro e apoio à mobilização.', 'category' => 'safety', 'keywords' => ['queda', 'mobilização', 'segurança'], 'activities' => [['Avaliar tontura, hipotensão postural e necessidade de auxílio', NicActivityType::Assessment->value, NicPrescriptionFrequency::EverySession->value, NicPrescriptionShift::PreSession->value], ['Acompanhar mobilização em pacientes com risco elevado', NicActivityType::Prevention->value, NicPrescriptionFrequency::EverySession->value, NicPrescriptionShift::All->value]]],
            'NIC-HD-007' => ['class' => 'C5', 'title' => 'Educação em saúde', 'definition' => 'Promover entendimento do tratamento, autocuidado, dieta, medicações e sinais de alerta.', 'category' => 'education', 'keywords' => ['educação', 'adesão', 'orientação'], 'activities' => [['Reforçar orientações de dieta, líquidos e comparecimento às sessões', NicActivityType::Education->value, NicPrescriptionFrequency::Weekly->value, NicPrescriptionShift::PostSession->value], ['Confirmar compreensão do paciente e registrar dúvidas principais', NicActivityType::Communication->value, NicPrescriptionFrequency::EverySession->value, NicPrescriptionShift::All->value]]],
            'NIC-HD-008' => ['class' => 'C1', 'title' => 'Controle da dor', 'definition' => 'Avaliar dor, fatores desencadeantes e resposta às medidas não farmacológicas ou prescritas.', 'category' => 'comfort', 'keywords' => ['dor', 'conforto', 'analgesia'], 'activities' => [['Mensurar dor por escala e localizar queixa principal', NicActivityType::Assessment->value, NicPrescriptionFrequency::EverySession->value, NicPrescriptionShift::All->value], ['Aplicar medidas de conforto e comunicar dor persistente', NicActivityType::Procedure->value, NicPrescriptionFrequency::AsNeeded->value, NicPrescriptionShift::All->value]]],
            'NIC-HD-009' => ['class' => 'C6', 'title' => 'Apoio emocional', 'definition' => 'Oferecer escuta, acolhimento e suporte em ansiedade relacionada ao tratamento.', 'category' => 'comfort', 'keywords' => ['ansiedade', 'apoio', 'acolhimento'], 'activities' => [['Avaliar ansiedade, medo e adesão ao tratamento', NicActivityType::Assessment->value, NicPrescriptionFrequency::EverySession->value, NicPrescriptionShift::All->value], ['Orientar rotina da sessão e acionar equipe quando sofrimento persistir', NicActivityType::Communication->value, NicPrescriptionFrequency::AsNeeded->value, NicPrescriptionShift::All->value]]],
            'NIC-HD-010' => ['class' => 'C2', 'title' => 'Controle nutricional', 'definition' => 'Apoiar metas nutricionais e identificar sinais de ingestão inadequada em pacientes dialíticos.', 'category' => 'nutrition', 'keywords' => ['nutrição', 'apetite', 'dieta'], 'activities' => [['Registrar queixas alimentares, náuseas e perda de apetite', NicActivityType::Assessment->value, NicPrescriptionFrequency::Weekly->value, NicPrescriptionShift::All->value], ['Encaminhar para nutrição quando metas ou ingestão estiverem prejudicadas', NicActivityType::Communication->value, NicPrescriptionFrequency::AsNeeded->value, NicPrescriptionShift::All->value]]],
            'NIC-HD-011' => ['class' => 'C3', 'title' => 'Monitorização hemodinâmica', 'definition' => 'Observar estabilidade circulatória e resposta clínica durante a terapia dialítica.', 'category' => 'hemodialysis', 'keywords' => ['hemodinâmica', 'hipotensão', 'pressão'], 'activities' => [['Monitorar PA seriada e sintomas de instabilidade', NicActivityType::Monitoring->value, NicPrescriptionFrequency::Every30Minutes->value, NicPrescriptionShift::IntraSession->value], ['Comunicar queda pressórica sintomática ou recorrente', NicActivityType::Communication->value, NicPrescriptionFrequency::AsNeeded->value, NicPrescriptionShift::IntraSession->value]]],
            'NIC-HD-012' => ['class' => 'C3', 'title' => 'Manejo de hipotensão', 'definition' => 'Apoiar condutas assistenciais frente a hipotensão intradialítica conforme protocolo local.', 'category' => 'hemodialysis', 'keywords' => ['hipotensão', 'ultrafiltração', 'sintomas'], 'activities' => [['Identificar sintomas como náusea, sudorese, cãibras ou tontura', NicActivityType::Assessment->value, NicPrescriptionFrequency::AsNeeded->value, NicPrescriptionShift::IntraSession->value], ['Posicionar paciente e acionar enfermeiro responsável conforme rotina', NicActivityType::Procedure->value, NicPrescriptionFrequency::AsNeeded->value, NicPrescriptionShift::IntraSession->value]]],
            'NIC-HD-013' => ['class' => 'C2', 'title' => 'Manejo de hipervolemia', 'definition' => 'Identificar sinais de excesso de volume e apoiar educação para redução de ganho interdialítico.', 'category' => 'hemodialysis', 'keywords' => ['hipervolemia', 'edema', 'dispneia'], 'activities' => [['Avaliar edema, dispneia e ganho acima da meta', NicActivityType::Assessment->value, NicPrescriptionFrequency::EverySession->value, NicPrescriptionShift::PreSession->value], ['Reforçar plano de restrição hídrica validado pela equipe', NicActivityType::Education->value, NicPrescriptionFrequency::EverySession->value, NicPrescriptionShift::PostSession->value]]],
            'NIC-HD-014' => ['class' => 'C1', 'title' => 'Proteção da pele', 'definition' => 'Prevenir lesões por pressão, trauma e prejuízo de integridade cutânea.', 'category' => 'safety', 'keywords' => ['pele', 'lesão', 'integridade'], 'activities' => [['Inspecionar pele, pontos de pressão e área do acesso', NicActivityType::Assessment->value, NicPrescriptionFrequency::EverySession->value, NicPrescriptionShift::All->value], ['Orientar mudança de posição e proteção de áreas vulneráveis', NicActivityType::Prevention->value, NicPrescriptionFrequency::EverySession->value, NicPrescriptionShift::IntraSession->value]]],
            'NIC-HD-015' => ['class' => 'C8', 'title' => 'Documentação de enfermagem', 'definition' => 'Registrar achados, intervenções, comunicação e resposta do paciente com rastreabilidade.', 'category' => 'documentation', 'keywords' => ['registro', 'documentação', 'evolução'], 'activities' => [['Registrar intervenção executada e resposta observada', NicActivityType::Documentation->value, NicPrescriptionFrequency::EverySession->value, NicPrescriptionShift::All->value], ['Sinalizar pendências assistenciais ao próximo turno', NicActivityType::Communication->value, NicPrescriptionFrequency::EveryShift->value, NicPrescriptionShift::All->value]]],
        ];
    }

    private function mappings(): array
    {
        return ['NHD-001' => ['NIC-HD-001' => NicMappingStrength::Primary->value, 'NIC-HD-003' => NicMappingStrength::Strong->value], 'NHD-002' => ['NIC-HD-005' => NicMappingStrength::Primary->value, 'NIC-HD-011' => NicMappingStrength::Strong->value], 'NHD-004' => ['NIC-HD-004' => NicMappingStrength::Primary->value, 'NIC-HD-007' => NicMappingStrength::Strong->value, 'NIC-HD-013' => NicMappingStrength::Strong->value], 'NHD-005' => ['NIC-HD-008' => NicMappingStrength::Primary->value, 'NIC-HD-009' => NicMappingStrength::Moderate->value], 'NHD-006' => ['NIC-HD-009' => NicMappingStrength::Primary->value, 'NIC-HD-007' => NicMappingStrength::Strong->value], 'NHD-003' => ['NIC-HD-006' => NicMappingStrength::Primary->value], 'NHD-008' => ['NIC-HD-014' => NicMappingStrength::Primary->value], 'NHD-009' => ['NIC-HD-010' => NicMappingStrength::Primary->value], 'NHD-010' => ['NIC-HD-011' => NicMappingStrength::Primary->value, 'NIC-HD-012' => NicMappingStrength::Strong->value]];
    }
}
