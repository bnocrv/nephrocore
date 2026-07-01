<?php

namespace App\Modules\Scheduling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Scheduling\Enums\SchedulingContextType;
use App\Modules\Scheduling\Enums\SchedulingRuleType;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use App\Modules\Scheduling\Http\Requests\StoreSchedulingRuleRequest;
use App\Modules\Scheduling\Http\Requests\UpdateSchedulingRuleRequest;
use App\Modules\Scheduling\Models\SchedulingRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchedulingRuleController extends Controller
{
    public function index(Request $request): View
    {
        return view('pages.scheduling.rules.index', ['rules' => SchedulingRule::query()->forCurrentUnit()->orderBy('sort_order')->paginate(20)]);
    }

    public function create(): View
    {
        return view('pages.scheduling.rules.create', $this->form(new SchedulingRule));
    }

    public function store(StoreSchedulingRuleRequest $request): RedirectResponse
    {
        $rule = SchedulingRule::query()->create($request->validated() + ['created_by' => $request->user()->id, 'updated_by' => $request->user()->id]);

        return redirect()->route('scheduling.rules.show', $rule)->with('success', 'Regra criada.');
    }

    public function show(SchedulingRule $rule): View
    {
        return view('pages.scheduling.rules.show', ['rule' => $rule]);
    }

    public function edit(SchedulingRule $rule): View
    {
        return view('pages.scheduling.rules.edit', $this->form($rule));
    }

    public function update(UpdateSchedulingRuleRequest $request, SchedulingRule $rule): RedirectResponse
    {
        $rule->fill($request->validated() + ['updated_by' => $request->user()->id])->save();

        return redirect()->route('scheduling.rules.show', $rule)->with('success', 'Regra atualizada.');
    }

    private function form(SchedulingRule $rule): array
    {
        return ['rule' => $rule, 'types' => SchedulingRuleType::cases(), 'contexts' => SchedulingContextType::cases(), 'severities' => SchedulingSeverity::cases()];
    }
}
