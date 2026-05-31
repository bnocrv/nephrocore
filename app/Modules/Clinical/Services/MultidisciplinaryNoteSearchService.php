<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Models\MultidisciplinaryNote;
use App\Modules\Clinical\Models\Patient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MultidisciplinaryNoteSearchService
{
    public function paginate(Patient $patient, array $filters, ?User $user = null, int $perPage = 12): LengthAwarePaginator
    {
        return MultidisciplinaryNote::query()
            ->with(['createdBy', 'finalizedBy', 'corrections'])
            ->where('patient_id', $patient->id)
            ->where('unit_id', $patient->unit_id)
            ->when($user && ! $user->hasPermission('multidisciplinary_notes.view_confidential'), fn ($query) => $query->where('confidentiality_level', '!=', 'confidential'))
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(fn ($query) => $query->where('title', 'like', "%{$search}%")->orWhere('assessment', 'like', "%{$search}%")->orWhere('plan', 'like', "%{$search}%")->orWhere('professional_notes', 'like', "%{$search}%")))
            ->when($filters['discipline'] ?? null, fn ($query, string $discipline) => $query->where('discipline', $discipline))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['confidentiality_level'] ?? null, fn ($query, string $level) => $query->where('confidentiality_level', $level))
            ->when($filters['important'] ?? null, fn ($query) => $query->where('is_important', true))
            ->when($filters['follow_up'] ?? null, fn ($query) => $query->where('requires_follow_up', true))
            ->when($filters['professional_id'] ?? null, fn ($query, int|string $id) => $query->where('created_by', $id))
            ->when($filters['from'] ?? null, fn ($query, string $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, string $to) => $query->whereDate('created_at', '<=', $to))
            ->latestFirst()
            ->paginate($perPage)
            ->withQueryString();
    }
}
