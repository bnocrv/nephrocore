<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new \App\Modules\ClinicalProtocols\Jobs\EvaluateClinicalProtocolsJob())->dailyAt('03:30');
Schedule::job(new \App\Modules\ClinicalProtocols\Jobs\GenerateClinicalRecommendationsJob())->dailyAt('04:00');
