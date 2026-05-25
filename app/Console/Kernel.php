<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        // 1. Sync dati MIMIT → 09:15
        $schedule->command('fuel:sync --province=RO')
            ->dailyAt('09:15')
            ->withoutOverlapping()
            ->runInBackground()
            ->onFailure(fn() => \Illuminate\Support\Facades\Log::error('[Scheduler] fuel:sync fallito'));

        // 2. Calcolo aggregati statistici → 10:00 (dopo che il sync è sicuramente finito)
        $schedule->command('stats:compute --province=RO --days=1')
            ->dailyAt('10:00')
            ->withoutOverlapping()
            ->runInBackground()
            ->onFailure(fn() => \Illuminate\Support\Facades\Log::error('[Scheduler] stats:compute fallito'));
    }

    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');
        require base_path('routes/console.php');
    }
}
