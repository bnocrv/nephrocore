<?php

namespace App\Modules\InsuranceBilling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\InsurancePlan;
use App\Modules\Billing\Models\InsuranceProvider;
use App\Modules\InsuranceBilling\Enums\InsuranceBillingBatchStatus;
use App\Modules\InsuranceBilling\Models\InsuranceBillingBatch;
use App\Modules\InsuranceBilling\Models\TissVersion;
use App\Modules\InsuranceBilling\Services\InsuranceBillingBatchService;
use App\Modules\InsuranceBilling\Services\InsuranceBillingExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InsuranceBillingBatchController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('insurance_billing_batches.view'), 403);

        return view('pages.insurance-billing.batches.index', [
            'batches' => InsuranceBillingBatch::query()->forCurrentUnit()->latest()->paginate(),
        ]);
    }

    public function create(): View
    {
        return view('pages.insurance-billing.batches.create', [
            'providers' => InsuranceProvider::active()->get(),
            'plans' => InsurancePlan::active()->get(),
            'versions' => TissVersion::query()->where('active', true)->get(),
        ]);
    }

    public function store(Request $request, InsuranceBillingBatchService $service): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('insurance_billing_batches.create'), 403);

        $batch = $service->create($request->validate([
            'insurance_provider_id' => 'required|exists:insurance_providers,id',
            'insurance_plan_id' => 'nullable|exists:insurance_plans,id',
            'tiss_version_id' => 'nullable|exists:tiss_versions,id',
            'competence_month' => 'required|integer',
            'competence_year' => 'required|integer',
        ]), $request->user());

        return redirect()->route('insurance-billing.batches.show', $batch)
            ->with('success', 'Lote criado e pronto para validação.');
    }

    public function show(InsuranceBillingBatch $batch): View
    {
        return view('pages.insurance-billing.batches.show', [
            'batch' => $batch->load(['guides', 'exports', 'glosses']),
        ]);
    }

    public function validateBatch(Request $request, InsuranceBillingBatch $batch, InsuranceBillingBatchService $service): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('insurance_billing_batches.validate'), 403);

        $service->validate($batch);

        return back()->with('success', 'Lote validado com sucesso.');
    }

    public function export(Request $request, InsuranceBillingBatch $batch, InsuranceBillingExportService $service): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('insurance_billing_batches.export'), 403);

        $service->xml($batch, $request->user());

        return back()->with('success', 'Arquivo de exportação gerado.');
    }

    public function submit(Request $request, InsuranceBillingBatch $batch): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('insurance_billing_batches.submit'), 403);

        $batch->forceFill([
            'status' => InsuranceBillingBatchStatus::Submitted,
            'submitted_at' => now(),
            'submitted_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ])->save();

        return back()->with('success', 'Lote marcado como enviado.');
    }

    public function cancel(Request $request, InsuranceBillingBatch $batch): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('insurance_billing_batches.cancel'), 403);

        $batch->forceFill([
            'status' => InsuranceBillingBatchStatus::Cancelled,
            'notes' => trim(($batch->notes ? $batch->notes."\n" : '').($request->input('reason') ?: 'Cancelado pela operação.')),
            'updated_by' => $request->user()->id,
        ])->save();

        return back()->with('success', 'Lote cancelado.');
    }

    public function close(Request $request, InsuranceBillingBatch $batch, InsuranceBillingBatchService $service): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('insurance_billing_batches.close'), 403);

        $service->close($batch, $request->user());

        return back()->with('success', 'Lote fechado.');
    }
}
