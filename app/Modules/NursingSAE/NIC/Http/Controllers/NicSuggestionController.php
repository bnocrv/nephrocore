<?php

namespace App\Modules\NursingSAE\NIC\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\NIC\Services\NicSuggestionService;
use App\Policies\NursingSAEPolicy;

class NicSuggestionController extends Controller
{
    public function __construct(private readonly NursingSAEPolicy $policy, private readonly AuditLogger $audit) {}

    public function __invoke(NursingSAERecord $record, NicSuggestionService $service)
    {
        abort_unless($this->policy->viewNicSuggestions(request()->user(), $record), 403);
        $suggestions = $service->suggestForRecord($record);
        $this->audit->info('nursing_sae.nic_suggestions_viewed', $record, ['count' => $suggestions->count()]);

        return response()->json(['suggestions' => $suggestions]);
    }
}
