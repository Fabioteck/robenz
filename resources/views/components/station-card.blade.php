{{--
    Componente: station-card
    Props:
        $station     → Station model (con price, reported_at iniettati dallo scope)
        $rank        → int
        $isCheapest  → bool
--}}
@props(['station', 'rank', 'isCheapest' => false])

@php
    // Se la stazione arriva dalla cache come array, la convertiamo in un modello Eloquent
    if (is_array($station)) {
        $station = (new \App\Models\Station())->newFromBuilder($station);
    }

    // Calcolo della freschezza (fallbacks se non è un oggetto nativo)
    $freshness = method_exists($station, 'freshnessStatus') ? $station->freshnessStatus() : 'green';
    
    $freshColor = match($freshness) {
        'green'  => 'bg-emerald-400',
        'yellow' => 'bg-amber-400',
        'red'    => 'bg-red-400',
        default  => 'bg-slate-300',
    };
    
    $freshTitle = match($freshness) {
        'green'  => 'Aggiornato nelle ultime 24h',
        'yellow' => 'Aggiornato ieri',
        'red'    => 'Non aggiornato da 2+ giorni',
        default  => 'Data sconosciuta',
    };

    // Lettura sicura del manager / label
    $managerLabel = method_exists($station, 'managerLabel') 
        ? $station->managerLabel() 
        : ($station->manager ?? $station->name ?? 'Distributore');
        
    $address = $station->address ?? '';
    $municipality = $station->municipality ?? '';
    $price = $station->price ?? 0;
@endphp

<a href="{{ route('stations.show', $station) }}"
   class="fade-up group flex items-center gap-3 bg-white rounded-2xl px-4 py-3.5
          border transition-all duration-150
          {{ $isCheapest
              ? 'border-brand-300 shadow-sm shadow-brand-100 ring-1 ring-brand-200'
              : 'border-slate-100 hover:border-brand-200 hover:shadow-sm' }}">

    {{-- Rank badge --}}
    <div class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center
                text-xs font-bold tabular-nums
                {{ $isCheapest
                    ? 'bg-brand-600 text-white'
                    : 'bg-slate-100 text-slate-500 group-hover:bg-brand-50 group-hover:text-brand-600' }}">
        {{ $rank }}
    </div>

    {{-- Info --}}
    <div class="flex-1 min-w-0">
        <div class="flex items-center gap-1.5 mb-0.5 flex-wrap">
            {{-- Semaforo freschezza --}}
            <span class="w-2 h-2 rounded-full flex-shrink-0 {{ $freshColor }}"
                  title="{{ $freshTitle }}"></span>

            <span class="font-semibold text-sm text-slate-800 truncate leading-snug">
                {{ $managerLabel }}
            </span>

            @if($isCheapest)
                <span class="inline-flex items-center gap-0.5 text-xs font-bold
                             bg-brand-100 text-brand-700 px-2 py-0.5 rounded-full flex-shrink-0">
                    🏆 Più economico
                </span>
            @endif
        </div>
        <p class="text-xs text-slate-400 truncate">
            {{ $address }}, {{ ucwords(strtolower($municipality)) }}
        </p>
    </div>

    {{-- Prezzo --}}
    <div class="flex-shrink-0 text-right">
        <div class="text-lg font-bold tabular-nums
                    {{ $isCheapest ? 'text-brand-600' : 'text-slate-800' }}">
            {{ number_format($price, 3, ',', '.') }}
        </div>
        <div class="text-xs text-slate-400">€/L</div>
    </div>

    {{-- Chevron --}}
    <div class="flex-shrink-0 text-slate-300 group-hover:text-brand-400 transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
    </div>
</a>
