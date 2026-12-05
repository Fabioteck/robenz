@extends('layouts.app')

@section('title', 'Statistiche – RoBenz')

@push('head')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns@3.0.0/dist/chartjs-adapter-date-fns.bundle.min.js"></script>
@endpush

@section('content')

{{-- HEADER --}}
<div class="mb-5">
    <h1 class="text-xl font-bold text-slate-800 mb-1">
        📊 Statistiche <span class="text-brand-600">{{ $province }}</span>
    </h1>
    <p class="text-xs text-slate-400">
        Prezzi self service · ultimi {{ $days }} giorni · dati MIMIT
    </p>
</div>

{{-- STATO DATI --}}
@if(empty($summary))
    <div class="bg-white rounded-2xl border border-slate-100 p-10 text-center text-slate-400">
        <div class="text-5xl mb-4">📊</div>
        <p class="font-semibold text-slate-600 text-base mb-2">Nessun dato statistico disponibile</p>
        <p class="text-sm mb-5">Esegui questi comandi sul server per generare le statistiche:</p>
        <div class="bg-slate-50 rounded-xl px-5 py-4 text-left inline-block space-y-1.5">
            <code class="text-xs text-brand-700 block font-mono">php artisan db:seed --class=MonthlyHistorySeeder</code>
            <code class="text-xs text-brand-700 block font-mono">php artisan stats:compute --days=31</code>
        </div>
        <p class="text-xs text-slate-400 mt-4">
            Oppure aspetta domani: il sistema calcola le statistiche automaticamente alle 10:00.
        </p>
    </div>

