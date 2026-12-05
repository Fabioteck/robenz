@extends('layouts.app')

@section('title', 'RoBenz')

@section('content')

{{-- INTESTAZIONE --}}
<div class="mb-4 flex items-baseline justify-between">
    <h1 class="text-xl font-bold text-slate-800">
        @php $pNames = ['RO'=>'Rovigo','PD'=>'Padova','VE'=>'Venezia','VR'=>'Verona','VI'=>'Vicenza','TV'=>'Treviso','BL'=>'Belluno']; @endphp Carburanti <span class="text-brand-600">{{ $pNames[$province] ?? $province }}</span>
    </h1>
    @if($lastUpdate)
        <span class="text-xs text-slate-400">
            {{ \Carbon\Carbon::parse($lastUpdate)->format('d/m/Y') }}
        </span>
    @endif
</div>

{{-- BOTTONI CARBURANTE - TASK 1 --}}
<div class="flex gap-2 overflow-x-auto scrollbar-hide pb-1 mb-3">
    @foreach(['Benzina'=>'🟢','Gasolio'=>'🔵','GPL'=>'🟣','Metano'=>'🟠'] as $type => $icon)
        <a href="{{ route('stations.index', array_merge(request()->except(['page']), ['fuel'=>$type, 'municipality'=>$municipality])) }}"
           class="flex-shrink-0 flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold border transition-all duration-150 select-none
                  {{ $fuelType === $type ? 'bg-brand-700 text-white border-brand-700 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:border-brand-400 hover:text-brand-700 hover:bg-brand-50' }}">
            <span class="text-base leading-none">{{ $icon }}</span>
            <span class="hidden sm:inline">{{ $type }}</span>
        </a>
    @endforeach
    <span style="margin-left:auto;display:inline-flex;align-items:center;gap:4px;padding:6px 12px;border-radius:9999px;background:#f0fdf4;border:1px solid #bbf7d0;color:#15803d;font-size:12px;font-weight:700;white-space:nowrap;">
        📍 {{ $pNames[$province] ?? $province }} ({{ $province }})
    </span>
</div>

{{-- FILTRI: comune + self/servito --}}
<form method="GET" action="{{ route('stations.index') }}" class="flex gap-2 mb-3">
    <input type="hidden" name="fuel"     value="{{ $fuelType }}">
    <input type="hidden" name="mode"     value="{{ $mode }}">
    <input type="hidden" name="province" value="{{ $province }}">

        <div class="relative" style="min-width:130px;">
        <select aria-label="Provincia" onchange="rbChangeProvince(this.value)"
                class="w-full appearance-none bg-white border border-slate-200 rounded-xl pl-3 pr-7 py-2.5 text-sm font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-400 cursor-pointer">
            @foreach(["RO"=>"Rovigo","PD"=>"Padova","VE"=>"Venezia","VR"=>"Verona","VI"=>"Vicenza","TV"=>"Treviso","BL"=>"Belluno"] as $pCode => $pLabel)
                <option value="{{ $pCode }}" {{ $province === $pCode ? "selected" : "" }}>🏛️ {{ $pLabel }}</option>
            @endforeach
        </select>
        <div class="pointer-events-none absolute inset-y-0 right-2 flex items-center text-slate-400">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </div>
    </div>

    <div class="relative flex-1">
        <select name="municipality" onchange="this.form.submit()"
                    class="w-full appearance-none bg-white border border-slate-200 rounded-xl pl-3 pr-8 py-2.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-400 cursor-pointer">
                <option value="">📍 Tutti i comuni</option>
                @foreach($municipalities as $mun)
                    @php
                        // Assicuriamoci che $mun sia una stringa e non un oggetto/array
                        $munString = is_array($mun) ? ($mun['name'] ?? head($mun)) : (string)$mun;
                        
                        // Estraiamo il valore corrente di confronto in modo sicuro
                        $currentValue = is_array($municipality) ? (head($municipality) ?? '') : (string)$municipality;
                    @endphp
                    <option value="{{ $munString }}" {{ strtoupper($currentValue) === strtoupper($munString) ? 'selected' : '' }}>
                        {{ ucwords(strtolower($munString)) }}
                    </option>
                @endforeach
            </select>

        <div class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-slate-400">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </div>
    </div>

    {{-- TASK 1: Toggle Self/Servito --}}
    <div class="flex bg-white border border-slate-200 rounded-xl overflow-hidden text-sm flex-shrink-0">
        <a href="{{ route('stations.index', array_merge(request()->except(['mode','page']), ['mode'=>'self'])) }}"
           class="px-3 py-2.5 font-medium transition-colors {{ $mode==='self' ? 'bg-brand-700 text-white' : 'text-slate-500 hover:bg-slate-50' }}">
            Self
        </a>
        <a href="{{ route('stations.index', array_merge(request()->except(['mode','page']), ['mode'=>'served'])) }}"
           class="px-3 py-2.5 font-medium transition-colors border-l border-slate-100 {{ $mode==='served' ? 'bg-brand-700 text-white' : 'text-slate-500 hover:bg-slate-50' }}">
            Servito
        </a>
    </div>
