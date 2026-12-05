@extends('layouts.app')

@section('title', $station->managerLabel() . ' – ' . ucwords(strtolower($station->municipality)))

@section('content')

{{-- Back --}}
<a href="{{ route('stations.index') }}"
   class="inline-flex items-center gap-1.5 text-sm text-brand-600 font-medium mb-5 hover:text-brand-700 group">
    <svg class="w-4 h-4 transition-transform group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
    </svg>
    Torna alla classifica
</a>

{{-- HEADER DISTRIBUTORE --}}
<div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 mb-4">
    <div class="flex items-start gap-4">
        <div class="w-12 h-12 rounded-2xl bg-brand-100 flex items-center justify-center text-2xl flex-shrink-0">⛽</div>
        <div class="flex-1 min-w-0">
            <h1 class="text-lg font-bold text-slate-800 leading-tight">{{ $station->managerLabel() }}</h1>
            @if($station->name && strtolower($station->name) !== strtolower($station->managerLabel()))
                <p class="text-sm text-slate-500 mt-0.5">{{ $station->name }}</p>
            @endif
            <p class="text-sm text-slate-500 mt-1">{{ $station->address }}</p>
            <p class="text-sm text-slate-400">{{ ucwords(strtolower($station->municipality)) }} ({{ $station->province }})</p>
        </div>
    </div>

    {{-- Link azioni --}}
    <div class="mt-4 grid grid-cols-2 gap-2">
        @if($station->lat && $station->lng)
            <a href="https://maps.google.com/?q={{ $station->lat }},{{ $station->lng }}"
               target="_blank" rel="noopener"
               class="flex items-center justify-center gap-2 py-2.5 rounded-xl bg-slate-50
                      border border-slate-200 text-sm font-medium text-slate-600
                      hover:bg-brand-50 hover:border-brand-200 hover:text-brand-700 transition-colors">
                🗺 Google Maps
            </a>
        @endif
        <a href="{{ route('map.index', ['province' => $station->province]) }}"
           class="flex items-center justify-center gap-2 py-2.5 rounded-xl bg-slate-50
                  border border-slate-200 text-sm font-medium text-slate-600
                  hover:bg-brand-50 hover:border-brand-200 hover:text-brand-700 transition-colors">
            📍 Vedi su mappa
        </a>
    </div>
</div>

{{-- TASK 5: Mappa Leaflet inline --}}
@if($station->lat && $station->lng)
<div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 mb-4">
    <h2 class="text-xs font-semibold text-slate-400 uppercase tracking-widest mb-3">Posizione</h2>
    <div id="station-map"
         class="w-full rounded-xl overflow-hidden border border-slate-100"
         style="height: 220px; z-index: 0;">
    </div>
</div>
@endif

{{-- PREZZI --}}
<h2 class="text-xs font-semibold text-slate-400 uppercase tracking-widest mb-2.5 px-1">Prezzi comunicati</h2>

@if($prices->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-100 p-8 text-center text-slate-400 text-sm mb-4">
        Nessun prezzo disponibile per questo impianto.
    </div>
@else
    <div class="space-y-2 mb-5">
        @foreach($prices as $fuelType => $fuelPrices)
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-100 flex items-center gap-2">
                    <span class="text-base leading-none">{{ $fuelPrices->first()->fuelEmoji() }}</span>
                    <span class="font-semibold text-sm text-slate-700">{{ $fuelType }}</span>
                </div>
                <div class="divide-y divide-slate-50">
                    @foreach($fuelPrices->sortByDesc('is_self') as $price)
                        <div class="flex items-center justify-between px-4 py-3">
                            <div>
                                <span class="text-sm font-medium text-slate-700">{{ $price->modeLabel() }}</span>
                                <p class="text-xs text-slate-400 mt-0.5">
                                    {{ $price->reported_at?->format('d/m/Y H:i') ?? '–' }}
                                </p>
                            </div>
                            <span class="text-xl font-bold text-slate-800 tabular-nums">
                                {{ $price->formattedPrice() }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@endif

{{-- GRAFICO STORICO --}}
<h2 class="text-xs font-semibold text-slate-400 uppercase tracking-widest mb-2.5 px-1">
    Andamento storico (self service)
</h2>
<x-price-chart :station="$station" :days="30" />

@endsection

{{-- TASK 5: Leaflet scripts --}}
@push('scripts')
@if($station->lat && $station->lng)
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    var lat = {{ (float) $station->lat }};
    var lng = {{ (float) $station->lng }};
    var name = {{ Js::from($station->managerLabel()) }};
    var address = {{ Js::from($station->address) }};

    var map = L.map('station-map', {
        center: [lat, lng],
        zoom: 15,
        zoomControl: true,
        scrollWheelZoom: false,
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        maxZoom: 18,
    }).addTo(map);

    // Marker verde personalizzato
    var svgIcon = L.divIcon({
        html: '<svg width="36" height="36" viewBox="0 0 36 36" xmlns="http://www.w3.org/2000/svg">' +
              '<circle cx="18" cy="18" r="14" fill="#15803d" stroke="#fff" stroke-width="2.5" opacity="0.95"/>' +
              '<text x="18" y="23" text-anchor="middle" font-size="14" font-family="system-ui,sans-serif" fill="#fff">⛽</text>' +
              '</svg>',
        className: '',
        iconSize:   [36, 36],
        iconAnchor: [18, 18],
        popupAnchor: [0, -20],
    });

    var popup = '<div style="font-family:system-ui,sans-serif;min-width:160px">' +
        '<div style="font-weight:700;font-size:13px;margin-bottom:4px">⛽ ' + name + '</div>' +
        '<div style="font-size:11px;color:#64748b">' + address + '</div>' +
        '</div>';

    L.marker([lat, lng], { icon: svgIcon })
        .bindPopup(popup)
        .addTo(map)
        .openPopup();
})();
</script>
@endif
@endpush
