@props(['station', 'rank', 'isCheapest' => false])

@php
    // Estrazione sicura dei dati (gestisce sia Array da Cache che Oggetti Eloquent)
    $stationId      = is_array($station) ? ($station['id'] ?? null) : $station->id;
    $reportedAtRaw  = is_array($station) ? ($station['reported_at'] ?? null) : $station->reported_at;
    $address        = is_array($station) ? ($station['address'] ?? '') : $station->address;
    $municipality   = is_array($station) ? ($station['municipality'] ?? '') : $station->municipality;
    $price          = is_array($station) ? ($station['price'] ?? 0) : $station->price;

    // Gestione sicura del brand/gestore (metodo dell'oggetto o chiave array)
    $managerLabel = '';
    if (is_object($station) && method_exists($station, 'managerLabel')) {
        $managerLabel = $station->managerLabel();
    } else {
        $managerLabel = is_array($station) ? ($station['name'] ?? $station['brand'] ?? $station['marche'] ?? 'Distributore') : ($station->name ?? 'Distributore');
    }

    // TASK 3: lettura corretta del timestamp e calcolo freshness
    $reportedAt = null;
    if (!empty($reportedAtRaw)) {
        try {
            $reportedAt = $reportedAtRaw instanceof \Carbon\Carbon
                ? $reportedAtRaw
                : \Carbon\Carbon::parse($reportedAtRaw);
        } catch (\Exception $e) {
            $reportedAt = null;
        }
    }

    $hours = $reportedAt ? now()->diffInHours($reportedAt) : 999;

    $freshColor = match(true) {
        $hours <= 24  => 'bg-emerald-400',
        $hours <= 48  => 'bg-amber-400',
        default       => 'bg-red-400',
    };
    $freshTitle = match(true) {
        $hours <= 24  => 'Aggiornato nelle ultime 24h',
        $hours <= 48  => 'Aggiornato ieri',
        default       => 'Non aggiornato da ' . round($hours / 24) . ' giorni',
    };
@endphp

<a href="{{ route('stations.show', $stationId) }}"
   class="fade-up group flex items-center gap-3 bg-white rounded-2xl px-4 py-3.5
          border transition-all duration-150
          {{ $isCheapest
              ? 'border-brand-300 shadow-sm shadow-brand-100 ring-1 ring-brand-200'
              : 'border-slate-100 hover:border-brand-200 hover:shadow-sm' }}">

    <div class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center
                text-xs font-bold tabular-nums
                {{ $isCheapest
                    ? 'bg-brand-600 text-white'
                    : 'bg-slate-100 text-slate-500 group-hover:bg-brand-50 group-hover:text-brand-600' }}">
        {{ $rank }}
    </div>

    <div class="flex-1 min-w-0">
        <div class="flex items-center gap-1.5 mb-0.5 flex-wrap">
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

    <div class="flex-shrink-0 text-right">
        <div class="text-lg font-bold tabular-nums {{ $isCheapest ? 'text-brand-600' : 'text-slate-800' }}">
            {{ number_format($price, 3, ',', '.') }}
        </div>
        <div class="text-xs text-slate-400">€/L</div>
    </div>

    <div class="flex-shrink-0 text-slate-300 group-hover:text-brand-400 transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
    </div>
</a>
