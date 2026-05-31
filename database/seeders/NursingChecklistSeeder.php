<?php

namespace Database\Seeders;

use App\Modules\NursingChecklists\Enums\NursingChecklistContextType;
use App\Modules\NursingChecklists\Enums\NursingChecklistItemType;
use App\Modules\NursingChecklists\Enums\NursingChecklistType;
use App\Modules\NursingChecklists\Models\NursingChecklistTemplate;
use Illuminate\Database\Seeder;

class NursingChecklistSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'name' => 'Checklist Pré-Hemodiálise',
                'code' => 'pre_hd',
                'type' => NursingChecklistType::PreDialysis->value,
                'required_for_session_flow' => true,
                'items' => [
                    ['confirmar identificação do paciente', true, 'sim', true],
                    ['confirmar acesso vascular', true, 'sim', true],
                    ['verificar peso pré', true, null, false],
                    ['verificar PA inicial', true, null, false],
                    ['confirmar prescrição dialítica aplicada', true, 'sim', true],
                    ['verificar máquina/cadeira', true, 'sim', true],
                    ['confirmar ausência de intercorrência prévia crítica', true, 'sim', true],
                ],
            ],
            [
                'name' => 'Checklist Intra-Hemodiálise',
                'code' => 'intra_hd',
                'type' => NursingChecklistType::IntraDialysis->value,
                'required_for_session_flow' => false,
                'items' => [
                    ['verificar sinais vitais', true, null, false],
                    ['verificar queixas', false, null, false],
                    ['verificar alarmes', true, 'sem alarme crítico', true],
                    ['verificar acesso vascular', true, 'sem alteração', true],
                    ['registrar intercorrências', false, null, false],
                ],
            ],
            [
                'name' => 'Checklist Pós-Hemodiálise',
                'code' => 'post_hd',
                'type' => NursingChecklistType::PostDialysis->value,
                'required_for_session_flow' => true,
                'items' => [
                    ['verificar peso pós', true, null, false],
                    ['verificar PA final', true, null, false],
                    ['verificar hemostasia', true, 'adequada', true],
                    ['registrar orientações', true, null, false],
                    ['confirmar liberação do paciente', true, 'sim', true],
                ],
            ],
        ];

        foreach ($templates as $index => $definition) {
            $template = NursingChecklistTemplate::query()->updateOrCreate(
                ['unit_id' => null, 'code' => $definition['code']],
                [
                    'name' => $definition['name'],
                    'description' => 'Template institucional para rotina segura de enfermagem em hemodiálise.',
                    'checklist_type' => $definition['type'],
                    'context_type' => NursingChecklistContextType::HemodialysisSession->value,
                    'active' => true,
                    'requires_signature' => true,
                    'sort_order' => ($index + 1) * 10,
                    'metadata' => ['required_for_session_flow' => $definition['required_for_session_flow']],
                ]
            );

            foreach ($definition['items'] as $itemIndex => [$label, $required, $expected, $blocks]) {
                $template->items()->updateOrCreate(
                    ['label' => $label],
                    [
                        'item_type' => $expected ? NursingChecklistItemType::Confirmation->value : NursingChecklistItemType::Text->value,
                        'required' => $required,
                        'expected_value' => $expected,
                        'blocks_completion' => $blocks,
                        'generates_alert' => $blocks,
                        'sort_order' => ($itemIndex + 1) * 10,
                        'metadata' => ['seeded' => true],
                    ]
                );
            }
        }
    }
}
