<?php

namespace App\Modules\NursingChecklists\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\NursingChecklists\Enums\NursingChecklistContextType;
use App\Modules\NursingChecklists\Enums\NursingChecklistItemType;
use App\Modules\NursingChecklists\Enums\NursingChecklistType;
use App\Modules\NursingChecklists\Http\Requests\StoreNursingChecklistTemplateItemRequest;
use App\Modules\NursingChecklists\Http\Requests\StoreNursingChecklistTemplateRequest;
use App\Modules\NursingChecklists\Http\Requests\UpdateNursingChecklistTemplateRequest;
use App\Modules\NursingChecklists\Models\NursingChecklistTemplate;
use App\Modules\NursingChecklists\Models\NursingChecklistTemplateItem;
use App\Modules\NursingChecklists\Services\NursingChecklistSearchService;
use App\Modules\NursingChecklists\Services\NursingChecklistTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NursingChecklistTemplateController extends Controller
{
    public function index(Request $request, NursingChecklistSearchService $search): View
    {
        return view('pages.clinical.nursing.checklists.templates.index', [
            'templates' => $search->templates($request->all()),
            'types' => NursingChecklistType::cases(),
        ]);
    }

    public function create(): View
    {
        return view('pages.clinical.nursing.checklists.templates.create', $this->form(new NursingChecklistTemplate()));
    }

    public function store(StoreNursingChecklistTemplateRequest $request, NursingChecklistTemplateService $service): RedirectResponse
    {
        $template = $service->create($request->validated(), $request->user());

        return redirect()->route('clinical.nursing.checklists.templates.show', $template)->with('success', 'Template criado.');
    }

    public function show(NursingChecklistTemplate $template): View
    {
        return view('pages.clinical.nursing.checklists.templates.show', $this->form($template->load('items', 'runs')));
    }

    public function edit(NursingChecklistTemplate $template): View
    {
        return view('pages.clinical.nursing.checklists.templates.edit', $this->form($template));
    }

    public function update(UpdateNursingChecklistTemplateRequest $request, NursingChecklistTemplate $template, NursingChecklistTemplateService $service): RedirectResponse
    {
        $service->update($template, $request->validated(), $request->user());

        return redirect()->route('clinical.nursing.checklists.templates.show', $template)->with('success', 'Template atualizado.');
    }

    public function storeItem(StoreNursingChecklistTemplateItemRequest $request, NursingChecklistTemplate $template, NursingChecklistTemplateService $service): RedirectResponse
    {
        $service->createItem($template, $request->validated());

        return back()->with('success', 'Item incluído no checklist.');
    }

    public function updateItem(StoreNursingChecklistTemplateItemRequest $request, NursingChecklistTemplate $template, NursingChecklistTemplateItem $item, NursingChecklistTemplateService $service): RedirectResponse
    {
        abort_unless($item->template_id === $template->id, 404);
        $service->updateItem($item, $request->validated());

        return back()->with('success', 'Item atualizado.');
    }

    private function form(NursingChecklistTemplate $template): array
    {
        return [
            'template' => $template,
            'types' => NursingChecklistType::cases(),
            'contexts' => NursingChecklistContextType::cases(),
            'itemTypes' => NursingChecklistItemType::cases(),
        ];
    }
}
