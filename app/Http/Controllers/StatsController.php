<?php

namespace App\Http\Controllers;

use App\Models\DailyStat;
use App\Services\StatsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class StatsController extends Controller
{
    public function __construct(private StatsService $stats) {}

    /**
     * Pagina dashboard statistiche.
     */
    public function index(Request $request)
    {
        $province = strtoupper($request->input('province', 'RO'));
        $fuelType = $request->input('fuel', 'Benzina');
        $isSelf   = $request->input('mode', 'self') === 'self';
        $days     = (int) $request->input('days', 30);

        $cacheKey = "stats_dashboard_{$province}_{$fuelType}_" . ($isSelf ? 's' : 'f') . "_{$days}";

        $data = Cache::remember($cacheKey, now()->addMinutes(30), function () use (
            $province, $fuelType, $isSelf, $days
        ) {
            return [
                'summary'      => $this->stats->summary($province),
                'timeSeries'   => $this->stats->timeSeries($province, $fuelType, $isSelf, $days),
                'topCheapest'  => $this->stats->topCheapest($province, $fuelType, $isSelf, $days),
            ];
        });

        // Dati per il grafico del range di prezzi
        $latestDate = DailyStat::forProvince($province)
            ->orderByDesc('reference_date')
            ->value('reference_date');

        return view('stats.index', array_merge($data, compact(
            'province', 'fuelType', 'isSelf', 'days', 'latestDate'
        )));
    }

    // ─── API JSON per grafici ─────────────────────────────────────

    /**
     * Serie temporale aggregata provinciale.
     * GET /api/stats/series?province=RO&fuel=Benzina&mode=self&days=30
     */
    public function series(Request $request): JsonResponse
    {
        $province = strtoupper($request->input('province', 'RO'));
        $fuelType = $request->input('fuel', 'Benzina');
        $isSelf   = $request->input('mode', 'self') === 'self';
        $days     = min((int) $request->input('days', 30), 90);

        $key  = "api_stats_series_{$province}_{$fuelType}_" . ($isSelf ? 's' : 'f') . "_{$days}";
        $data = Cache::remember($key, now()->addMinutes(30), fn() =>
            $this->stats->timeSeries($province, $fuelType, $isSelf, $days)
        );

        return response()->json($data);
    }

    /**
     * Top cheapest per API.
     * GET /api/stats/cheapest?province=RO&fuel=Benzina&mode=self&days=30
     */
    public function cheapest(Request $request): JsonResponse
    {
        $province = strtoupper($request->input('province', 'RO'));
        $fuelType = $request->input('fuel', 'Benzina');
        $isSelf   = $request->input('mode', 'self') === 'self';
        $days     = min((int) $request->input('days', 30), 90);

        $key  = "api_stats_cheapest_{$province}_{$fuelType}_" . ($isSelf ? 's' : 'f') . "_{$days}";
        $data = Cache::remember($key, now()->addMinutes(30), fn() =>
            $this->stats->topCheapest($province, $fuelType, $isSelf, $days)
        );

        // Serializza per JSON (rimuove oggetto Eloquent)
        $json = array_map(fn($r) => [
            'station_id'   => $r['station']->id,
            'name'         => $r['station']->managerLabel(),
            'address'      => $r['station']->address,
            'municipality' => ucwords(strtolower($r['station']->municipality)),
            'avg_price'    => $r['avg_price'],
            'days_count'   => $r['days_count'],
            'url'          => route('stations.show', $r['station']),
        ], $data);

        return response()->json($json);
    }
}
