<?php

namespace App\Http\Middleware;

use App\Modules\Administration\Models\Unit;
use App\Modules\Administration\Services\CurrentUnitService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureUnitContext
{
    public function __construct(private readonly CurrentUnitService $currentUnitService) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if (
            Schema::hasTable('unit_user')
            && Schema::hasColumn('units', 'active')
            && Unit::query()->exists()
            && ! $user->isMaster()
            && $user->activeUnits()->exists()
            && ! $this->currentUnitService->current($user)
        ) {
            abort(403, 'Nenhuma unidade ativa vinculada ao usuário.');
        }

        return $next($request);
    }
}
