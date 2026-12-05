@extends('layouts.app')

@section('title', 'RoBenz')

{{-- Iniettiamo il CSS usando lo stack nativo del tuo tema, esattamente come fai nel dettaglio --}}
@push('styles')
@endpush

@section('content')

{{-- FORM COMPLETO DEI FILTRI --}}
<form method="GET" action="{{ route('map.index') }}" class="space-y-3 mb-4">
    
    {{-- 1. BOTTONI CARBURANTE --}}
    <div class="flex gap-2 overflow-x-auto scrollbar-hide pb-1">
        @foreach(['Benzina'=>'🟢','Gasolio'=>'🔵','GPL'=>'🟣','Metano'=>'🟠'] as $type => $icon)
            <button type="submit" name="fuel" value="{{ $type }}"
               class="flex-shrink-0 flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold
                      border transition-all duration-150 select-none cursor-pointer
                      {{ $fuelType === $type
                          ? 'bg-green-50 text-green-700 border-green-700 shadow-sm font-bold'
                          : 'bg-white text-slate-600 border-slate-200 hover:border-green-400 hover:bg-green-50' }}">
                <span class="text-base leading-none">{{ $icon }}</span>
                <span>{{ $type }}</span>
            </button>
        @endforeach
        <input type="hidden" name="province" value="{{ $province }}">
        <input type="hidden" name="mode" value="{{ $mode }}">
    </div>

    {{-- 2. SELEZIONE PROVINCIA E TOGGLE SELF/SERVITO IN LINEA --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
        
        {{-- MENU A TENDINA PROVINCE --}}
        <div>
            <select name="province" onchange="this.form.submit()" 
                    class="w-full bg-white border border-slate-200 text-slate-700 px-4 py-2 rounded-xl text-sm focus:border-green-600 focus:outline-none cursor-pointer appearance-none">
                @foreach(['RO' => 'Rovigo', 'PD' => 'Padova', 'VE' => 'Venezia', 'VR' => 'Verona', 'VI' => 'Vicenza', 'BL' => 'Belluno', 'TV' => 'Treviso'] as $code => $name)
                    <option value="{{ $code }}" {{ $province === $code ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>
        </div>

        {{-- TOGGLE SELF / SERVITO --}}
        <div class="flex p-0.5 bg-slate-100 rounded-xl border border-slate-200/60">
            <button type="submit" name="mode" value="self"
               class="flex-1 text-center py-1.5 rounded-lg text-sm font-medium transition-all cursor-pointer
                      {{ $mode === 'self' ? 'bg-white text-slate-800 shadow-sm font-semibold' : 'text-slate-500 hover:text-slate-800' }}">
                Self
            </button>
            <button type="submit" name="mode" value="served"
               class="flex-1 text-center py-1.5 rounded-lg text-sm font-medium transition-all cursor-pointer
                      {{ $mode === 'served' ? 'bg-white text-slate-800 shadow-sm font-semibold' : 'text-slate-500 hover:text-slate-800' }}">
                Servito
            </button>
        </div>
        
    </div>

    {{-- Mantiene l'input nascosto per il carburante attuale --}}
    <input type="hidden" name="fuel" value="{{ $fuelType }}">
    
    {{-- Soluzione per evitare errori se la rotta o i componenti cercano il comune --}}
    @if(isset($municipality))
        <input type="hidden" name="municipality" value="{{ $municipality }}">
    @endif
</form>

{{-- LEGENDA COLORI PREZZO --}}
<div class="flex items-center gap-4 mb-3 text-xs text-slate-500 bg-white border border-slate-100 rounded-xl px-4 py-2.5 shadow-sm">
    <span class="font-medium text-slate-600">Prezzo:</span>
    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-green-600 inline-block"></span> Economico</span>
    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-amber-400 inline-block"></span> Medio</span>
    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-red-500 inline-block"></span> Caro</span>
</div>

{{-- CONTAINER MAPPA --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-3">
    <div id="map" style="width: 100%; height: 62vh; min-height: 420px; max-height: 600px; z-index: 1;"></div>
</div>

{{-- COUNTER --}}
<p id="map-counter" class="text-xs text-slate-400 text-center">
    {{ isset($stations) ? count($stations) : 0 }} distributori trovati
</p>

@endsection

@push('scripts')

<script>
    console.log("Map blade script is being executed.");

    function initGlobalMap() {
        if (typeof L === 'undefined' || L === null) {
            console.error("Leaflet library 'L' is not defined.");
            return;
        }

        // Fallback di sicurezza se le variabili non arrivano dal Controller
        const lat = {{ $center['lat'] ?? 45.0706 }};
        const lng = {{ $center['lng'] ?? 11.7892 }};
        const zoom = 11;

        const map = L.map('map').setView([lat, lng], zoom);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://openstreetmap.org">OpenStreetMap</a> contributors',
            maxZoom: 18,
        }).addTo(map);

        // Corregge i riquadri grigi mancanti al caricamento
        setTimeout(function () {
            map.invalidateSize();
        }, 750);

        // Generatore icone SVG personalizzate
        function makeIcon(color, isFirst) {
            var size = isFirst ? 38 : 30;
            var svg  =
                '<svg width="' + size + '" height="' + size + '" viewBox="0 0 38 38" xmlns="http://w3.org">' +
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

        // Endpoint API GeoJSON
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
                var rawFeatures = data.features || [];
                var features = Array.isArray(rawFeatures) ? rawFeatures : Object.values(rawFeatures);
                var meta     = data.meta     || {};

                if (features.length === 0) {
                    counter.textContent = 'Nessun distributore trovato con i filtri selezionati.';
                    return;
                }

                var bounds      = [];
                var freshDot    = { green: '🟢', yellow: '🟡', red: '🔴' };

                features.forEach(function (f, idx) {
                    var coords  = f.geometry.coordinates; // Array [lng, lat]
                    var p       = f.properties;
                    var isFirst = idx === 0;

                    // Corretto l'ordine delle coordinate per Leaflet: [lat, lng]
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

                // Adatta lo zoom sui marker reali caricati
                if (bounds.length > 0) {
                    map.fitBounds(bounds, { padding: [28, 28], maxZoom: 13 });
                }

                // Aggiorna contatore testuale
                var minFmt = meta.min_price ? meta.min_price.toFixed(3).replace('.', ',') : '–';
                var maxFmt = meta.max_price ? meta.max_price.toFixed(3).replace('.', ',') : '–';
                counter.textContent =
                    features.length + ' distributori · ' +
                    (meta.fuel_type || '') + ' · ' +
                    'da €' + minFmt + ' a €' + maxFmt;
            })
            .catch(function (err) {
                console.error(err);
                counter.textContent = 'Errore nel caricamento dei dati dal server.';
            });
    }

    // Inizializzazione corretta al caricamento della pagina
    document.addEventListener('DOMContentLoaded', function() {
        initGlobalMap();
    });
</script>
@endpush