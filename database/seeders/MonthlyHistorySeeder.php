<?php

namespace Database\Seeders;

use App\Models\DailyStat;
use App\Models\PriceHistory;
use App\Models\Station;
use App\Services\StatsService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * MonthlyHistorySeeder
 *
 * Genera 30 giorni di storico prezzi per tutti i distributori presenti in DB.
 * Usa i prezzi REALI osservati sul sito live (ro-benz.it) come punto di partenza,
 * poi simula variazioni giornaliere realistiche.
 *
 * Range reali osservati (maggio 2025, provincia Rovigo):
 *   Benzina self:  1,627 – 2,197 €/L   (media ~1,930)
 *   Gasolio self:  1,500 – 1,850 €/L   (media ~1,680)
 *   GPL:           0,730 – 0,850 €/L
 *   Metano:        1,200 – 1,450 €/L
 *
 * Esegui con: php artisan db:seed --class=MonthlyHistorySeeder
 */
class MonthlyHistorySeeder extends Seeder
{
    // Prezzi di partenza per ciascun tipo, basati su dati reali live
    private array $seedPrices = [
        'Benzina' => ['base' => 1.930, 'min' => 1.627, 'max' => 2.197, 'volatility' => 0.008],
        'Gasolio' => ['base' => 1.660, 'min' => 1.500, 'max' => 1.850, 'volatility' => 0.007],
        'GPL'     => ['base' => 0.790, 'min' => 0.730, 'max' => 0.850, 'volatility' => 0.004],
        'Metano'  => ['base' => 1.299, 'min' => 1.200, 'max' => 1.450, 'volatility' => 0.005],
    ];

    // Trend di mercato simulato: settimana 1-2 leggero calo, 3-4 risalita
    // Rispecchia il comportamento tipico delle ultime rilevazioni
    private function marketTrend(int $dayFromStart): float
    {
        // Ciclo sinusoidale con periodo ~14 giorni, ampiezza ±0.015 €
        return round(0.015 * sin($dayFromStart * M_PI / 7), 4);
    }

    public function run(): void
    {
        $days     = 30;
        $today    = now()->startOfDay();
        $inserted = 0;
        $skipped  = 0;

        $this->command->info('📅 Generazione storico 30 giorni per tutti i distributori in DB...');

        // Prendi tutti i distributori presenti (reali o fake)
        $stations = Station::where('province', 'RO')->get();

        if ($stations->isEmpty()) {
            $this->command->warn('⚠️  Nessun distributore trovato. Esegui prima fuel:sync o StationSeeder.');
            return;
        }

        $this->command->info("   Stazioni trovate: {$stations->count()}");

        // Per ogni stazione assegna prezzi di partenza stabili (seed deterministico per stazione)
        // Così stazioni diverse hanno prezzi diversi ma coerenti nel tempo
        $stationOffsets = [];
        foreach ($stations as $s) {
            // Offset basato su ID stazione: distribuisce i prezzi nel range reale osservato
            // Usiamo crc32 per avere distribuzione uniforme
            $hash = abs(crc32($s->id . $s->address));
            $stationOffsets[$s->id] = [
                'Benzina' => ($hash % 570) / 1000,        // 0.000 – 0.570 → 1.627 – 2.197
                'Gasolio' => ($hash % 350) / 1000,        // 0.000 – 0.350 → 1.500 – 1.850
                'GPL'     => (($hash >> 4) % 120) / 1000, // 0.000 – 0.120 → 0.730 – 0.850
                'Metano'  => (($hash >> 8) % 250) / 1000, // 0.000 – 0.250 → 1.200 – 1.450
            ];
        }

        DB::beginTransaction();
        try {
            // Pulizia storico esistente (solo per seeding, non in produzione)
            PriceHistory::whereHas('station', fn($q) => $q->where('province', 'RO'))->delete();
            DailyStat::where('province', 'RO')->delete();

            $buffer = [];
            $flush  = function () use (&$buffer, &$inserted) {
                if (!empty($buffer)) {
                    PriceHistory::upsert(
                        $buffer,
                        ['station_id', 'fuel_type', 'is_self', 'reference_date'],
                        ['price', 'updated_at']
                    );
                    $inserted += count($buffer);
                    $buffer = [];
                }
            };

            foreach ($stations as $station) {
                $offsets = $stationOffsets[$station->id];

                // Determina carburanti disponibili per questa stazione
                // (in produzione vengono da prices; nel seed usiamo la stessa logica)
                $availableFuels = ['Benzina', 'Gasolio'];
                $stationHash = abs(crc32($station->id));
                if ($stationHash % 3 === 0) $availableFuels[] = 'GPL';
                if ($stationHash % 7 === 0) $availableFuels[] = 'Metano';

                foreach ($availableFuels as $fuelType) {
                    $seed    = $this->seedPrices[$fuelType];
                    $baseP   = $seed['min'] + $offsets[$fuelType];

                    // Prezzo che evolve giorno per giorno
                    $selfPrice = $baseP;

                    for ($d = $days - 1; $d >= 0; $d--) {
                        $date = $today->copy()->subDays($d)->toDateString();

                        // Applica trend di mercato
                        $marketDelta = $this->marketTrend($days - 1 - $d);

                        // Variazione casuale giornaliera (60% prob. di nessuna variazione)
                        $dailyDelta = 0;
                        if (mt_rand(0, 100) > 55) {
                            $sign       = mt_rand(0, 100) > 45 ? 1 : -1;
                            $dailyDelta = $sign * (mt_rand(0, (int)($seed['volatility'] * 1000)) / 1000);
                        }

                        $selfPrice = max(
                            $seed['min'],
                            min($seed['max'], round($selfPrice + $dailyDelta + $marketDelta * 0.1, 3))
                        );
                        $servedPrice = round($selfPrice + 0.060 + mt_rand(-5, 10) / 1000, 3);

                        // Self
                        $buffer[] = [
                            'station_id'     => $station->id,
                            'fuel_type'      => $fuelType,
                            'price'          => $selfPrice,
                            'is_self'        => true,
                            'reference_date' => $date,
                            'created_at'     => now(),
                            'updated_at'     => now(),
                        ];

                        // Servito
                        $buffer[] = [
                            'station_id'     => $station->id,
                            'fuel_type'      => $fuelType,
                            'price'          => $servedPrice,
                            'is_self'        => false,
                            'reference_date' => $date,
                            'created_at'     => now(),
                            'updated_at'     => now(),
                        ];

                        if (count($buffer) >= 1000) $flush();
                    }
                }
            }

            $flush();
            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error('❌ Errore: ' . $e->getMessage());
            return;
        }

        $this->command->info("   ✅ Inseriti {$inserted} record storici.");

        // Calcola automaticamente gli aggregati stats
        $this->command->info('📊 Calcolo aggregati daily_stats...');
        try {
            $stats = app(StatsService::class);
            $result = $stats->compute(['RO'], $days + 1);
            $this->command->info("   ✅ Aggregati calcolati: {$result['computed']}");
        } catch (\Exception $e) {
            $this->command->warn('   ⚠️  Aggregati non calcolati: ' . $e->getMessage());
            $this->command->warn('   Esegui manualmente: php artisan stats:compute --days=31');
        }
    }
}
