<!DOCTYPE html>
<html lang="it" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#15803d">
    <title>@yield('title', 'RoBenz') – Prezzi carburanti Rovigo</title>

    {{-- CSS compilato da Tailwind CLI – nessun CDN --}}
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">

    @stack('head')
</head>
<body class="min-h-full bg-slate-50 text-slate-800 antialiased flex flex-col">

{{-- ── HEADER ──────────────────────────────────────────── --}}
<header class="sticky top-0 z-50 bg-brand-800 text-white shadow-lg">
    <div class="max-w-2xl mx-auto px-4 py-3 flex items-center justify-between">
        <a href="{{ route('stations.index') }}"
           class="flex items-center gap-2 font-bold text-lg tracking-tight hover:opacity-90 transition-opacity">
            <span class="text-2xl leading-none">⛽</span>
            <span>Ro<span class="text-brand-300">Benz</span></span>
        </a>
        <nav class="flex items-center gap-1">
            <a href="{{ route('stations.index') }}"
               class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors
                      {{ request()->routeIs('stations.*') ? 'bg-brand-700 text-white nav-active' : 'text-brand-100 hover:bg-brand-700' }}">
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
                      class="text-brand-600 font-medium hover:text-brand-700 hover:underline">MIMIT Open Data</a>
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
