<?php

namespace App\Http\Controllers;

use App\Models\DailyStat;
use App\Models\Price;
use App\Models\PriceHistory;
use App\Models\Station;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StatsController extends Controller
{
    public function index(Request $request)
    {
        $province = strtoupper($request->input('province', session('province', 'RO')));
        session(['province' => $province]);
        $days = 30;

        $cacheKey = "stats_dashboard_{$province}_{$days}_v3";

        $summary = Cache::remember($cacheKey, now()->addMinutes(20), function () use ($province, $days) {
            return $this->buildSummary($province, $days);
        });

        return view('stats.index', compact('summary', 'province', 'days'));
    }

    public function series(Request $request): JsonResponse
    {
        $province = strtoupper($request->input('province', session('province', 'RO')));
        $fuelType = $request->input('fuel', 'Benzina');
        $isSelf   = $request->input('mode', 'self') === 'self';
        $days     = min((int) $request->input('days', 30), 90);

        $key  = "api_series_{$province}_{$fuelType}_" . ($isSelf ? 's' : 'f') . "_{$days}";
        $data = Cache::remember($key, now()->addMinutes(20), fn() =>
            $this->getTimeSeries($province, $fuelType, $isSelf, $days)
        );

        return response()->json($data);
    }

    private function buildSummary(string $province, int $days): array
    {
        $fuels   = ['Benzina', 'Gasolio', 'GPL', 'Metano'];
        $summary = [];

        $hasDailyStats = Schema::hasTable('daily_stats')
            && DailyStat::where('province', $province)->exists();

        foreach ($fuels as $fuel) {
            $data = $hasDailyStats
                ? $this->summaryFromDailyStats($province, $fuel, $days)
                : $this->summaryFromPrices($province, $fuel);

            if (!$data && $hasDailyStats) {
                $data = $this->summaryFromPrices($province, $fuel);
            }

            if ($data) {
                $summary[$fuel] = $data;
            }
        }

        return $summary;
    }

    private function summaryFromDailyStats(string $province, string $fuel, int $days): ?array
    {
        $isSelf = true;
        $latest = DailyStat::where('province', $province)
            ->where('fuel_type', $fuel)
            ->where('is_self', true)
            ->orderByDesc('reference_date')
            ->first();

        if (!$latest) {
            $isSelf = false;
            $latest = DailyStat::where('province', $province)
                ->where('fuel_type', $fuel)
                ->where('is_self', false)
                ->orderByDesc('reference_date')
                ->first();
        }

        if (!$latest) return null;

        $previous = DailyStat::where('province', $province)
            ->where('fuel_type', $fuel)
            ->where('is_self', $isSelf)
            ->where('reference_date', '<', $latest->reference_date)
            ->orderByDesc('reference_date')
            ->first();

        $deltaAvg     = $previous ? round((float)$latest->price_avg - (float)$previous->price_avg, 3) : null;
        $deltaPercent = ($previous && (float)$previous->price_avg > 0)
            ? round(($deltaAvg / (float)$previous->price_avg) * 100, 2)
            : null;

        $history = DailyStat::where('province', $province)
            ->where('fuel_type', $fuel)
            ->where('is_self', $isSelf)
            ->where('reference_date', '>=', now()->subDays($days)->toDateString())
            ->orderBy('reference_date')
            ->pluck('price_avg')
            ->map(fn($v) => (float) $v)
            ->toArray();

        return [
            'date'          => $latest->reference_date,
            'avg'           => round((float) $latest->price_avg, 3),
            'min'           => round((float) $latest->price_min, 3),
            'max'           => round((float) $latest->price_max, 3),
            'med'           => round((float) $latest->price_med, 3),
            'station_count' => (int) $latest->station_count,
            'spread'        => round((float)$latest->price_max - (float)$latest->price_min, 3),
            'delta_avg'     => $deltaAvg,
            'delta_percent' => $deltaPercent,
            'trend_history' => $history,
            'source'        => 'daily_stats',
        ];
    }

    private function summaryFromPrices(string $province, string $fuel): ?array
    {
        $stationIds = Station::where('province', $province)->pluck('id');
        if ($stationIds->isEmpty()) return null;

        $prices = Price::whereIn('station_id', $stationIds)
            ->where('fuel_type', $fuel)
            ->where('is_self', true)
            ->pluck('price')
            ->map(fn($v) => (float) $v)
            ->sort()
            ->values();

        if ($prices->isEmpty()) {
            $prices = Price::whereIn('station_id', $stationIds)
                ->where('fuel_type', $fuel)
                ->where('is_self', false)
                ->pluck('price')
                ->map(fn($v) => (float) $v)
                ->sort()
                ->values();
        }

        if ($prices->isEmpty()) return null;

        $count  = $prices->count();
        $sorted = $prices->toArray();
        $median = $count % 2 === 0
            ? ($sorted[$count / 2 - 1] + $sorted[$count / 2]) / 2
            : $sorted[(int)($count / 2)];

        return [
            'date'          => now()->toDateString(),
            'avg'           => round($prices->average(), 3),
            'min'           => round($prices->min(), 3),
            'max'           => round($prices->max(), 3),
            'med'           => round($median, 3),
            'station_count' => $count,
            'spread'        => round($prices->max() - $prices->min(), 3),
            'delta_avg'     => null,
            'delta_percent' => null,
            'trend_history' => [],
            'source'        => 'prices_live',
        ];
    }

    private function getTimeSeries(string $province, string $fuelType, bool $isSelf, int $days): array
    {
        $hasDailyStats = Schema::hasTable('daily_stats')
            && DailyStat::where('province', $province)->where('fuel_type', $fuelType)->exists();

        if ($hasDailyStats) {
            return DailyStat::where('province', $province)
                ->where('fuel_type', $fuelType)
                ->where('is_self', $isSelf)
                ->where('reference_date', '>=', now()->subDays($days)->toDateString())
                ->orderBy('reference_date')
                ->get(['reference_date', 'price_min', 'price_avg', 'price_max'])
                ->map(fn($r) => [
                    'date' => $r->reference_date instanceof \Carbon\Carbon
                        ? $r->reference_date->format('Y-m-d')
                        : $r->reference_date,
                    'min'  => round((float) $r->price_min, 3),
                    'avg'  => round((float) $r->price_avg, 3),
                    'max'  => round((float) $r->price_max, 3),
                ])
                ->toArray();
        }

        if (!Schema::hasTable('price_history')) return [];
        $stationIds = Station::where('province', $province)->pluck('id');

        return PriceHistory::whereIn('station_id', $stationIds)
            ->where('fuel_type', $fuelType)
            ->where('is_self', $isSelf)
            ->where('reference_date', '>=', now()->subDays($days)->toDateString())
            ->select('reference_date', DB::raw('ROUND(MIN(price),3) as price_min'), DB::raw('ROUND(AVG(price),3) as price_avg'), DB::raw('ROUND(MAX(price),3) as price_max'))
            ->groupBy('reference_date')
            ->orderBy('reference_date')
            ->get()
            ->map(fn($r) => [
                'date' => $r->reference_date,
                'min'  => (float) $r->price_min,
                'avg'  => (float) $r->price_avg,
                'max'  => (float) $r->price_max,
            ])
            ->toArray();
    }
}
