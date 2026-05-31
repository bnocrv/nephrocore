<?php

namespace App\Modules\Dialysis\Jobs;

use App\Models\User;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Dialysis\Services\DialysisAdequacyReportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

class GenerateAdequacyReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $unitId, public array $filters = [], public ?int $requestedBy = null)
    {
        $this->onQueue('dialysis-indicators');
    }

    public function handle(DialysisAdequacyReportService $service, NotificationService $notifications): void
    {
        $report = $service->report($this->filters);
        Cache::put('dialysis_adequacy_report:'.$this->unitId.':'.md5(json_encode($this->filters)), $report, now()->addHour());

        if ($this->requestedBy && ($user = User::query()->find($this->requestedBy))) {
            $notifications->notifyUser($user, [
                'title' => 'Relatório de adequação HD pronto',
                'message' => 'O relatório solicitado foi processado e está disponível.',
                'category' => 'dialysis',
                'severity' => 'info',
                'unit_id' => $this->unitId,
                'metadata' => ['filters' => $this->filters],
            ]);
        }
    }
}
