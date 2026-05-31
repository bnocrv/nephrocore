<?php

namespace App\Http\Controllers\Admin\Dialysis;

use App\Http\Controllers\Controller;
use App\Models\Dialysis\DialysisSession;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DialysisSessionController extends Controller
{
    public function index(Request $request): View
    {
        $sessions = DialysisSession::query()
            ->with(['patient', 'unit', 'room', 'equipment', 'responsibleProfessional', 'incidents'])
            ->when($request->string('status')->toString(), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->date('date'), fn ($query, string $date) => $query->whereDate('started_at', $date))
            ->latest('started_at')
            ->paginate(12)
            ->withQueryString();

        return view('dialysis.sessions.index', [
            'sessions' => $sessions,
            'status' => $request->string('status')->toString(),
            'date' => $request->string('date')->toString(),
            'statuses' => ['planned', 'waiting', 'in_progress', 'completed', 'interrupted', 'cancelled'],
        ]);
    }

    public function show(DialysisSession $session): View
    {
        $session->load(['patient', 'unit', 'room', 'equipment', 'responsibleProfessional', 'incidents.reporter', 'medications']);

        return view('dialysis.sessions.show', compact('session'));
    }
}
