<?php

namespace App\Modules\Financial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Financial\Enums\FinancialReportType;
use App\Modules\Financial\Http\Requests\SaveFinancialReportTemplateRequest;
use App\Modules\Financial\Models\FinancialReportTemplate;
use App\Modules\Financial\Services\FinancialReportTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialReportTemplateController extends Controller
{
    public function index(Request $r): View
    {
        abort_unless($r->user()->hasPermission('financial_reports.view'), 403);

        return view('pages.financial.reports.templates.index', ['templates' => FinancialReportTemplate::query()->forCurrentUnit()->orWhereNull('unit_id')->orderBy('sort_order')->paginate(30)]);
    }

    public function create(Request $r): View
    {
        abort_unless($r->user()->hasPermission('financial_reports.manage_templates'), 403);

        return view('pages.financial.reports.templates.create', ['types' => FinancialReportType::cases()]);
    }

    public function store(SaveFinancialReportTemplateRequest $r, FinancialReportTemplateService $s): RedirectResponse
    {
        $s->create($r->validated(), $r->user());

        return redirect()->route('financial.reports.templates.index')->with('success', 'Template criado.');
    }

    public function show(Request $r, FinancialReportTemplate $template): View
    {
        $this->authorize('view', $template);

        return view('pages.financial.reports.templates.show', compact('template'));
    }

    public function edit(Request $r, FinancialReportTemplate $template): View
    {
        $this->authorize('update', $template);

        return view('pages.financial.reports.templates.edit', ['template' => $template, 'types' => FinancialReportType::cases()]);
    }

    public function update(SaveFinancialReportTemplateRequest $r, FinancialReportTemplate $template, FinancialReportTemplateService $s): RedirectResponse
    {
        $this->authorize('update', $template);
        $s->update($template, $r->validated(), $r->user());

        return redirect()->route('financial.reports.templates.show', $template)->with('success', 'Template atualizado.');
    }
}
