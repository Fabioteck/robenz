@extends('layouts.app')

@section('title', 'RoBenz')

@section('content')

{{-- ── INTESTAZIONE ──────────────────────────────────────── --}}
<div class="mb-4">
    <div class="flex items-baseline justify-between">
        <h1 class="text-xl font-bold text-slate-800">
            Carburanti <span class="text-brand-600">Rovigo</span>
        </h1>
    </div>
</div>

{{-- ── SELETTORE CARBURANTE (bottoni, non menu) ─────────────── --}}
<x-fuel-selector
    :active="$fuelType ?? request('fuel', 'Benzina')"
    :mode="$mode ?? request('mode', 'self')"
    :province="$province ?? request('province', 'RO')"
    :municipality="$municipality ?? request('municipality')"
/>

{{-- ── FILTRI COMUNE + MODALITÀ ─────────────────────────────── --}}
<form method="GET" action="{{ route('stations.index') }}" class="mt-3 flex gap-2">
    <input type="hidden" name="fuel"     value="{{ $fuelType ?? request('fuel', 'Benzina') }}">
    <input type="hidden" name="mode"     value="{{ $mode ?? request('mode', 'self') }}">
    <input type="hidden" name="province" value="{{ $province ?? request('province', 'RO') }}">

    {{-- Select comune --}}
    <div class="relative flex-1">
        <select name="municipality" onchange="this.form.submit()"
                class="w-full appearance-none bg-white border border-slate-200 rounded-xl
                       pl-3 pr-8 py-2.5 text-sm text-slate-700
                       focus:outline-none focus:ring-2 focus:ring-brand-400 focus:border-transparent
                       transition-colors cursor-pointer">
            <option value="">📍 Tutti i comuni</option>
           @foreach(($municipalities ?? $comuni ?? []) as $mun)
    <option value="{{ $mun }}" {{ ($municipality ?? request('municipality')) === $mun ? 'selected' : '' }}>
        {{ ucwords(strtolower($mun)) }}
    </option>
@endforeach

        </select>
        <div class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-slate-400">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </div>
    </div>

    {{-- Toggle Self / Servito --}}
    <div class="flex bg-white border border-slate-200 rounded-xl overflow-hidden text-sm flex-shrink-0">
        <a href="{{ route('stations.index', ['fuel' => $fuelType ?? request('fuel', 'Benzina'), 'mode' => 'self', 'province' => $province ?? request('province', 'RO'), 'municipality' => $municipality ?? request('municipality')]) }}"
           class="px-3 py-2.5 font-medium transition-colors
                  {{ ($mode ?? request('mode', 'self')) === 'self' ? 'bg-brand-700 text-white' : 'text-slate-500 hover:bg-slate-50' }}">
            Self
        </a>
        <a href="{{ route('stations.index', ['fuel' => $fuelType ?? request('fuel', 'Benzina'), 'mode' => 'served', 'province' => $province ?? request('province', 'RO'), 'municipality' => $municipality ?? request('municipality')]) }}"
           class="px-3 py-2.5 font-medium transition-colors border-l border-slate-100
                  {{ ($mode ?? request('mode', 'self')) === 'served' ? 'bg-brand-700 text-white' : 'text-slate-500 hover:bg-slate-50' }}">
            Servito
        </a>
    </div>
</form>

{{-- ── LEGENDA SEMAFORO ──────────────────────────────────── --}}
<details class="mt-3 text-xs text-slate-500 bg-white border border-slate-100 rounded-xl px-4 py-2.5 cursor-pointer">
    <summary class="font-medium select-none flex items-center gap-1">
        <span>ℹ️</span> Come leggere i colori
    </summary>
    <ul class="mt-2.5 space-y-1.5 pl-1">
        <li class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 flex-shrink-0"></span>
            Prezzo aggiornato nelle ultime 24h
        </li>
        <li class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-amber-400 flex-shrink-0"></span>
            Aggiornato ieri
        </li>
        <li class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-red-400 flex-shrink-0"></span>
            Non aggiornato da 2+ giorni
        </li>
    </ul>
</details>

{{-- ── LISTA DISTRIBUTORI ────────────────────────────────── --}}
<div class="mt-4">

    @if($stations->isEmpty())
        <div class="text-center py-16 text-slate-400">
            <div class="text-4xl mb-3">⛽</div>
            <p class="font-semibold text-slate-500">Nessun distributore trovato</p>
            <p class="text-sm mt-1">Prova a cambiare comune o tipo di carburante</p>
            @if($municipality ?? request('municipality'))
                <a href="{{ route('stations.index', ['fuel' => $fuelType ?? request('fuel', 'Benzina'), 'mode' => $mode ?? request('mode', 'self')]) }}"
                   class="mt-4 inline-block text-sm text-brand-600 font-medium hover:underline">
                    → Vedi tutti i comuni
                </a>
            @endif
        </div>
    @else
        {{-- Counter + prezzo range --}}
        <div class="flex items-center justify-between mb-3">
            <p class="text-xs text-slate-400">
                <span class="font-semibold text-slate-600">{{ $stations->count() }}</span>
                distributori
                @if($municipality ?? request('municipality'))· <strong>{{ ucwords(strtolower($municipality ?? request('municipality'))) }}</strong>@endif
                · {{ $fuelType ?? request('fuel', 'Benzina') }}
                {{ ($mode ?? request('mode', 'self')) === 'self' ? 'Self' : 'Servito' }}
            </p>
            @php
                $min = $stations->first()->price ?? null;
                $max = $stations->last()->price ?? null;
            @endphp
            @if($min && $max && $min != $max)
                <p class="text-xs text-slate-400">
                    {{ number_format($min,3,',','.') }} – {{ number_format($max,3,',','.') }} €/L
                </p>
            @endif
        </div>

        <div class="space-y-1.5">
            @foreach($stations as $i => $station)
                <x-station-card
                    :station="$station"
                    :rank="$i + 1"
                    :is-cheapest="$i === 0"
                />
            @endforeach
        </div>
    @endif
</div>

@endsection
