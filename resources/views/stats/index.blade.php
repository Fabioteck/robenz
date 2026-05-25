@extends('layouts.app')

@section('title', 'Statistiche Prezzi – ' . $province)

@push('head')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns@3.0.0/dist/chartjs-adapter-date-fns.bundle.min.js"></script>
@endpush

@section('content')

{{-- ── HEADER ────────────────────────────────────────── --}}
<div class="mb-5">
    <h1 class="text-xl font-bold text-slate-800 mb-1">
        📊 Statistiche <span class="text-brand-600">{{ $province }}</span>
    </h1>
    @if($latestDate)
        <p class="text-xs text-slate-400">Dati aggiornati al {{ \Carbon\Carbon::parse($latestDate)->format('d/m/Y') }}</p>
    @endif
</div>

{{-- ── RIEPILOGO CARBURANTI (card 2x2) ──────────────── --}}
@if(!empty($summary))
<div class="grid grid-cols-2 gap-2 mb-5">
    @php
        $fuelMeta = [
            'Benzina' => ['icon' => '🟢', 'color' => 'text-brand-600'],
            'Gasolio' => ['icon' => '🔵', 'color' => 'text-blue-600'],
            'GPL'     => ['icon' => '🟣', 'color' => 'text-purple-600'],
            'Metano'  => ['icon' => '🟠', 'color' => 'text-orange-600'],
        ];
    @endphp

    @foreach($summary as $fuel => $s)
        @php $meta = $fuelMeta[$fuel] ?? ['icon'=>'⚪','color'=>'text-slate-600']; @endphp
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4">
            <div class="flex items-center gap-2 mb-2">
                <span class="text-lg leading-none">{{ $meta['icon'] }}</span>
                <span class="text-sm font-semibold text-slate-700">{{ $fuel }}</span>
            </div>
            <div class="text-2xl font-bold {{ $meta['color'] }} tabular-nums mb-1">
                {{ number_format($s['avg'], 3, ',', '.') }}
                <span class="text-xs font-normal text-slate-400 ml-0.5">€/L avg</span>
            </div>
            <div class="flex justify-between text-xs text-slate-400">
                <span>min <strong class="text-slate-600">{{ number_format($s['min'],3,',','.') }}</strong></span>
                <span>max <strong class="text-slate-600">{{ number_format($s['max'],3,',','.') }}</strong></span>
            </div>
            @if($s['delta_avg'] !== null)
                <div class="mt-1.5 text-xs font-semibold
                            {{ $s['delta_avg'] > 0 ? 'text-red-500' : ($s['delta_avg'] < 0 ? 'text-brand-600' : 'text-slate-400') }}">
                    {{ $s['delta_avg'] > 0 ? '▲' : ($s['delta_avg'] < 0 ? '▼' : '–') }}
                    {{ abs($s['delta_avg']) > 0 ? number_format(abs($s['delta_avg'])*100,1,',','.') . ' c€' : 'invariato' }}
                    vs ieri
                </div>
            @endif
            <div class="mt-1 text-xs text-slate-400">
                {{ $s['station_count'] }} impianti · spread
                <strong class="text-slate-500">{{ number_format($s['spread'],3,',','.') }}</strong> €
            </div>
        </div>
    @endforeach
</div>
@endif

