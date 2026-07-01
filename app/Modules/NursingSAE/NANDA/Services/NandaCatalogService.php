<?php

namespace App\Modules\NursingSAE\NANDA\Services;

use App\Modules\NursingSAE\NANDA\Models\NandaClass;
use App\Modules\NursingSAE\NANDA\Models\NandaDiagnosis;
use App\Modules\NursingSAE\NANDA\Models\NandaDomain;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class NandaCatalogService
{
    public function listDomains()
    {
        return NandaDomain::query()->where('active', true)->with('classes')->orderBy('sort_order')->orderBy('code')->get();
    }

    public function listClasses(?int $domainId = null)
    {
        return NandaClass::query()->where('active', true)->when($domainId, fn ($q) => $q->where('domain_id', $domainId))->orderBy('sort_order')->orderBy('code')->get();
    }

    public function searchDiagnoses(array $filters = []): LengthAwarePaginator
    {
        return NandaDiagnosis::query()->with(['domain', 'nandaClass', 'indicators'])->where('active', true)->when($filters['q'] ?? null, function ($q, $term) {
            $q->where(fn ($w) => $w->where('code', 'like', "%{$term}%")->orWhere('title', 'like', "%{$term}%")->orWhere('keywords_json', 'like', "%{$term}%"));
        })->when($filters['domain_id'] ?? null, fn ($q, $v) => $q->where('domain_id', $v))->when($filters['class_id'] ?? null, fn ($q, $v) => $q->where('class_id', $v))->when($filters['diagnostic_type'] ?? null, fn ($q, $v) => $q->where('diagnostic_type', $v))->orderBy('code')->paginate(20)->withQueryString();
    }

    public function getDiagnosisDetail(NandaDiagnosis $diagnosis): NandaDiagnosis
    {
        return $diagnosis->load(['domain', 'nandaClass', 'indicators']);
    }

    public function getIndicators(NandaDiagnosis $diagnosis)
    {
        return $diagnosis->indicators()->where('active', true)->orderBy('indicator_type')->get();
    }

    public function getSuggestedByClinicalContext(array $context)
    {
        return app(NandaSuggestionService::class)->suggestFromContext($context);
    }
}
