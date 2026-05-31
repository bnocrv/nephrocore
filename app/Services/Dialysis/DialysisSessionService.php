<?php

namespace App\Services\Dialysis;

use App\Models\Dialysis\DialysisSession;

class DialysisSessionService
{
    public function start(DialysisSession $session): DialysisSession
    {
        $session->update([
            'started_at' => now(),
            'status' => 'in_progress',
        ]);

        return $session;
    }
}
