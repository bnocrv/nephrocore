<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Http\Requests\StoreProfessionalShiftSwapRequest;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Models\ProfessionalRosterShift;
use App\Modules\Administration\Models\ProfessionalShiftSwapRequest;
use App\Modules\Administration\Services\ProfessionalShiftSwapService;

class ProfessionalShiftSwapController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', ProfessionalShiftSwapRequest::class);

        return view('pages.administration.shift-swaps.index', ['swaps' => ProfessionalShiftSwapRequest::query()->forCurrentUnit()->with(['originalShift', 'requesterProfessional', 'substituteProfessional'])->latest()->paginate(20), 'shifts' => ProfessionalRosterShift::query()->forCurrentUnit()->active()->with('professional')->get(), 'professionals' => HealthcareProfessional::query()->active()->get()]);
    }

    public function store(StoreProfessionalShiftSwapRequest $r, ProfessionalShiftSwapService $s)
    {
        $this->authorize('create', ProfessionalShiftSwapRequest::class);
        $shift = ProfessionalRosterShift::query()->findOrFail($r->validated('original_shift_id'));
        $s->request($shift, $r->validated(), $r->user());

        return back();
    }

    public function approve(ProfessionalShiftSwapRequest $swap, ProfessionalShiftSwapService $s)
    {
        $this->authorize('approve', $swap);
        $s->approve($swap, request()->user(), request('approver_notes'));

        return back();
    }

    public function reject(ProfessionalShiftSwapRequest $swap, ProfessionalShiftSwapService $s)
    {
        $this->authorize('approve', $swap);
        $s->reject($swap, request()->user(), request('approver_notes'));

        return back();
    }

    public function cancel(ProfessionalShiftSwapRequest $swap, ProfessionalShiftSwapService $s)
    {
        $s->cancel($swap, request()->user());

        return back();
    }
}
