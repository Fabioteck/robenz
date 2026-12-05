{{-- Componente: price-chart --}}
@props(['station', 'days' => 30])

<div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
    <div class="flex items-center justify-between mb-4">
        <h3 class="font-semibold text-slate-700 text-sm">Andamento prezzi · Self</h3>
        <div class="flex gap-1">
            @foreach([7 => '7g', 30 => '30g', 90 => '90g'] as $d => $label)
                <button onclick="loadChart({{ $station->id }}, {{ $d }})"
                        data-days="{{ $d }}"
                        class="px-2.5 py-1 rounded-lg text-xs font-semibold transition-colors
                               chart-period-btn-{{ $station->id }}
                               {{ $days === $d
                                   ? 'bg-brand-700 text-white'
                                   : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    <div style="height:170px;position:relative;">
        <canvas id="chart-{{ $station->id }}"></canvas>
        <div id="chart-loading-{{ $station->id }}"
             class="absolute inset-0 flex items-center justify-center text-sm text-slate-400">
            Caricamento…
        </div>
    </div>

    <div class="flex gap-4 mt-3 text-xs text-slate-500">
        <span class="flex items-center gap-1.5">
            <span class="w-3 h-1.5 rounded-full bg-brand-500 inline-block"></span> Benzina
        </span>
        <span class="flex items-center gap-1.5">
            <span class="w-3 h-1.5 rounded-full bg-blue-500 inline-block"></span> Gasolio
        </span>
    </div>
</div>

@once
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns@3.0.0/dist/chartjs-adapter-date-fns.bundle.min.js"></script>
<script>
window._charts = window._charts || {};

function loadChart(stationId, days) {
    const canvas  = document.getElementById('chart-' + stationId);
    const loading = document.getElementById('chart-loading-' + stationId);
    const btns    = document.querySelectorAll('.chart-period-btn-' + stationId);

    btns.forEach(b => {
        const on = parseInt(b.dataset.days) === days;
        b.className = b.className
            .replace(/bg-brand-700 text-white|bg-slate-100 text-slate-500/g, '').trim();
        b.className += on ? ' bg-brand-700 text-white' : ' bg-slate-100 text-slate-500';
    });

    loading.style.display = 'flex';
    loading.textContent   = 'Caricamento…';

    if (window._charts[stationId]) {
        window._charts[stationId].destroy();
        delete window._charts[stationId];
    }

    fetch(`/api/chart/station/${stationId}?days=${days}`)
        .then(r => r.json())
        .then(datasets => {
            loading.style.display = 'none';

            if (!datasets || datasets.length === 0) {
                loading.textContent   = 'Nessun dato storico disponibile.';
                loading.style.display = 'flex';
                return;
            }

            // Palette verde per Benzina, blu per Gasolio
            const colors = { 'Benzina': '#16a34a', 'Gasolio': '#3b82f6', 'GPL': '#a855f7', 'Metano': '#f97316' };

            window._charts[stationId] = new Chart(canvas, {
                type: 'line',
                data: {
                    datasets: datasets.map(ds => ({
                        label:           ds.label,
                        data:            ds.data,
                        borderColor:     colors[ds.label] || '#94a3b8',
                        backgroundColor: (colors[ds.label] || '#94a3b8') + '15',
                        borderWidth:     2,
                        pointRadius:     2,
                        pointHoverRadius: 5,
                        tension:         0.35,
                        fill:            true,
                    }))
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: ctx => `${ctx.dataset.label}: € ${ctx.parsed.y.toFixed(3).replace('.', ',')}`
                            }
                        }
                    },
                    scales: {
                        x: {
                            type: 'time',
                            time: { unit: 'day', displayFormats: { day: 'dd/MM' } },
                            grid: { display: false },
                            ticks: { font: { size: 10 }, maxTicksLimit: 8, color: '#94a3b8' },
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
        })
        .catch(() => {
            loading.textContent   = 'Errore nel caricamento.';
            loading.style.display = 'flex';
        });
}
</script>
@endonce

<script>
document.addEventListener('DOMContentLoaded', function () {
    loadChart({{ $station->id }}, {{ $days }});
});
</script>