{{-- ── CONTROLLI GRAFICO ─────────────────────────────── --}}
<div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 mb-4">

    <div class="flex items-center justify-between mb-4">
        <h2 class="font-semibold text-slate-700 text-sm">Andamento provinciale</h2>
        {{-- Selezione periodo --}}
        <div class="flex gap-1" id="period-btns">
            @foreach([7 => '7g', 30 => '30g', 90 => '90g'] as $d => $lbl)
                <button onclick="updateStats('{{ $fuelType }}', {{ $d }}, {{ $isSelf ? 'true' : 'false' }})"
                        data-days="{{ $d }}"
                        class="period-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition-colors
                               {{ $days === $d ? 'bg-brand-700 text-white' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}">
                    {{ $lbl }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Selettore carburante (bottoni) --}}
    <div class="flex gap-2 overflow-x-auto scrollbar-hide pb-1 mb-4">
        @foreach(['Benzina'=>'🟢','Gasolio'=>'🔵','GPL'=>'🟣','Metano'=>'🟠'] as $f => $ico)
            <button onclick="updateStats('{{ $f }}', currentDays, currentSelf)"
                    data-fuel="{{ $f }}"
                    class="fuel-btn flex-shrink-0 flex items-center gap-1.5 px-4 py-2 rounded-xl
                           text-sm font-semibold border transition-all duration-150
                           {{ $fuelType === $f
                               ? 'bg-brand-700 text-white border-brand-700'
                               : 'bg-white text-slate-600 border-slate-200 hover:border-brand-300 hover:text-brand-700' }}">
                <span>{{ $ico }}</span>
                <span class="hidden sm:inline">{{ $f }}</span>
            </button>
        @endforeach
        {{-- Toggle self/servito --}}
        <div class="flex ml-auto bg-slate-100 rounded-xl overflow-hidden text-xs flex-shrink-0">
            <button onclick="updateStats(currentFuel, currentDays, true)" id="btn-self"
                    class="px-3 py-2 font-semibold transition-colors
                           {{ $isSelf ? 'bg-brand-700 text-white' : 'text-slate-500' }}">
                Self
            </button>
            <button onclick="updateStats(currentFuel, currentDays, false)" id="btn-served"
                    class="px-3 py-2 font-semibold transition-colors
                           {{ !$isSelf ? 'bg-brand-700 text-white' : 'text-slate-500' }}">
                Servito
            </button>
        </div>
    </div>

    {{-- Grafico banda prezzi (min/avg/max) --}}
    <div style="height:200px;position:relative;">
        <canvas id="stats-chart"></canvas>
        <div id="stats-loading"
             class="absolute inset-0 flex items-center justify-center text-sm text-slate-400">
            Caricamento…
        </div>
    </div>

    {{-- Legenda --}}
    <div class="flex gap-4 mt-3 text-xs text-slate-500">
        <span class="flex items-center gap-1.5">
            <span class="w-3 h-1.5 rounded-full bg-red-300 inline-block"></span> Massimo
        </span>
        <span class="flex items-center gap-1.5">
            <span class="w-3 h-1.5 rounded-full bg-brand-500 inline-block"></span> Media
        </span>
        <span class="flex items-center gap-1.5">
            <span class="w-3 h-1.5 rounded-full bg-blue-300 inline-block"></span> Minimo
        </span>
    </div>
</div>

{{-- ── TOP 10 PIÙ ECONOMICI (media mese) ───────────────── --}}
<h2 class="text-xs font-semibold text-slate-400 uppercase tracking-widest mb-2.5 px-1">
    Top 10 più economici (media {{ $days }}gg · {{ $fuelType }})
</h2>

