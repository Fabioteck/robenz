<!DOCTYPE html>
<html lang="it" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#15803d">
    <title>@yield('title', 'RoBenz') – Prezzi carburanti Rovigo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50:  '#f0fdf4',
                            100: '#dcfce7',
                            200: '#bbf7d0',
                            300: '#86efac',
                            400: '#4ade80',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                            800: '#166534',
                            900: '#14532d',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        @keyframes fadeUp {
            from { opacity:0; transform:translateY(6px); }
            to   { opacity:1; transform:translateY(0); }
        }
        .fade-up { animation: fadeUp .2s ease both; }
        .fade-up:nth-child(1){animation-delay:.02s}.fade-up:nth-child(2){animation-delay:.04s}
        .fade-up:nth-child(3){animation-delay:.06s}.fade-up:nth-child(4){animation-delay:.08s}
        .fade-up:nth-child(5){animation-delay:.10s}.fade-up:nth-child(n+6){animation-delay:.12s}
        .scrollbar-hide::-webkit-scrollbar{display:none}
        .scrollbar-hide{-ms-overflow-style:none;scrollbar-width:none}
        /* Active nav underline */
        .nav-active { position:relative; }
        .nav-active::after {
            content:''; position:absolute; bottom:-2px; left:0; right:0;
            height:2px; background:#86efac; border-radius:1px;
        }
    </style>
    @stack('head')
</head>
<body class="min-h-full bg-slate-50 text-slate-800 antialiased flex flex-col">

{{-- ── HEADER ─────────────────────────────────────────── --}}
<header class="sticky top-0 z-50 bg-brand-800 text-white shadow-lg">
    <div class="max-w-2xl mx-auto px-4 py-3 flex items-center justify-between">

        {{-- Logo --}}
        <a href="{{ route('stations.index') }}"
           class="flex items-center gap-2 font-bold text-lg tracking-tight hover:opacity-90 transition-opacity">
            <span class="text-2xl leading-none">⛽</span>
            <span>Ro<span class="text-brand-300">Benz</span></span>
        </a>

        {{-- Nav --}}
        <nav class="flex items-center gap-1">
            <a href="{{ route('stations.index') }}"
               class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors
                      {{ request()->routeIs('stations.index') ? 'bg-brand-700 text-white nav-active' : 'text-brand-100 hover:bg-brand-700' }}">
                ☰ Lista
            </a>
            <a href="{{ route('map.index') }}"
               class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors
                      {{ request()->routeIs('map.*') ? 'bg-brand-700 text-white nav-active' : 'text-brand-100 hover:bg-brand-700' }}">
                🗺 Mappa
            </a>
            <a href="{{ route('stats.index') }}"
               class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors
                      {{ request()->routeIs('stats.*') ? 'bg-brand-700 text-white nav-active' : 'text-brand-100 hover:bg-brand-700' }}">
                📊 Statistiche
            </a>
        </nav>
    </div>
</header>

{{-- ── CONTENUTO ───────────────────────────────────────── --}}
<main class="flex-1 max-w-2xl w-full mx-auto px-4 py-5 pb-16">
    @yield('content')
</main>

{{-- ── FOOTER ──────────────────────────────────────────── --}}
<footer class="border-t border-slate-200 bg-white mt-auto">
    <div class="max-w-2xl mx-auto px-4 py-5 text-center text-xs text-slate-500 space-y-2">
        <p>
            Dati aggiornati quotidianamente ·
            Fonte: <a href="https://www.mimit.gov.it" target="_blank"
                      class="text-brand-600 font-medium hover:text-brand-700 hover:underline">
                MIMIT Open Data
            </a>
            · Licenza IODL 2.0
        </p>
        <p>
            Progetto indipendente e libero ·
            <a href="https://github.com/fabioteck/robenz" target="_blank"
               class="text-brand-600 font-medium hover:text-brand-700 hover:underline">GitHub</a>
            · Sviluppato da
            <a href="https://www.fabioteck.it" target="_blank"
               class="text-brand-600 font-medium hover:text-brand-700 hover:underline">Fabio Frigeri</a>
        </p>
    </div>
</footer>

@stack('scripts')
</body>
</html>
