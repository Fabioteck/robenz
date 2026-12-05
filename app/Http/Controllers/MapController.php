<?php

namespace App\Http\Controllers;

use App\Models\Price;
use App\Models\Station;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class MapController extends Controller
{
    /**
     * View della mappa Leaflet.
     * Passa tutte le variabili necessarie alla view.
     */
    public function index(Request $request)
    {
        $province = strtoupper($request->input('province', session('province', 'RO')));
        session(['province' => $province]);
        $fuelType = $request->input('fuel', 'Benzina');
        $mode     = $request->input('mode', 'self');
        $centers  = [
            'RO' => ['lat' => 45.0706, 'lng' => 11.7892],
            'PD' => ['lat' => 45.4064, 'lng' => 11.8768],
            'VE' => ['lat' => 45.4408, 'lng' => 12.3155],
            'VR' => ['lat' => 45.4384, 'lng' => 10.9916],
            'VI' => ['lat' => 45.5455, 'lng' => 11.5354],
            'TV' => ['lat' => 45.6669, 'lng' => 12.2430],
            'BL' => ['lat' => 46.1425, 'lng' => 12.2167],
        ];
        $center = $centers[$province] ?? $centers['RO'];

        // Elenco carburanti con prezzi disponibili (per i bottoni filtro)
        $availableFuels = Price::whereHas('station', fn($q) => $q->where('province', $province))
            ->distinct()
            ->pluck('fuel_type')
            ->sort()
            ->values();

        return view('map.index', compact(
            'province', 'fuelType', 'mode', 'center', 'availableFuels'
        ));
    }

    /**
     * API GeoJSON per i marker Leaflet.
     * Restituisce tutte le stazioni con coordinate e prezzo.
     */
    public function geojson(Request $request): JsonResponse
    {
        $province = strtoupper($request->input('province', 'RO'));
        $fuelType = $request->input('fuel', 'Benzina');
        $isSelf   = $request->input('mode', 'self') === 'self';

        $cacheKey = "geojson_{$province}_{$fuelType}_" . ($isSelf ? 'self' : 'served');

        $data = Cache::remember($cacheKey, now()->addMinutes(20), function () use ($province, $fuelType, $isSelf) {

            $stations = Station::query()
                ->select('stations.*', 'prices.price', 'prices.reported_at')
                ->join('prices', 'stations.id', '=', 'prices.station_id')
                ->where('stations.province', $province)
                ->where('prices.fuel_type', $fuelType)
                ->where('prices.is_self', $isSelf)
                ->whereNotNull('stations.lat')
                ->whereNotNull('stations.lng')
                ->orderBy('prices.price', 'asc')
                ->get();

            if ($stations->isEmpty()) {
                return ['type' => 'FeatureCollection', 'features' => [], 'meta' => []];
            }

            $prices   = $stations->pluck('price')->map(fn($p) => (float) $p);
            $minPrice = $prices->min();
            $maxPrice = $prices->max();
            $range    = max($maxPrice - $minPrice, 0.001);

            $features = $stations->map(function ($station) use ($minPrice, $range) {
                $price = (float) $station->price;
                $ratio = ($price - $minPrice) / $range;

                $color = match (true) {
                    $ratio <= 0.33 => '#16a34a', // verde brand
                    $ratio <= 0.66 => '#f59e0b', // ambra
                    default        => '#ef4444', // rosso
                };

                // Freshness
                $reportedAt = null;
                try {
                    if ($station->reported_at) {
                        $reportedAt = \Carbon\Carbon::parse($station->reported_at);
                    }
                } catch (\Exception $e) {}

                $hours     = $reportedAt ? now()->diffInHours($reportedAt) : 999;
                $freshness = match (true) {
                    $hours <= 24 => 'green',
                    $hours <= 48 => 'yellow',
                    default      => 'red',
                };

                return [
                    'type'     => 'Feature',
                    'geometry' => [
                        'type'        => 'Point',
                        'coordinates' => [(float) $station->lng, (float) $station->lat],
                    ],
                    'properties' => [
                        'id'           => $station->id,
                        'manager'      => $station->managerLabel(),
                        'address'      => $station->address,
                        'municipality' => ucwords(strtolower($station->municipality)),
                        'price'        => $price,
                        'price_fmt'    => '€ ' . number_format($price, 3, ',', '.'),
                        'freshness'    => $freshness,
                        'color'        => $color,
                        'url'          => route('stations.show', $station->id),
                    ],
                ];
            });

            return [
                'type'     => 'FeatureCollection',
                'features' => $features->values()->all(),
                'meta'     => [
                    'count'     => $stations->count(),
                    'min_price' => $minPrice,
                    'max_price' => $maxPrice,
                    'fuel_type' => $fuelType,
                ],
            ];
        });

        return response()->json($data);
    }
}
