<?php

namespace App\Modules\NursingChecklists\Services;

use App\Modules\NursingChecklists\Enums\NursingChecklistItemStatus;
use App\Modules\NursingChecklists\Models\NursingChecklistRun;

class NursingChecklistValidationService
{
    public function completionProblems(NursingChecklistRun $run): array
    {
        $run->loadMissing('runItems.templateItem');
        $problems = [];

        foreach ($run->runItems as $item) {
            if ($item->templateItem?->required && $item->status === NursingChecklistItemStatus::Pending->value) {
                $problems[] = "{$item->templateItem->label}: obrigatório pendente";
            }

            if ($item->templateItem?->blocks_completion && $item->status === NursingChecklistItemStatus::Failed->value) {
                $problems[] = "{$item->templateItem->label}: falha crítica bloqueante";
            }
        }

        return $problems;
    }

    public function hasBlockingFailure(NursingChecklistRun $run): bool
    {
        return $this->completionProblems($run) !== [];
    }
}
