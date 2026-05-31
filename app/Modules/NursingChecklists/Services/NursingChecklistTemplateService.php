<?php

namespace App\Modules\NursingChecklists\Services;

use App\Models\User;
use App\Modules\NursingChecklists\Models\NursingChecklistTemplate;
use App\Modules\NursingChecklists\Models\NursingChecklistTemplateItem;
use Illuminate\Support\Facades\DB;

class NursingChecklistTemplateService
{
    public function create(array $data, User $actor): NursingChecklistTemplate
    {
        return DB::transaction(fn (): NursingChecklistTemplate => NursingChecklistTemplate::query()
            ->create($data + ['created_by' => $actor->id, 'updated_by' => $actor->id])
            ->refresh());
    }

    public function update(NursingChecklistTemplate $template, array $data, User $actor): NursingChecklistTemplate
    {
        $template->fill($data + ['updated_by' => $actor->id])->save();

        return $template->refresh();
    }

    public function createItem(NursingChecklistTemplate $template, array $data): NursingChecklistTemplateItem
    {
        return $template->items()->create($data)->refresh();
    }

    public function updateItem(NursingChecklistTemplateItem $item, array $data): NursingChecklistTemplateItem
    {
        $item->fill($data)->save();

        return $item->refresh();
    }
}
