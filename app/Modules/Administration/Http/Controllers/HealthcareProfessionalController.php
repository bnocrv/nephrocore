<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Administration\Enums\HealthcareProfessionalStatus;
use App\Modules\Administration\Enums\HealthcareProfessionalType;
use App\Modules\Administration\Enums\ProfessionalCouncil;
use App\Modules\Administration\Http\Requests\StoreHealthcareProfessionalRequest;
use App\Modules\Administration\Http\Requests\UpdateHealthcareProfessionalRequest;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Models\Unit;
use App\Modules\Administration\Services\HealthcareProfessionalService;
use App\Modules\Administration\Services\ProfessionalSearchService;
use App\Modules\Administration\Services\ProfessionalSummaryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HealthcareProfessionalController extends Controller
{
    public function index(Request $r, ProfessionalSearchService $s): View
    {
        $this->authorize('viewAny', HealthcareProfessional::class);

        return view('pages.administration.professionals.index', ['professionals' => $s->paginate($r->only(['search', 'professional_type', 'primary_council', 'professional_status', 'unit_id']))] + $this->formOptions());
    }

    public function create(): View
    {
        $this->authorize('create', HealthcareProfessional::class);

        return view('pages.administration.professionals.create', $this->formOptions() + ['professional' => new HealthcareProfessional]);
    }

    public function store(StoreHealthcareProfessionalRequest $r, HealthcareProfessionalService $s): RedirectResponse
    {
        $p = $s->create($r->validated() + ['active' => $r->boolean('active', true)], $r->user());

        return redirect()->route('administration.professionals.show', $p)->with('success', 'Profissional cadastrado.');
    }

    public function show(HealthcareProfessional $professional, ProfessionalSummaryService $s): View
    {
        $this->authorize('view', $professional);

        return view('pages.administration.professionals.show', $s->for($professional) + $this->formOptions());
    }

    public function edit(HealthcareProfessional $professional): View
    {
        $this->authorize('update', $professional);

        return view('pages.administration.professionals.edit', $this->formOptions() + ['professional' => $professional]);
    }

    public function update(UpdateHealthcareProfessionalRequest $r, HealthcareProfessional $professional, HealthcareProfessionalService $s): RedirectResponse
    {
        $s->update($professional, $r->validated() + ['active' => $r->boolean('active')], $r->user());

        return redirect()->route('administration.professionals.show', $professional)->with('success', 'Profissional atualizado.');
    }

    private function formOptions(): array
    {
        return ['types' => HealthcareProfessionalType::cases(), 'statuses' => HealthcareProfessionalStatus::cases(), 'councils' => ProfessionalCouncil::cases(), 'units' => Unit::query()->active()->orderBy('name')->get(), 'users' => User::query()->active()->orderBy('first_name')->get()];
    }
}
