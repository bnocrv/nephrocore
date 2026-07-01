<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\InsuranceBilling\Models\InsuranceBillingGuide;
use App\Shared\Support\RbacMatrix;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GlobalSearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $term = trim($request->string('q')->toString());
        $user = $request->user();

        return view('pages.search.index', [
            'term' => $term,
            'patients' => $term === '' ? collect() : $this->patients($user, $term),
            'sessions' => $term === '' ? collect() : $this->sessions($user, $term),
            'guides' => $term === '' ? collect() : $this->guides($user, $term),
            'modules' => $term === '' ? collect() : $this->modules($user, $term),
        ]);
    }

    private function patients(User $user, string $term): Collection
    {
        if (! $user->hasPermission('patients.view')) {
            return collect();
        }

        return Patient::query()
            ->when(! $user->isMaster() && session('current_unit_id'), fn (Builder $query) => $query->where('unit_id', session('current_unit_id')))
            ->search($term)
            ->latest('updated_at')
            ->limit(8)
            ->get()
            ->map(fn (Patient $patient): array => [
                'title' => $patient->display_name,
                'subtitle' => collect([$patient->registration_number, $patient->formatted_cpf, $patient->formatted_phone])->filter()->implode(' · '),
                'href' => route('clinical.patients.show', $patient),
                'icon' => 'users',
            ]);
    }

    private function sessions(User $user, string $term): Collection
    {
        if (! $user->hasPermission('hemodialysis_sessions.view')) {
            return collect();
        }

        return HemodialysisSession::query()
            ->with('patient')
            ->when(! $user->isMaster() && session('current_unit_id'), fn (Builder $query) => $query->where('unit_id', session('current_unit_id')))
            ->where(function (Builder $query) use ($term): void {
                $query->where('session_number', 'like', "%{$term}%")
                    ->orWhere('status', 'like', "%{$term}%")
                    ->orWhereHas('patient', fn (Builder $query) => $query->search($term));
            })
            ->latest('session_date')
            ->limit(8)
            ->get()
            ->map(fn (HemodialysisSession $session): array => [
                'title' => $session->session_number ?: 'Sessão HD #'.$session->id,
                'subtitle' => collect([$session->patient?->display_name, $session->session_date?->format('d/m/Y'), $session->display_status])->filter()->implode(' · '),
                'href' => route('dialysis.sessions.show', $session),
                'icon' => 'heart-pulse',
            ]);
    }

    private function guides(User $user, string $term): Collection
    {
        if (! $user->hasPermission('insurance_billing_guides.view')) {
            return collect();
        }

        return InsuranceBillingGuide::query()
            ->with('patient')
            ->when(! $user->isMaster() && session('current_unit_id'), fn (Builder $query) => $query->where('unit_id', session('current_unit_id')))
            ->where(function (Builder $query) use ($term): void {
                $query->where('guide_number', 'like', "%{$term}%")
                    ->orWhere('provider_guide_number', 'like', "%{$term}%")
                    ->orWhere('operator_guide_number', 'like', "%{$term}%")
                    ->orWhereHas('patient', fn (Builder $query) => $query->search($term));
            })
            ->latest('updated_at')
            ->limit(8)
            ->get()
            ->map(fn (InsuranceBillingGuide $guide): array => [
                'title' => $guide->guide_number ?: 'Guia #'.$guide->id,
                'subtitle' => collect([$guide->patient?->display_name, $guide->status?->label(), $guide->service_date?->format('d/m/Y')])->filter()->implode(' · '),
                'href' => route('insurance-billing.guides.show', $guide),
                'icon' => 'file-text',
            ]);
    }

    private function modules(User $user, string $term): Collection
    {
        $needle = Str::lower($term);

        return collect(RbacMatrix::navigation())
            ->filter(fn (array $item): bool => $user->hasPermission($item['permission']))
            ->filter(function (array $item) use ($needle): bool {
                return Str::contains(Str::lower($item['label']), $needle)
                    || Str::contains(Str::lower($item['key']), $needle)
                    || Str::contains(Str::lower($item['badge'] ?? ''), $needle);
            })
            ->take(8)
            ->map(fn (array $item): array => [
                'title' => $item['label'],
                'subtitle' => 'Módulo'.(! empty($item['badge']) ? ' · '.$item['badge'] : ''),
                'href' => $item['href'],
                'icon' => $item['icon'],
            ])
            ->values();
    }
}
