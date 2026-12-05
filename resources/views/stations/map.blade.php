@extends('layouts.app')

{{-- Iniettiamo il CSS usando lo stack nativo del tuo tema, esattamente come fai nel dettaglio --}}
@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" integrity="sha512-RjHwIBV1PZ52922Wp8l3X1vD9W7Fz1l3Z7w111322zZ==" crossorigin="" />
@endpush

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="mb-5">
        <h1 class="text-2xl font-bold text-slate-800">🗺️ Mappa Distributori ({{ $province }})</h1>
        <p class="text-sm text-slate-500">Visualizza tutti i punti di rifornimento geolocalizzati sulla mappa.</p>
    </div>

    <!-- Contenitore HTML della mappa -->
    <div id="map" class="w-full h-[600px] rounded-2xl border border-slate-100 shadow-sm z-0"></div>
</div>



@push('scripts')
<script>
    console.log("Map blade script is being executed.");

    function initGlobalMap() {
        console.log("initGlobalMap called.");
        console.log("Type of L before check:", typeof L);

        const mapContainer = document.getElementById('map');
        if (!mapContainer) {
            console.error("Map container element '#map' not found.");
            return;
        }

        if (typeof L === 'undefined' || L === null) {
            console.error("Leaflet library 'L' is not defined or is null. Ensure app.js is loaded correctly and imports Leaflet.");
            return;
        }

        console.log("Leaflet library 'L' is defined and map container is found.");
        console.log('Setting view to:', [{{ $defaultCenter['lat'] }}, {{ $defaultCenter['lng'] }}], 'zoom:', {{ $defaultCenter['zoom'] }});

        const map = L.map('map').setView([{{ $defaultCenter['lat'] }}, {{ $defaultCenter['lng'] }}], {{ $defaultCenter['zoom'] }});

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        @foreach($stations as $station)
            @if(!empty($station->latitude) && !empty($station->longitude) && $station->latitude != 0)
                console.log('Adding marker for station ID: {{ $station->id }} at coordinates:', [{{ $station->latitude }}, {{ $station->longitude }}]);
                L.marker([{{ $station->latitude }}, {{ $station->longitude }}])
                    .addTo(map)
                    .bindPopup(`
                        <div class="p-1">
                            <strong class="text-sm block text-slate-900">{{ $station->name }}</strong>
                            <span class="text-xs text-slate-500 block mb-2">{{ $station->address }}, {{ $station->municipality }}</span>
                            <a href="{{ route('stations.show', $station->id) }}" class="text-xs font-bold text-brand-600 hover:underline block">
                                Vedi prezzi al dettaglio →
                            </a>
                        </div>
                    `);
            @endif
        @endforeach
        console.log("Map initialization complete.");
    }

    initGlobalMap();
</script>
@endpush
