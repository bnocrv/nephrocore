<?php

namespace App\Modules\Pharmacy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Pharmacy\Http\Requests\StorePharmacyInterventionRequest;
use App\Modules\Pharmacy\Models\PharmacyPrescriptionReview;
use App\Modules\Pharmacy\Services\PharmacyInterventionService;
use App\Modules\Pharmacy\Services\PharmacyPrescriptionReviewService;
use App\Modules\Pharmacy\Services\PharmacySearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PharmacyPrescriptionReviewController extends Controller
{
    public function index(Request $r, PharmacySearchService $s): View
    {
        $this->authorize('viewAny', PharmacyPrescriptionReview::class);

        return view('pages.pharmacy.reviews.index', ['reviews' => $s->reviews($r->all())]);
    }

    public function show(PharmacyPrescriptionReview $review): View
    {
        $this->authorize('view', $review);

        return view('pages.pharmacy.reviews.show', ['review' => $review->load(['patient', 'prescription.items', 'interventions'])]);
    }

    public function approve(Request $r, PharmacyPrescriptionReview $review, PharmacyPrescriptionReviewService $s): RedirectResponse
    {
        $this->authorize('approve', $review);
        $s->approve($review, $r->user(), $r);

        return back()->with('success', 'Prescrição aprovada pela farmácia.');
    }

    public function reject(Request $r, PharmacyPrescriptionReview $review, PharmacyPrescriptionReviewService $s): RedirectResponse
    {
        $this->authorize('reject', $review);
        $s->reject($review, $r->user(), $r->string('notes')->toString(), $r);

        return back()->with('success', 'Revisão rejeitada.');
    }

    public function intervention(StorePharmacyInterventionRequest $r, PharmacyPrescriptionReview $review, PharmacyInterventionService $s): RedirectResponse
    {
        $s->create($r->validated() + ['unit_id' => $review->unit_id, 'patient_id' => $review->patient_id, 'prescription_id' => $review->prescription_id, 'review_id' => $review->id], $r->user(), $r);

        return back()->with('success', 'Intervenção criada.');
    }
}
