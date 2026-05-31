<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PatientSearchService
{
    public function search(User $user, array $filters = []): LengthAwarePaginator
    {
        $query = Patient::query()->with('unit')->search($filters['search'] ?? null);

        $query->when(! $user->isMaster() && session('current_unit_id'), fn ($query) => $query->where('unit_id', session('current_unit_id')));
        $query->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status));
        $query->when($filters['gender'] ?? null, fn ($query, string $gender) => $query->where('gender', $gender));
        $query->when($filters['unit_id'] ?? null, fn ($query, int|string $unitId) => $query->where('unit_id', $unitId));
        $query->when($filters['age_range'] ?? null, function ($query, string $range): void {
            [$min, $max] = array_pad(explode('-', $range), 2, null);
            if (is_numeric($min)) {
                $query->whereDate('birth_date', '<=', now()->subYears((int) $min)->toDateString());
            }
            if (is_numeric($max)) {
                $query->whereDate('birth_date', '>=', now()->subYears(((int) $max) + 1)->addDay()->toDateString());
            }
        });

        $sort = in_array($filters['sort'] ?? '', ['full_name', 'registration_number', 'created_at', 'status'], true) ? $filters['sort'] : 'full_name';
        $direction = ($filters['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return $query->orderBy($sort, $direction)->paginate(12)->withQueryString();
    }

    public function metrics(User $user): array
    {
        $base = Patient::query()->when(! $user->isMaster() && session('current_unit_id'), fn ($query) => $query->where('unit_id', session('current_unit_id')));

        return [
            'active' => (clone $base)->active()->count(),
            'inactive' => (clone $base)->where('status', 'inactive')->count(),
            'transferred' => (clone $base)->where('status', 'transferred')->count(),
            'deceased' => (clone $base)->where('status', 'deceased')->count(),
            'new' => (clone $base)->where('created_at', '>=', now()->subDays(30))->count(),
        ];
    }
}
