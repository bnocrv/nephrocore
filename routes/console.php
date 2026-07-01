<?php

use App\Modules\ClinicalProtocols\Jobs\EvaluateClinicalProtocolsJob;
use App\Modules\ClinicalProtocols\Jobs\GenerateClinicalRecommendationsJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new EvaluateClinicalProtocolsJob)->dailyAt('03:30');
Schedule::job(new GenerateClinicalRecommendationsJob)->dailyAt('04:00');
