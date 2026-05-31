<?php

namespace App\Modules\NursingChecklists\Enums;

enum NursingChecklistType: string
{
    case PreDialysis = 'pre_dialysis';
    case IntraDialysis = 'intra_dialysis';
    case PostDialysis = 'post_dialysis';
    case VascularAccess = 'vascular_access';
    case MachineSafety = 'machine_safety';
    case MedicationSafety = 'medication_safety';
    case Emergency = 'emergency';
    case General = 'general';

    public function label(): string
    {
        return match ($this) {
            self::PreDialysis => 'Pré-hemodiálise',
            self::IntraDialysis => 'Intra-hemodiálise',
            self::PostDialysis => 'Pós-hemodiálise',
            self::VascularAccess => 'Acesso vascular',
            self::MachineSafety => 'Segurança de máquina/cadeira',
            self::MedicationSafety => 'Segurança medicamentosa',
            self::Emergency => 'Emergência',
            self::General => 'Geral',
        };
    }
}
