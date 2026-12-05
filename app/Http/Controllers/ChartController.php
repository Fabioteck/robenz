<?php

namespace App\Http\Controllers;

use App\Models\PriceHistory;
use App\Models\Station;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ChartController extends Controller
{
    /**
     * Dati storico prezzi per un singolo impianto (usato nella pagina show).
     * Restituisce gli ultimi N giorni di prezzi self per benzina e gasolio.
     */
    public function stationHistory(Station $station, Request $request): JsonResponse
    {
        $days   = min((int) $request->input('days', 30), 90); // max 90 giorni
        $fuels  = ['Benzina', 'Gasolio'];

        $cacheKey = "chart_station_{$station->id}_{$days}";

        $data = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($station, $days, $fuels) {
            $history = PriceHistory::where('station_id', $station->id)
                ->where('is_self', true)
                ->whereIn('fuel_type', $fuels)
                ->where('reference_date', '>=', now()->subDays($days)->toDateString())
                ->orderBy('reference_date')
                ->get(['fuel_type', 'price', 'reference_date']);

            // Raggruppa per tipo carburante
            $datasets = [];
            foreach ($fuels as $fuel) {
                $records = $history->where('fuel_type', $fuel)->values();
                if ($records->isEmpty()) continue;

                $datasets[] = [
                    'label' => $fuel,
                    'data'  => $records->map(fn($r) => [
                        'x' => $r->reference_date->format('Y-m-d'),
                        'y' => (float) $r->price,
                    ])->values(),
                    'color' => $fuel === 'Benzina' ? '#22c55e' : '#3b82f6',
                ];
            }

            return $datasets;
        });

        return response()->json($data);
    }

    /**
     * Media provinciale giornaliera per un tipo di carburante.
     * Usata per confrontare un impianto con la media della provincia.
     */
    public function provincialAverage(Request $request): JsonResponse
    {
        $province = strtoupper($request->input('province', 'RO'));
        $fuelType = $request->input('fuel', 'Benzina');
        $days     = min((int) $request->input('days', 30), 90);

        $cacheKey = "chart_avg_{$province}_{$fuelType}_{$days}";

        $data = Cache::remember($cacheKey, now()->addHours(1), function () use ($province, $fuelType, $days) {
            return PriceHistory::whereHas('station', fn($q) => $q->where('province', $province))
                ->where('fuel_type', $fuelType)
                ->where('is_self', true)
                ->where('reference_date', '>=', now()->subDays($days)->toDateString())
                ->select('reference_date', DB::raw('ROUND(AVG(price), 3) as avg_price'))
                ->groupBy('reference_date')
                ->orderBy('reference_date')
                ->get()
                ->map(fn($r) => [
                    'x' => $r->reference_date,
                    'y' => (float) $r->avg_price,
                ]);
        });

        return response()->json($data);
    }
}
