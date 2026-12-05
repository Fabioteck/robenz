<?php

namespace App\Http\Controllers;

use App\Models\Price;
use App\Models\Station;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Pagination\LengthAwarePaginator;

class StationController extends Controller
{
    const FUEL_TYPES = ['Benzina', 'Gasolio', 'GPL', 'Metano'];

    /**
     * Lista distributori con filtri e paginazione.
     * 
     * TASK 1: Fix filtri fuel/mode
     * TASK 2: Default municipality = ROVIGO
     * TASK 4: Paginazione 20 items
     */
    public function index(Request $request)
    {
        // Gestione di municipality se arriva come array imprevisto
        $rawMunicipality = $request->input('municipality', '');
        $municipality = is_array($rawMunicipality) ? (head($rawMunicipality) ?? '') : $rawMunicipality;

        $province = strtoupper($request->input('province', session('province', 'RO')));
        session(['province' => $province]);
        $fuelType = $request->input('fuel', 'Benzina');
        $mode     = $request->input('mode', 'self');

        // TASK 1: Validazione parametri
        if (!in_array($fuelType, self::FUEL_TYPES)) {
            $fuelType = 'Benzina';
        }
        $isSelf = $mode === 'self';

        // Cache key con tutti i parametri + pagina corrente
        $page     = (int) $request->input('page', 1);
        $cacheKey = "stations_list_{$province}_{$municipality}_{$fuelType}_{$mode}_p{$page}";

        // Recupera i dati dalla cache memorizzandoli come array nativo (evita __Incomplete_Class)
        $cachedData = Cache::remember($cacheKey, now()->addMinutes(15), function () use (
            $province, $municipality, $fuelType, $isSelf
        ) {
            // TASK 1: Query con join esplicita su prices per filtro fuel/mode
            $query = Station::query()
                ->select('stations.*', 'prices.price', 'prices.reported_at', 'prices.reference_date')
                ->join('prices', 'stations.id', '=', 'prices.station_id')
                ->where('stations.province', $province)
                ->where('prices.fuel_type', $fuelType)
                ->where('prices.is_self', $isSelf)
                ->orderBy('prices.price', 'asc');

            // Filtro comune (se selezionato)
            if ($municipality && $municipality !== '') {
                $query->where('stations.municipality', strtoupper($municipality));
            }

            // TASK 4: Paginazione 20 item/pagina (convertita in array per sicurezza)
            $stationsArray = $query->paginate(20)->withQueryString()->toArray();

            // Lista comuni per il filtro
            $municipalities = Station::where('province', $province)
                ->distinct()
                ->orderBy('municipality')
                ->pluck('municipality')
                ->toArray();

            // Data ultimo aggiornamento
            $lastUpdate = Price::whereHas('station', fn($q) => $q->where('province', $province))
                ->max('reference_date');

            return [
                'stations_array' => $stationsArray,
                'municipalities' => $municipalities,
                'lastUpdate'     => $lastUpdate,
            ];
        });

        // Fail-safe: se la vecchia cache ha salvato un oggetto rotto, la puliamo al volo
        if (isset($cachedData['stations_array']) && !is_array($cachedData['stations_array'])) {
            Cache::forget($cacheKey);
            return redirect()->refresh();
        }

        // Ricostruisce in modo pulito il paginatore sfruttando l'array sicuro estratto dalla cache
        $stations = new LengthAwarePaginator(
            $cachedData['stations_array']['data'],
            $cachedData['stations_array']['total'],
            $cachedData['stations_array']['per_page'],
            $cachedData['stations_array']['current_page'],
            [
                'path'  => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('stations.index', [
            'stations'       => $stations,
            'municipalities' => $cachedData['municipalities'],
            'lastUpdate'     => $cachedData['lastUpdate'],
            'fuelType'       => $fuelType,
            'mode'           => $mode,
            'province'       => $province,
            'municipality'   => $municipality,
        ]);
    }

    /**
     * Dettaglio singolo distributore con tutti i prezzi disponibili.
     */
    public function show(Station $station)
    {
        $prices = $station->prices()
            ->orderBy('fuel_type')
            ->orderBy('is_self', 'desc') // Self prima di Servito
            ->get()
            ->groupBy('fuel_type');

        return view('stations.show', compact('station', 'prices'));
    }
}
