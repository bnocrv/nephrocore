<?php

namespace App\Modules\NursingSAE\NIC\Services;

use App\Modules\NursingSAE\NANDA\Models\NandaDiagnosis;
use App\Modules\NursingSAE\NIC\Models\NicClass;
use App\Modules\NursingSAE\NIC\Models\NicDomain;
use App\Modules\NursingSAE\NIC\Models\NicIntervention;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class NicCatalogService
{
    public function listDomains()
    {
        return NicDomain::query()->where('active', true)->with('classes')->orderBy('sort_order')->orderBy('code')->get();
    }

    public function listClasses(?int $domainId = null)
    {
        return NicClass::query()->where('active', true)->when($domainId, fn ($q) => $q->where('domain_id', $domainId))->orderBy('sort_order')->orderBy('code')->get();
    }

    public function searchInterventions(array $filters = []): LengthAwarePaginator
    {
        return NicIntervention::query()->with(['domain', 'nicClass', 'activities', 'mappings.nandaDiagnosis'])->where('active', true)->when($filters['q'] ?? null, function ($q, $term) {
            $q->where(fn ($w) => $w->where('code', 'like', "%{$term}%")->orWhere('title', 'like', "%{$term}%")->orWhere('definition', 'like', "%{$term}%")->orWhere('keywords_json', 'like', "%{$term}%")->orWhereHas('activities', fn ($a) => $a->where('description', 'like', "%{$term}%")));
        })->when($filters['domain_id'] ?? null, fn ($q, $v) => $q->where('domain_id', $v))->when($filters['class_id'] ?? null, fn ($q, $v) => $q->where('class_id', $v))->when($filters['nanda_diagnosis_id'] ?? null, fn ($q, $v) => $q->whereHas('mappings', fn ($m) => $m->where('nanda_diagnosis_id', $v)->where('active', true)))->orderBy('code')->paginate(20)->withQueryString();
    }

    public function getInterventionDetail(NicIntervention $intervention): NicIntervention
    {
        return $intervention->load(['domain', 'nicClass', 'activities', 'mappings.nandaDiagnosis']);
    }

    public function getActivities(NicIntervention $intervention)
    {
        return $intervention->activities()->where('active', true)->orderBy('sort_order')->get();
    }

    public function getByNandaDiagnosis(NandaDiagnosis|int $diagnosis)
    {
        $id = $diagnosis instanceof NandaDiagnosis ? $diagnosis->id : $diagnosis;

        return NicIntervention::query()->with(['activities', 'mappings' => fn ($q) => $q->where('nanda_diagnosis_id', $id)])->whereHas('mappings', fn ($q) => $q->where('nanda_diagnosis_id', $id)->where('active', true))->where('active', true)->get();
    }
}
