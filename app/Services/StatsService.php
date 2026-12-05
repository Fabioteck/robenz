<?php

namespace App\Services;

use App\Models\DailyStat;
use App\Models\PriceHistory;
use App\Models\Station;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Calcola e salva gli aggregati giornalieri in daily_stats.
 * Chiamato dal command: php artisan stats:compute
 * e dallo scheduler (dopo fuel:sync).
 */
class StatsService
{
    /**
     * Ricalcola gli aggregati per tutte le province/carburanti/date nel range.
     */
    public function compute(array $provinces = ['RO'], int $daysBack = 1): array
    {
        $computed = 0;

        foreach ($provinces as $province) {
            $stationIds = Station::where('province', strtoupper($province))
                ->pluck('id')
                ->toArray();

            if (empty($stationIds)) {
                Log::warning("[StatsService] Nessuna stazione per provincia {$province}");
                continue;
            }

            // Date da ricalcolare
            $dates = PriceHistory::whereIn('station_id', $stationIds)
                ->where('reference_date', '>=', now()->subDays($daysBack)->toDateString())
                ->distinct()
                ->pluck('reference_date')
                ->toArray();

            // Carburanti e modalità
            $combinations = PriceHistory::whereIn('station_id', $stationIds)
                ->distinct()
                ->select('fuel_type', 'is_self')
                ->get();

            foreach ($dates as $date) {
                foreach ($combinations as $combo) {
                    $this->computeOne(
                        $province, $stationIds,
                        $combo->fuel_type, $combo->is_self,
                        $date
                    );
                    $computed++;
                }
            }
        }

        Log::info("[StatsService] Aggregati calcolati: {$computed}");
        return ['computed' => $computed];
    }

    /**
     * Calcola MIN/MAX/AVG/MEDIANA per una combinazione specifica.
     */
    private function computeOne(
        string $province,
        array  $stationIds,
        string $fuelType,
        bool   $isSelf,
        string $date
    ): void {
        $prices = PriceHistory::whereIn('station_id', $stationIds)
            ->where('fuel_type', $fuelType)
            ->where('is_self', $isSelf)
            ->where('reference_date', $date)
            ->orderBy('price')
            ->pluck('price')
            ->map(fn($p) => (float) $p)
            ->toArray();

        if (empty($prices)) return;

        $count  = count($prices);
        $min    = min($prices);
        $max    = max($prices);
        $avg    = array_sum($prices) / $count;
        $median = $count % 2 === 0
            ? ($prices[$count / 2 - 1] + $prices[$count / 2]) / 2
            : $prices[(int) ($count / 2)];

        DailyStat::updateOrCreate(
            [
                'province'       => strtoupper($province),
                'fuel_type'      => $fuelType,
                'is_self'        => $isSelf,
                'reference_date' => $date,
            ],
            [
                'price_min'     => round($min,    3),
                'price_max'     => round($max,    3),
                'price_avg'     => round($avg,    3),
                'price_med'     => round($median, 3),
                'station_count' => $count,
            ]
        );
    }

    /**
     * Statistiche per la pagina dashboard: ultimo giorno disponibile.
     */
    public function summary(string $province = 'RO'): array
    {
        $fuels   = ['Benzina', 'Gasolio', 'GPL', 'Metano'];
        $summary = [];

        foreach ($fuels as $fuel) {
            $latest = DailyStat::forProvince($province)
                ->forFuel($fuel, true)
                ->orderByDesc('reference_date')
                ->first();

            if (!$latest) continue;

            // Variazione rispetto al giorno precedente
            $prev = DailyStat::forProvince($province)
                ->forFuel($fuel, true)
                ->where('reference_date', '<', $latest->reference_date)
                ->orderByDesc('reference_date')
                ->first();

            $delta = $prev ? round($latest->price_avg - $prev->price_avg, 3) : null;

            $summary[$fuel] = [
                'date'          => $latest->reference_date,
                'min'           => $latest->price_min,
                'max'           => $latest->price_max,
                'avg'           => $latest->price_avg,
                'med'           => $latest->price_med,
                'station_count' => $latest->station_count,
                'spread'        => $latest->spread(),
                'delta_avg'     => $delta,
            ];
        }

        return $summary;
    }

    /**
     * Serie temporale per grafico aggregato provinciale.
     */
    public function timeSeries(string $province, string $fuelType, bool $isSelf, int $days): array
    {
        return DailyStat::forProvince($province)
            ->forFuel($fuelType, $isSelf)
            ->lastDays($days)
            ->orderBy('reference_date')
            ->get(['reference_date', 'price_min', 'price_avg', 'price_max', 'price_med'])
            ->map(fn($r) => [
                'date' => $r->reference_date->format('Y-m-d'),
                'min'  => (float) $r->price_min,
                'avg'  => (float) $r->price_avg,
                'max'  => (float) $r->price_max,
                'med'  => (float) $r->price_med,
            ])
            ->toArray();
    }

    /**
     * Top 10 distributori più economici nel mese corrente (media prezzi).
     */
    public function topCheapest(string $province, string $fuelType, bool $isSelf, int $days = 30): array
    {
        return PriceHistory::whereHas('station', fn($q) => $q->where('province', strtoupper($province)))
            ->where('fuel_type', $fuelType)
            ->where('is_self', $isSelf)
            ->where('reference_date', '>=', now()->subDays($days)->toDateString())
            ->select('station_id', DB::raw('ROUND(AVG(price), 3) as avg_price'), DB::raw('COUNT(*) as days_count'))
            ->groupBy('station_id')
            ->having('days_count', '>=', 3) // almeno 3 giorni di dati
            ->orderBy('avg_price')
            ->limit(10)
            ->with('station')
            ->get()
            ->map(fn($r) => [
                'station'    => $r->station,
                'avg_price'  => (float) $r->avg_price,
                'days_count' => $r->days_count,
            ])
            ->toArray();
    }
}