@else

    @php
        $fuelMeta = [
            'Benzina' => [
                'icon'    => '🟢',
                'avgCss'  => 'text-brand-700',
                'bgCss'   => 'bg-brand-50',
                'border'  => 'border-brand-200',
                'barCss'  => 'bg-brand-500',
                'sparkHex'=> '#16a34a',
            ],
            'Gasolio' => [
                'icon'    => '🔵',
                'avgCss'  => 'text-blue-700',
                'bgCss'   => 'bg-blue-50',
                'border'  => 'border-blue-200',
                'barCss'  => 'bg-blue-500',
                'sparkHex'=> '#3b82f6',
            ],
            'GPL' => [
                'icon'    => '🟣',
                'avgCss'  => 'text-purple-700',
                'bgCss'   => 'bg-purple-50',
                'border'  => 'border-purple-200',
                'barCss'  => 'bg-purple-500',
                'sparkHex'=> '#a855f7',
            ],
            'Metano' => [
                'icon'    => '🟠',
                'avgCss'  => 'text-orange-700',
                'bgCss'   => 'bg-orange-50',
                'border'  => 'border-orange-200',
                'barCss'  => 'bg-orange-500',
                'sparkHex'=> '#f97316',
            ],
        ];
        $sparkIdx = 0;
    @endphp

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

        @foreach($fuelMeta as $fuel => $m)
            @php
                $s = $summary[$fuel] ?? null;
                $currentSparkIdx = $sparkIdx++;
            @endphp

            <div class="bg-white rounded-2xl border {{ $m['border'] }} shadow-sm overflow-hidden">

                {{-- HEADER CARD --}}
                <div class="{{ $m['bgCss'] }} border-b {{ $m['border'] }} px-4 pt-4 pb-3">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <span class="text-xl leading-none">{{ $m['icon'] }}</span>
                            <span class="font-bold text-slate-800">{{ $fuel }}</span>
                            @if($s && isset($s['source']) && $s['source'] === 'prices_live')
                                <span class="text-xs bg-amber-100 text-amber-700 px-1.5 py-0.5 rounded-md font-medium">
                                    live
                                </span>
                            @endif
                        </div>

                        {{-- Delta vs ieri --}}
                        @if($s && $s['delta_percent'] !== null)
                            @php
                                $dp   = $s['delta_percent'];
                                $down = $dp <= 0;
                            @endphp
                            <span class="text-xs font-bold px-2 py-0.5 rounded-full
                                         {{ $down ? 'bg-brand-100 text-brand-700' : 'bg-red-100 text-red-600' }}">
                                {{ $dp > 0 ? '▲' : ($dp < 0 ? '▼' : '–') }}
                                {{ abs($dp) > 0.001
                                    ? number_format(abs($dp), 2, ',', '.') . '%'
                                    : 'invariato' }}
                                vs ieri
                            </span>
                        @endif
                    </div>

                    {{-- PREZZO MEDIO --}}
                    @if($s)
                        <div class="flex items-end gap-1">
                            <span class="text-3xl font-black {{ $m['avgCss'] }} tabular-nums leading-none">
                                {{ number_format($s['avg'], 3, ',', '.') }}
                            </span>
                            <span class="text-sm text-slate-400 mb-0.5 leading-none">€/L media</span>
                        </div>
                    @else
                        <div class="text-2xl font-black text-slate-300 mt-1">N/D</div>
                    @endif
                </div>

                @if($s)
                <div class="px-4 py-3 space-y-3">

                    {{-- MIN / MEDIANA / MAX --}}
                    <div class="grid grid-cols-3 gap-1 text-center">
                        <div class="bg-slate-50 rounded-xl py-2">
                            <div class="text-xs text-slate-400 mb-0.5">Min</div>
                            <div class="font-bold text-slate-700 tabular-nums text-sm leading-none">
                                {{ number_format($s['min'], 3, ',', '.') }}
                                <span class="text-xs font-normal text-slate-400">€</span>
                            </div>
                        </div>
                        <div class="bg-slate-50 rounded-xl py-2">
                            <div class="text-xs text-slate-400 mb-0.5">Med</div>
                            <div class="font-bold text-slate-700 tabular-nums text-sm leading-none">
                                {{ number_format($s['med'], 3, ',', '.') }}
                                <span class="text-xs font-normal text-slate-400">€</span>
                            </div>
                        </div>
                        <div class="bg-slate-50 rounded-xl py-2">
                            <div class="text-xs text-slate-400 mb-0.5">Max</div>
                            <div class="font-bold text-slate-700 tabular-nums text-sm leading-none">
                                {{ number_format($s['max'], 3, ',', '.') }}
                                <span class="text-xs font-normal text-slate-400">€</span>
                            </div>
                        </div>
                    </div>

                    {{-- BARRA SPREAD --}}
                    <div>
                        <div class="flex justify-between text-xs text-slate-400 mb-1">
                            <span>Spread min → max</span>
                            <span class="font-semibold text-slate-600 tabular-nums">
                                {{ number_format($s['spread'], 3, ',', '.') }} €
                            </span>
                        </div>
                        <div class="relative h-2 bg-slate-100 rounded-full overflow-hidden">
                            @php
                                $range  = max($s['max'] - $s['min'], 0.001);
                                $avgPct = min(100, max(0, round((($s['avg'] - $s['min']) / $range) * 100)));
                            @endphp
                            {{-- sfondo colorato --}}
                            <div class="absolute inset-0 {{ $m['barCss'] }} opacity-20 rounded-full"></div>
                            {{-- barra fino alla media --}}
                            <div class="absolute inset-y-0 left-0 {{ $m['barCss'] }} opacity-70 rounded-full transition-all"
                                 style="width: {{ $avgPct }}%"></div>
                            {{-- indicatore media --}}
                            <div class="absolute inset-y-0 w-0.5 bg-white shadow"
                                 style="left: {{ $avgPct }}%"></div>
                        </div>
                        <div class="flex justify-between text-xs text-slate-400 mt-0.5 tabular-nums">
                            <span>{{ number_format($s['min'], 3, ',', '.') }}</span>
                            <span class="text-slate-500 font-medium">▲ avg</span>
                            <span>{{ number_format($s['max'], 3, ',', '.') }}</span>
                        </div>
                    </div>

                    {{-- SPARKLINE TREND --}}
                    @if(!empty($s['trend_history']) && count($s['trend_history']) > 2)
                        <div>
                            <div class="text-xs text-slate-400 mb-1.5">Trend {{ $days }}gg</div>
                            <div style="height: 48px; position: relative;">
                                <canvas id="spark-{{ $currentSparkIdx }}"
                                        data-values="{{ json_encode(array_values($s['trend_history'])) }}"
                                        data-color="{{ $m['sparkHex'] }}">
                                </canvas>
                            </div>
                        </div>
                    @else
                        <div class="text-xs text-slate-400 text-center py-2 bg-slate-50 rounded-xl">
                            Storico non disponibile · <a href="#" onclick="return false"
                               class="text-brand-600 font-medium">Esegui stats:compute</a>
                        </div>
                    @endif

                    {{-- FOOTER --}}
                    <div class="flex justify-between text-xs text-slate-400 pt-1 border-t border-slate-50">
                        <span>{{ $s['station_count'] }} impianti</span>
                        <span>
                            @if($s['date'])
                                {{ \Carbon\Carbon::parse($s['date'])->format('d/m/Y') }}
                            @else
                                –
                            @endif
                        </span>
                    </div>
                </div>
                @else
                    <div class="px-4 py-8 text-center text-sm text-slate-400">
                        Nessun dato per {{ $fuel }}
                    </div>
                @endif

            </div>
        @endforeach

    </div>

    {{-- NOTA FONTE DATI --}}
    @if(collect($summary)->contains('source', 'prices_live'))
        <div class="mt-4 bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 text-xs text-amber-700">
            <strong>Nota:</strong> alcune card mostrano dati live (prezzi attuali) perché lo storico non è ancora stato calcolato.
            Per attivare i trend storici, esegui: <code class="font-mono">php artisan stats:compute --days=31</code>
        </div>
    @endif

@endif

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('canvas[data-values]').forEach(function (canvas) {
        var raw    = canvas.dataset.values;
        var color  = canvas.dataset.color || '#16a34a';
        var values;

        try { values = JSON.parse(raw); } catch(e) { return; }
        if (!Array.isArray(values) || values.length < 3) return;

        var vMin = Math.min.apply(null, values);
        var vMax = Math.max.apply(null, values);
        var pad  = (vMax - vMin) * 0.08 || 0.005;

        new Chart(canvas, {
            type: 'line',
            data: {
                labels:   values.map(function(_, i) { return i; }),
                datasets: [{
                    data:            values,
                    borderColor:     color,
                    backgroundColor: color + '22',
                    borderWidth:     2,
                    pointRadius:     0,
                    tension:         0.4,
                    fill:            true,
                }]
            },
            options: {
                responsive:          true,
                maintainAspectRatio: false,
                animation:           false,
                plugins: {
                    legend:  { display: false },
                    tooltip: { enabled: false },
                },
                scales: {
                    x: { display: false },
                    y: { display: false, min: vMin - pad, max: vMax + pad },
                }
            }
        });
    });
});
</script>
@endpush
