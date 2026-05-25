<?php

use App\Http\Controllers\ChartController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\StationController;
use App\Http\Controllers\StatsController;
use Illuminate\Support\Facades\Route;

// ─── Pagine ─────────────────────────────────────────────────────
Route::get('/',                    [StationController::class, 'index'])->name('stations.index');
Route::get('/distributore/{station}', [StationController::class, 'show'])->name('stations.show');
Route::get('/mappa',               [MapController::class,     'index'])->name('map.index');
Route::get('/statistiche',         [StatsController::class,   'index'])->name('stats.index');

// ─── API JSON (chiamate da JavaScript) ───────────────────────────
Route::prefix('api')->name('api.')->group(function () {

    // Mappa
    Route::get('/map/geojson',             [MapController::class,   'geojson'])->name('map.geojson');

    // Grafico singola stazione (storico)
    Route::get('/chart/station/{station}', [ChartController::class, 'stationHistory'])->name('chart.station');

    // Statistiche aggregate provinciali
    Route::get('/stats/series',            [StatsController::class, 'series'])->name('stats.series');
    Route::get('/stats/cheapest',          [StatsController::class, 'cheapest'])->name('stats.cheapest');
});