@if(!empty($topCheapest))
<div class="space-y-1.5 mb-5">
    @foreach($topCheapest as $i => $item)
        @php $s = $item['station']; @endphp
        <a href="{{ route('stations.show', $s) }}"
           class="flex items-center gap-3 bg-white rounded-2xl px-4 py-3 border border-slate-100
                  hover:border-brand-200 hover:shadow-sm transition-all group">
            <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0
                        {{ $i === 0 ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-50 group-hover:text-brand-600' }}">
                {{ $i + 1 }}
            </div>
            <div class="flex-1 min-w-0">
                <div class="text-sm font-semibold text-slate-800 truncate">{{ $s->managerLabel() }}</div>
                <div class="text-xs text-slate-400 truncate">
                    {{ $s->address }}, {{ ucwords(strtolower($s->municipality)) }}
                    · {{ $item['days_count'] }}gg di dati
                </div>
            </div>
            <div class="text-right flex-shrink-0">
                <div class="text-base font-bold tabular-nums {{ $i === 0 ? 'text-brand-600' : 'text-slate-700' }}">
                    {{ number_format($item['avg_price'], 3, ',', '.') }}
                </div>
                <div class="text-xs text-slate-400">€/L avg</div>
            </div>
            <svg class="w-4 h-4 text-slate-300 group-hover:text-brand-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </a>
    @endforeach
</div>
@else
    <div class="bg-white rounded-2xl border border-slate-100 p-8 text-center text-slate-400 text-sm mb-5">
        Nessun dato storico disponibile. Esegui prima il sync e il calcolo statistiche.
        <br><code class="text-xs mt-2 block">php artisan stats:compute --days=30</code>
    </div>
@endif

@endsection

@push('scripts')
<script>
let currentFuel = '{{ $fuelType }}';
let currentDays = {{ $days }};
let currentSelf = {{ $isSelf ? 'true' : 'false' }};
let statsChart  = null;

// Carica dati dal server e ridisegna grafico
function updateStats(fuel, days, isSelf) {
    currentFuel = fuel;
    currentDays = days;
    currentSelf = isSelf;

    // UI: bottoni attivi
    document.querySelectorAll('.fuel-btn').forEach(b => {
        const on = b.dataset.fuel === fuel;
        b.className = b.className
            .replace(/bg-brand-700 text-white border-brand-700|bg-white text-slate-600 border-slate-200/g,'').trim();
        b.className += on
            ? ' bg-brand-700 text-white border-brand-700'
            : ' bg-white text-slate-600 border-slate-200';
    });
    document.querySelectorAll('.period-btn').forEach(b => {
        const on = parseInt(b.dataset.days) === days;
        b.className = b.className
            .replace(/bg-brand-700 text-white|bg-slate-100 text-slate-500/g,'').trim();
        b.className += on ? ' bg-brand-700 text-white' : ' bg-slate-100 text-slate-500';
    });
    ['btn-self','btn-served'].forEach(id => {
        const el  = document.getElementById(id);
        const isS = id === 'btn-self';
        el.className = el.className
            .replace(/bg-brand-700 text-white|text-slate-500/g,'').trim();
        el.className += isSelf === isS ? ' bg-brand-700 text-white' : ' text-slate-500';
    });

    const loading = document.getElementById('stats-loading');
    loading.textContent   = 'Caricamento…';
    loading.style.display = 'flex';

    fetch(`/api/stats/series?province={{ $province }}&fuel=${encodeURIComponent(fuel)}&mode=${isSelf?'self':'served'}&days=${days}`)
        .then(r => r.json())
        .then(data => {
            loading.style.display = 'none';
            drawChart(data);
        })
        .catch(() => {
            loading.textContent   = 'Errore nel caricamento.';
            loading.style.display = 'flex';
        });
}

function drawChart(data) {
    const canvas = document.getElementById('stats-chart');

    if (statsChart) { statsChart.destroy(); statsChart = null; }

    if (!data || data.length === 0) {
        document.getElementById('stats-loading').textContent   = 'Nessun dato per questo periodo.';
        document.getElementById('stats-loading').style.display = 'flex';
        return;
    }

    const labels = data.map(d => d.date);
    const avg    = data.map(d => d.avg);
    const min    = data.map(d => d.min);
    const max    = data.map(d => d.max);

    statsChart = new Chart(canvas, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: 'Massimo',
                    data:  max,
                    borderColor: '#fca5a5',
                    backgroundColor: '#fca5a510',
                    borderWidth: 1.5,
                    pointRadius: 0,
                    tension: 0.3,
                    fill: false,
                },
                {
                    label: 'Media',
                    data:  avg,
                    borderColor: '#16a34a',
                    backgroundColor: '#16a34a20',
                    borderWidth: 2.5,
                    pointRadius: 2,
                    pointHoverRadius: 5,
                    tension: 0.3,
                    fill: { target: '+1', above: '#16a34a08' },
                },
                {
                    label: 'Minimo',
                    data:  min,
                    borderColor: '#93c5fd',
                    backgroundColor: '#93c5fd08',
                    borderWidth: 1.5,
                    pointRadius: 0,
                    tension: 0.3,
                    fill: false,
                },
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: ctx => `${ctx.dataset.label}: € ${ctx.parsed.y.toFixed(3).replace('.', ',')}`,
                    }
                }
            },
            scales: {
                x: {
                    type: 'time',
                    time: { unit: 'day', displayFormats: { day: 'dd/MM' } },
                    grid: { display: false },
                    ticks: { font: { size: 10 }, maxTicksLimit: 10, color: '#94a3b8' },
                },
                y: {
                    ticks: {
                        font: { size: 10 }, color: '#94a3b8',
                        callback: v => '€' + v.toFixed(3).replace('.', ','),
                    },
                    grid: { color: '#f1f5f9' },
                }
            }
        }
    });
}

// Init al caricamento
document.addEventListener('DOMContentLoaded', function() {
    @if(!empty($timeSeries))
        drawChart({{ json_encode($timeSeries) }});
    @else
        document.getElementById('stats-loading').textContent = 'Nessun dato. Esegui: php artisan stats:compute --days=30';
    @endif
});
</script>
@endpush
