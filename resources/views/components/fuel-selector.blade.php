{{--
    Componente: fuel-selector
    Bottoni icona per selezionare il tipo di carburante.
    Sostituisce il <select> con pill buttons moderni.

    Props:
        $active       → 'Benzina' | 'Gasolio' | 'GPL' | 'Metano'
        $mode         → 'self' | 'served'
        $province     → string
        $municipality → string (opzionale)
--}}
@props(['active', 'mode', 'province' => 'RO', 'municipality' => ''])

@php
$fuels = [
    'Benzina' => ['icon' => '🟢', 'label' => 'Benzina',  'short' => 'BNZ'],
    'Gasolio' => ['icon' => '🔵', 'label' => 'Gasolio',  'short' => 'GAS'],
    'GPL'     => ['icon' => '🟣', 'label' => 'GPL',      'short' => 'GPL'],
    'Metano'  => ['icon' => '🟠', 'label' => 'Metano',   'short' => 'GAS'],
];
@endphp

<div class="flex gap-2 overflow-x-auto scrollbar-hide pb-1" role="group" aria-label="Tipo carburante">
    @foreach($fuels as $type => $f)
        @php
            $isActive = $active === $type;
            $url = route('stations.index', array_filter([
                'fuel'         => $type,
                'mode'         => $mode,
                'province'     => $province,
                'municipality' => $municipality,
            ]));
        @endphp
        <a href="{{ $url }}"
           role="button"
           aria-pressed="{{ $isActive ? 'true' : 'false' }}"
           title="{{ $f['label'] }}"
           class="flex-shrink-0 flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold
                  border transition-all duration-150 select-none
                  {{ $isActive
                      ? 'bg-brand-700 text-white border-brand-700 shadow-sm shadow-brand-200'
                      : 'bg-white text-slate-600 border-slate-200 hover:border-brand-400 hover:text-brand-700 hover:bg-brand-50' }}">
            <span class="text-base leading-none">{{ $f['icon'] }}</span>
            <span class="hidden sm:inline">{{ $f['label'] }}</span>
            <span class="sm:hidden font-bold text-xs tracking-wide">{{ $f['short'] }}</span>
        </a>
    @endforeach
</div>
