@extends('layouts.app')

@section('title', 'Mappa Distributori')

{{-- Leaflet CSS in <head> --}}
@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
@endpush

@section('content')

{{-- INTESTAZIONE --}}
<div class="mb-4 flex items-center justify-between">
    <h1 class="text-xl font-bold text-slate-800">
        🗺 Mappa <span class="text-brand-600">{{ $province }}</span>
    </h1>
    <a href="{{ route('stations.index') }}"
       class="text-sm text-brand-600 font-medium hover:underline">
        ☰ Lista
    </a>
</div>

{{-- BOTTONI CARBURANTE --}}
<div class="flex gap-2 overflow-x-auto scrollbar-hide pb-1 mb-3">
    @foreach(['Benzina'=>'🟢','Gasolio'=>'🔵','GPL'=>'🟣','Metano'=>'🟠'] as $type => $icon)
        <a href="{{ route('map.index', ['fuel'=>$type,'mode'=>$mode,'province'=>$province]) }}"
           class="flex-shrink-0 flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold
                  border transition-all duration-150 select-none
                  {{ $fuelType === $type
                      ? 'bg-brand-700 text-white border-brand-700 shadow-sm'
                      : 'bg-white text-slate-600 border-slate-200 hover:border-brand-400 hover:bg-brand-50' }}">
            <span class="text-base leading-none">{{ $icon }}</span>
            <span class="hidden sm:inline">{{ $type }}</span>
        </a>
    @endforeach
</div>

