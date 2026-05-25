@extends('layouts.app')

@section('title', (method_exists($station, 'managerLabel') ? $station->managerLabel() : ($station->manager ?? 'Distributore')) . ' – ' . ucwords(strtolower($station->municipality ?? '')))

@section('content')

{{-- Back --}}
<a href="{{ url()->previous() === url()->current() ? route('stations.index') : url()->previous() }}"
   class="inline-flex items-center gap-1.5 text-sm text-brand-600 font-medium mb-5 hover:text-brand-700 group">
    <svg class="w-4 h-4 transition-transform group-hover:-translate-x-0.5"
         fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
    </svg>
    Torna alla classifica
</a>

{{-- ── HEADER DISTRIBUTORE ────────────────────────────── --}}
<div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 mb-4">
    <div class="flex items-start gap-4">
        <div class="w-12 h-12 rounded-2xl bg-brand-100 flex items-center justify-center text-2xl flex-shrink-0">
            ⛽
        </div>
        <div class="flex-1 min-w-0">
            <h1 class="text-lg font-bold text-slate-800 leading-tight">
                {{ method_exists($station, 'managerLabel') ? $station->managerLabel() : ($station->manager ?? $station->name ?? 'Distributore') }}
            </h1>
            @if(($station->name ?? null) && strtolower($station->name) !== strtolower(method_exists($station, 'managerLabel') ? $station->managerLabel() : ($station->manager ?? '')))
                <p class="text-sm text-slate-500 mt-0.5">{{ $station->name }}</p>
            @endif
            <p class="text-sm text-slate-500 mt-1">{{ $station->address ?? '' }}</p>
            <p class="text-sm text-slate-400">{{ ucwords(strtolower($station->municipality ?? '')) }} ({{ $station->province ?? 'RO' }})</p>
        </div>
    </div>

    {{-- Azioni --}}
    <div class="mt-4 grid grid-cols-2 gap-2">
        @if(($station->lat ?? null) && ($station->lng ?? null))
            <a href="https://maps.google.com/?q={{ $station->lat }},{{ $station->lng }}"
               target="_blank" rel="noopener"
               class="flex items-center justify-center gap-2 py-2.5 rounded-xl
                      bg-slate-50 border border-slate-200 text-sm font-medium text-slate-600
                      hover:bg-brand-50 hover:border-brand-200 hover:text-brand-700 transition-colors">
                🗺 Google Maps
            </a>
        @endif
        <a href="{{ route('map.index', ['province' => $station->province ?? 'RO']) }}"
           class="flex items-center justify-center gap-2 py-2.5 rounded-xl
                  bg-slate-50 border border-slate-200 text-sm font-medium text-slate-600
                  hover:bg-brand-50 hover:border-brand-200 hover:text-brand-700 transition-colors">
            📍 Vedi su mappa
        </a>
    </div>
</div>

{{-- ── PREZZI ────────────────────────────────────────── --}}
<h2 class="text-xs font-semibold text-slate-400 uppercase tracking-widest mb-2.5 px-1">
    Prezzi comunicati
</h2>

@php
    // Definiamo $prices partendo dalla relazione dei prezzi se assente e raggruppiamoli per tipo carburante
    if (!isset($prices) || $prices->isEmpty()) {
        $rawPrices = $station->prices ?? collect();
        $prices = $rawPrices->groupBy('fuel_type');
    } elseif (!$prices instanceof \Illuminate\Support\Collection) {
        $prices = collect($prices)->groupBy('fuel_type');
    }
@endphp

<div class="space-y-2 mb-5">
    @forelse($prices as $fuelType => $fuelPrices)
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            {{-- Header tipo carburante --}}
            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-100 flex items-center gap-2">
                @php
                    $firstPrice = $fuelPrices->first();
                    $emoji = match(strtolower($fuelType)) {
                        'gasolio' => '⚫',
                        'gpl'     => '🟢',
                        'metano'  => '🔵',
                        default   => '🟢',
                    };
                @endphp
                <span class="text-base leading-none">{{ method_exists($firstPrice, 'fuelEmoji') ? $firstPrice->fuelEmoji() : $emoji }}</span>
                <span class="font-semibold text-sm text-slate-700">{{ $fuelType }}</span>
            </div>
            {{-- Righe prezzo --}}
            <div class="divide-y divide-slate-50">
                @foreach($fuelPrices->sortBy('is_self', SORT_REGULAR, true) as $priceItem)
                    <div class="flex items-center justify-between px-4 py-3">
                        <div>
                            <span class="text-sm font-medium text-slate-700">
                                {{ method_exists($priceItem, 'modeLabel') ? $priceItem->modeLabel() : ($priceItem->is_self ? 'Self Service' : 'Servito') }}
                            </span>
                            <p class="text-xs text-slate-400 mt-0.5">
                                @if(isset($priceItem->reported_at) && $priceItem->reported_at instanceof \Carbon\Carbon)
                                    {{ $priceItem->reported_at->format('d/m/Y H:i') }}
                                @elseif(isset($priceItem->updated_at))
                                    {{ \Carbon\Carbon::parse($priceItem->updated_at)->format('d/m/Y H:i') }}
                                @else
                                    {{ now()->format('d/m/Y H:i') }}
                                @endif
                            </p>
                        </div>
                        <span class="text-xl font-bold text-slate-800 tabular-nums">
                            {{ method_exists($priceItem, 'formattedPrice') ? $priceItem->formattedPrice() : number_format($priceItem->price ?? 0, 3, ',', '.') . ' €' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 text-center text-sm text-slate-400">
            Nessun prezzo comunicato al momento.
        </div>
    @endforelse
</div>

{{-- ── GRAFICO STORICO ───────────────────────────────── --}}
<h2 class="text-xs font-semibold text-slate-400 uppercase tracking-widest mb-2.5 px-1">
    Andamento storico (self service)
</h2>
<x-price-chart :station="$station" :days="30" />

@endsection
