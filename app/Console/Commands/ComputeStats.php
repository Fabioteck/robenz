<?php

namespace App\Console\Commands;

use App\Services\StatsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ComputeStats extends Command
{
    protected $signature = 'stats:compute
                            {--province=RO : Province (separare con virgola)}
                            {--days=1      : Quanti giorni indietro ricalcolare (usa 90 per rebuild completo)}';

    protected $description = 'Calcola e salva gli aggregati statistici giornalieri in daily_stats';

    public function handle(StatsService $stats): int
    {
        $provinces = array_map('trim', explode(',', $this->option('province')));
        $provinces = array_map('strtoupper', $provinces);
        $days      = (int) $this->option('days');

        $this->info("📊 Calcolo statistiche per province: " . implode(', ', $provinces) . " · ultimi {$days}gg");

        $result = $stats->compute($provinces, $days);

        $this->line("   Aggregati calcolati: <comment>{$result['computed']}</comment>");

        // Invalida cache dashboard
        Cache::flush();

        $this->info('✅ Statistiche aggiornate.');
        return Command::SUCCESS;
    }
}