{{-- TOGGLE SELF / SERVITO --}}
<div class="flex gap-2 mb-3">
    <a href="{{ route('map.index', ['fuel'=>$fuelType,'mode'=>'self','province'=>$province]) }}"
       class="px-4 py-2 rounded-xl text-sm font-medium border transition-colors
              {{ $mode==='self' ? 'bg-brand-700 text-white border-brand-700' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
        Self
    </a>
    <a href="{{ route('map.index', ['fuel'=>$fuelType,'mode'=>'served','province'=>$province]) }}"
       class="px-4 py-2 rounded-xl text-sm font-medium border transition-colors
              {{ $mode==='served' ? 'bg-brand-700 text-white border-brand-700' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
        Servito
    </a>
</div>

{{-- LEGENDA COLORI --}}
<div class="flex items-center gap-4 mb-3 text-xs text-slate-500 bg-white border border-slate-100 rounded-xl px-4 py-2.5">
    <span class="font-medium text-slate-600">Prezzo:</span>
    <span class="flex items-center gap-1.5">
        <span class="w-3 h-3 rounded-full bg-green-600 inline-block"></span> Economico
    </span>
    <span class="flex items-center gap-1.5">
        <span class="w-3 h-3 rounded-full bg-amber-400 inline-block"></span> Medio
    </span>
    <span class="flex items-center gap-1.5">
        <span class="w-3 h-3 rounded-full bg-red-500 inline-block"></span> Caro
    </span>
</div>

{{-- CONTAINER MAPPA --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-3">
    <div id="map" style="height: 60vh; min-height: 380px; max-height: 580px;"></div>
</div>

{{-- COUNTER --}}
<p id="map-counter" class="text-xs text-slate-400 text-center">
    Caricamento distributori…
</p>

@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV/XN/WLcE=" crossorigin=""></script>
<script>
(function () {
    'use strict';

    // ── Init mappa ────────────────────────────────────────
    var map = L.map('map', {
        center: [{{ $center['lat'] }}, {{ $center['lng'] }}],
        zoom: 11,
        zoomControl: true,
        attributionControl: true,
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        maxZoom: 18,
    }).addTo(map);

    // ── Marker SVG personalizzato ─────────────────────────
    function makeIcon(color, isFirst) {
        var size = isFirst ? 38 : 30;
        var svg  =
            '<svg width="' + size + '" height="' + size + '" viewBox="0 0 38 38" xmlns="http://www.w3.org/2000/svg">' +
            '<circle cx="19" cy="19" r="15" fill="' + color + '" stroke="#fff" stroke-width="2.5" opacity="0.93"/>' +
            '<text x="19" y="24" text-anchor="middle" font-size="' + (isFirst ? 15 : 13) + '" font-family="system-ui,sans-serif" fill="#fff">⛽</text>' +
            '</svg>';

        return L.divIcon({
            html:        svg,
            className:   '',
            iconSize:    [size, size],
            iconAnchor:  [size / 2, size / 2],
            popupAnchor: [0, -(size / 2 + 4)],
        });
    }

    // ── Carica GeoJSON ────────────────────────────────────
    var apiUrl = '/api/map/geojson'
        + '?province={{ $province }}'
        + '&fuel={{ urlencode($fuelType) }}'
        + '&mode={{ $mode }}';

    var counter = document.getElementById('map-counter');

    fetch(apiUrl)
        .then(function (r) {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(function (data) {
            var features = data.features || [];
            var meta     = data.meta     || {};

            if (features.length === 0) {
                counter.textContent = 'Nessun distributore con coordinate disponibile.';
                return;
            }

            var bounds      = [];
            var cheapest    = meta.min_price;
            var freshDot    = { green: '🟢', yellow: '🟡', red: '🔴' };

            features.forEach(function (f, idx) {
                var coords  = f.geometry.coordinates; // [lng, lat]
                var p       = f.properties;
                var isFirst = idx === 0;

                var marker = L.marker([coords[1], coords[0]], {
                    icon:        makeIcon(p.color, isFirst),
                    zIndexOffset: isFirst ? 1000 : 0,
                });

                var dot    = freshDot[p.freshness] || '⚪';
                var badge  = isFirst
                    ? '<span style="background:#dcfce7;color:#166534;font-size:10px;font-weight:700;padding:2px 7px;border-radius:99px;display:inline-block;margin-bottom:6px">🏆 Più economico</span><br>'
                    : '';

                var popup =
                    '<div style="font-family:system-ui,sans-serif;min-width:180px;max-width:220px">' +
                    badge +
                    '<div style="font-weight:700;font-size:13px;margin-bottom:3px">' + dot + ' ' + p.manager + '</div>' +
                    '<div style="font-size:11px;color:#64748b;margin-bottom:8px">' + p.address + '<br>' + p.municipality + '</div>' +
                    '<div style="font-size:24px;font-weight:900;color:' + p.color + ';line-height:1;margin-bottom:8px">' +
                        p.price_fmt +
                        '<span style="font-size:11px;font-weight:400;color:#94a3b8;margin-left:2px">/L</span>' +
                    '</div>' +
                    '<a href="' + p.url + '" style="font-size:12px;color:#15803d;font-weight:600;text-decoration:none">' +
                        'Tutti i prezzi →' +
                    '</a>' +
                    '</div>';

                marker.bindPopup(popup, { maxWidth: 240, minWidth: 180 });
                marker.addTo(map);
                bounds.push([coords[1], coords[0]]);
            });

            // Adatta zoom ai marker
            if (bounds.length > 0) {
                map.fitBounds(bounds, { padding: [28, 28], maxZoom: 13 });
            }

            // Counter
            var minFmt = meta.min_price ? meta.min_price.toFixed(3).replace('.', ',') : '–';
            var maxFmt = meta.max_price ? meta.max_price.toFixed(3).replace('.', ',') : '–';
            counter.textContent =
                features.length + ' distributori · ' +
                (meta.fuel_type || '') + ' · ' +
                'da €' + minFmt + ' a €' + maxFmt;
        })
        .catch(function (err) {
            console.error('Errore caricamento mappa:', err);
            counter.textContent = 'Errore nel caricamento dei dati. Riprova tra poco.';
        });
})();
</script>
@endpush
