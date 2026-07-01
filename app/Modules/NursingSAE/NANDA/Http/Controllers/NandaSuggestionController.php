<?php

namespace App\Modules\NursingSAE\NANDA\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\NANDA\Services\NandaSuggestionService;
use App\Policies\NursingSAEPolicy;

class NandaSuggestionController extends Controller
{
    public function __construct(private readonly NursingSAEPolicy $policy, private readonly AuditLogger $audit) {}

    public function __invoke(NursingSAERecord $record, NandaSuggestionService $service)
    {
        abort_unless($this->policy->viewNandaSuggestions(request()->user(), $record), 403);
        $suggestions = $service->suggestForRecord($record);
        $this->audit->info('nursing_sae.nanda_suggestions_viewed', $record, ['count' => count($suggestions)]);

        return response()->json(['suggestions' => $suggestions]);
    }
}
