<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('fuel:sync --province=RO,VE,PD,VR,VI,TV,BL --force')->dailyAt('08:30');
Schedule::command('stats:compute --province=RO,VE,PD,VR,VI,TV,BL')->dailyAt('08:35');
Schedule::command('fuel:sync --province=RO,VE,PD,VR,VI,TV,BL --force')->dailyAt('13:30');
Schedule::command('stats:compute --province=RO,VE,PD,VR,VI,TV,BL')->dailyAt('13:35');