</form>

{{-- TASK 3: Legenda semaforo --}}
<details class="mb-4 text-xs text-slate-500 bg-white border border-slate-100 rounded-xl px-4 py-2.5 cursor-pointer">
    <summary class="font-medium select-none flex items-center gap-1.5">
        <span>ℹ️</span> Come leggere i colori
    </summary>
    <ul class="mt-2.5 space-y-1.5 pl-1">
        <li class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 inline-block flex-shrink-0"></span>
            Prezzo aggiornato nelle ultime 24h
        </li>
        <li class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-amber-400 inline-block flex-shrink-0"></span>
            Aggiornato ieri (24-48h fa)
        </li>
        <li class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-red-400 inline-block flex-shrink-0"></span>
            Non aggiornato da 2+ giorni
        </li>
    </ul>
</details>

{{-- LISTA --}}
@if($stations->isEmpty())
    <div class="text-center py-16 text-slate-400">
        <div class="text-4xl mb-3">⛽</div>
        <p class="font-semibold text-slate-500">Nessun distributore trovato</p>
        <p class="text-sm mt-1">Prova a cambiare comune o tipo di carburante</p>
        @if($municipality)
            <a href="{{ route('stations.index', ['fuel'=>$fuelType,'mode'=>$mode]) }}"
               class="mt-4 inline-block text-sm text-brand-600 font-medium hover:underline">
                → Vedi tutti i comuni
            </a>
        @endif
    </div>
@else
    {{-- Counter + range prezzi --}}
    <div class="flex items-center justify-between mb-3">
        <p class="text-xs text-slate-400">
            <span class="font-semibold text-slate-600">{{ $stations->total() }}</span> distributori
            @if($municipality) · <strong>{{ ucwords(strtolower($municipality)) }}</strong> @endif
            · {{ $fuelType }} {{ $mode === 'self' ? 'Self' : 'Servito' }}
        </p>
        @php
            $minP = $stations->min('price');
            $maxP = $stations->max('price');
        @endphp
        @if($minP && $maxP && $minP != $maxP)
            <p class="text-xs text-slate-400 tabular-nums">
                {{ number_format($minP,3,',','.') }} – {{ number_format($maxP,3,',','.') }} €/L
            </p>
        @endif
    </div>

    <div class="space-y-1.5 mb-5">
        @foreach($stations as $i => $station)
            @php
                $globalRank = ($stations->currentPage() - 1) * $stations->perPage() + $i + 1;
                $isCheapest = $globalRank === 1;
            @endphp
            <x-station-card :station="$station" :rank="$globalRank" :is-cheapest="$isCheapest" />
        @endforeach
    </div>

    {{-- TASK 4: Paginazione verde --}}
    @if($stations->hasPages())
        <div class="flex items-center justify-center gap-1 flex-wrap">
            @if($stations->onFirstPage())
                <span class="px-3 py-2 rounded-xl text-sm text-slate-300 bg-white border border-slate-100 cursor-not-allowed">←</span>
            @else
                <a href="{{ $stations->previousPageUrl() }}"
                   class="px-3 py-2 rounded-xl text-sm font-medium bg-white border border-slate-200 text-slate-600 hover:bg-brand-50 hover:border-brand-300 hover:text-brand-700 transition-colors">←</a>
            @endif

            @foreach($stations->getUrlRange(1, $stations->lastPage()) as $page => $url)
                @if($page == $stations->currentPage())
                    <span class="px-3 py-2 rounded-xl text-sm font-bold bg-brand-700 text-white border border-brand-700 min-w-[2.5rem] text-center">{{ $page }}</span>
                @elseif(abs($page - $stations->currentPage()) <= 2 || $page === 1 || $page === $stations->lastPage())
                    <a href="{{ $url }}"
                       class="px-3 py-2 rounded-xl text-sm font-medium bg-white border border-slate-200 text-slate-600 hover:bg-brand-50 hover:border-brand-300 hover:text-brand-700 transition-colors min-w-[2.5rem] text-center">{{ $page }}</a>
                @elseif(abs($page - $stations->currentPage()) === 3)
                    <span class="px-2 py-2 text-slate-400 text-sm">…</span>
                @endif
            @endforeach

            @if($stations->hasMorePages())
                <a href="{{ $stations->nextPageUrl() }}"
                   class="px-3 py-2 rounded-xl text-sm font-medium bg-white border border-slate-200 text-slate-600 hover:bg-brand-50 hover:border-brand-300 hover:text-brand-700 transition-colors">→</a>
            @else
                <span class="px-3 py-2 rounded-xl text-sm text-slate-300 bg-white border border-slate-100 cursor-not-allowed">→</span>
            @endif
        </div>
        <p class="text-center text-xs text-slate-400 mt-2">
            Pagina {{ $stations->currentPage() }} di {{ $stations->lastPage() }}
        </p>
    @endif
@endif

@endsection
