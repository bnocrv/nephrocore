<?php

namespace App\Modules\NursingSAE\NIC\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\NursingSAE\NIC\Http\Requests\SearchNicCatalogRequest;
use App\Modules\NursingSAE\NIC\Models\NicIntervention;
use App\Modules\NursingSAE\NIC\Services\NicCatalogService;

class NicCatalogController extends Controller
{
    public function __construct(private readonly NicCatalogService $catalog, private readonly AuditLogger $audit) {}

    public function index(SearchNicCatalogRequest $request)
    {
        $this->audit->info('nursing_sae.nic_catalog_viewed', $request->user(), [], $request);
        $data = ['domains' => $this->catalog->listDomains(), 'classes' => $this->catalog->listClasses($request->integer('domain_id') ?: null), 'interventions' => $this->catalog->searchInterventions($request->validated())];

        return $request->wantsJson() ? response()->json($data) : view('pages.nursing-sae.nic.index', $data);
    }

    public function data(SearchNicCatalogRequest $request)
    {
        return response()->json(['interventions' => $this->catalog->searchInterventions($request->validated())]);
    }

    public function show(NicIntervention $intervention)
    {
        $this->audit->info('nursing_sae.nic_intervention_viewed', $intervention);

        return response()->json($this->catalog->getInterventionDetail($intervention));
    }
}
