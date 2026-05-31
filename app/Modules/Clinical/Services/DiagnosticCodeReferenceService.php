<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Enums\DiagnosticCodeSystem;
use App\Modules\Clinical\Models\DiagnosticCodeReference;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class DiagnosticCodeReferenceService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function search(array $filters = [], ?Request $request = null): LengthAwarePaginator
    {
        $query = DiagnosticCodeReference::query()
            ->active()
            ->when($filters['code_system'] ?? null, fn ($query, string $system) => $query->where('code_system', $system))
            ->search($filters['q'] ?? $filters['search'] ?? null)
            ->orderBy('code_system')
            ->orderBy('code');

        if ($request?->user()) {
            $this->auditLogger->log([
                'event' => 'diagnostic_codes.searched',
                'metadata' => ['code_system' => $filters['code_system'] ?? null, 'q' => $filters['q'] ?? $filters['search'] ?? null],
                'request' => $request,
            ]);
        }

        return $query->paginate((int) ($filters['per_page'] ?? 12))->withQueryString();
    }

    public function createCustom(array $data): DiagnosticCodeReference
    {
        return DiagnosticCodeReference::query()->firstOrCreate(
            ['code_system' => DiagnosticCodeSystem::Custom->value, 'code' => $data['code']],
            ['short_description' => $data['short_description'], 'full_description' => $data['full_description'] ?? null, 'category' => $data['category'] ?? 'Customizado', 'active' => true]
        );
    }
}
