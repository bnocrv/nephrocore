<?php

namespace App\Modules\NursingSAE\NANDA\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\NursingSAE\NANDA\Http\Requests\SearchNandaCatalogRequest;
use App\Modules\NursingSAE\NANDA\Models\NandaDiagnosis;
use App\Modules\NursingSAE\NANDA\Services\NandaCatalogService;
use App\Policies\NursingSAEPolicy;

class NandaCatalogController extends Controller
{
    public function __construct(private readonly NursingSAEPolicy $policy, private readonly AuditLogger $audit) {}

    public function index(SearchNandaCatalogRequest $request, NandaCatalogService $service)
    {
        abort_unless($this->policy->viewNandaCatalog($request->user()), 403);
        $this->audit->info('nursing_sae.nanda_catalog_viewed', $request->user(), []);
        $domains = $service->listDomains();
        $diagnoses = $service->searchDiagnoses($request->validated());

        return $request->wantsJson() ? response()->json(compact('domains', 'diagnoses')) : view('pages.nursing-sae.nanda.index', compact('domains', 'diagnoses'));
    }

    public function data(SearchNandaCatalogRequest $request, NandaCatalogService $service)
    {
        abort_unless($this->policy->viewNandaCatalog($request->user()), 403);

        return response()->json(['domains' => $service->listDomains(), 'diagnoses' => $service->searchDiagnoses($request->validated())]);
    }

    public function show(NandaDiagnosis $diagnosis, NandaCatalogService $service)
    {
        abort_unless($this->policy->viewNandaCatalog(request()->user()), 403);

        return response()->json($service->getDiagnosisDetail($diagnosis));
    }
}
