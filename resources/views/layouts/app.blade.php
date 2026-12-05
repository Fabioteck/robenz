<!DOCTYPE html>
<html lang="it" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name="theme-color" content="#15803d">
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="RoBenz">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>@yield('title', 'RoBenz') – Prezzi carburanti Veneto</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        .rb-desktop-nav { display: flex; align-items: center; gap: 0.5rem; }
        .rb-mobile-btn  { display: none; background: transparent; border: 0; color: #fff; cursor: pointer; padding: 6px; border-radius: 8px; }
        .rb-mobile-btn:hover { background: rgba(255,255,255,0.15); }
        .rb-mobile-menu { display: none; background: #166534; border-top: 1px solid rgba(255,255,255,0.15); }
        .rb-mobile-menu.open { display: block; }
        .rb-nav-pill {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 14px; border-radius: 9999px; font-size: 13px; font-weight: 600;
            color: #ffffff; background: rgba(255,255,255,0.16); border: 1px solid rgba(255,255,255,0.28);
            text-decoration: none; transition: all 0.15s ease;
        }
        .rb-nav-pill:hover, .rb-nav-pill.active {
            background: #ffffff; color: #15803d; border-color: #ffffff;
        }
        .rb-prov-select {
            appearance: none; -webkit-appearance: none;
            background: rgba(255,255,255,0.18); color: #ffffff;
            border: 1px solid rgba(255,255,255,0.32); border-radius: 9999px;
            padding: 5px 28px 5px 12px; font-size: 13px; font-weight: 600;
            cursor: pointer; outline: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://w3.org' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right 10px center;
        }
        .rb-prov-select option { background: #15803d; color: #ffffff; }
        @media (max-width: 640px) {
            .rb-desktop-nav { display: none !important; }
            .rb-mobile-btn  { display: inline-flex !important; align-items: center; justify-content: center; }
        }
    </style>

    @stack('head')
</head>
<body class="min-h-full bg-slate-50 text-slate-800 antialiased flex flex-col">

@php
    $activeProv = strtoupper(request('province', session('province', 'RO')));
    $lastSyncRaw = \App\Models\Price::max('updated_at');
    $lastSyncLabel = $lastSyncRaw ? \Carbon\Carbon::parse($lastSyncRaw)->setTimezone('Europe/Rome')->format('d/m H:i') : null;
    $lastSyncRaw = \App\Models\Price::max('updated_at');
    $lastSyncLabel = $lastSyncRaw ? \Carbon\Carbon::parse($lastSyncRaw)->setTimezone('Europe/Rome')->format('d/m H:i') : null;
    $venetoProvs = [
        'RO' => 'Rovigo (RO)',
        'PD' => 'Padova (PD)',
        'VE' => 'Venezia (VE)',
        'VR' => 'Verona (VR)',
        'VI' => 'Vicenza (VI)',
        'TV' => 'Treviso (TV)',
        'BL' => 'Belluno (BL)',
    ];
@endphp

<header class="sticky top-0 z-50 bg-green-700 text-white shadow-md">
    <div class="max-w-2xl mx-auto px-4 py-3 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
            <a href="{{ route('stations.index') }}" class="flex items-center gap-2 font-bold text-lg tracking-tight text-white no-underline">
                <span>⛽ Ro<span class="text-green-300">Benz</span></span>
            </a>
            @if($lastSyncLabel)
                <span title="Ultimo aggiornamento dati MIMIT" style="font-size:11px;font-weight:600;background:rgba(255,255,255,0.14);color:#dcfce7;padding:2px 8px;border-radius:9999px;border:1px solid rgba(255,255,255,0.2);">
                    🔄 {{ $lastSyncLabel }}
                </span>
            @endif
        </div>

        <!-- Desktop: Selettore Provincia + Mappa a destra -->
        <nav class="rb-desktop-nav">
            <select aria-label="Seleziona provincia" onchange="rbChangeProvince(this.value)" class="rb-prov-select">
                @foreach($venetoProvs as $code => $label)
                    <option value="{{ $code }}" {{ $activeProv === $code ? 'selected' : '' }}>📍 {{ $label }}</option>
                @endforeach
            </select>

            <a href="{{ url('/mappa') }}" class="rb-nav-pill {{ request()->is('mappa*') ? 'active' : '' }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"></polygon>
                    <line x1="8" y1="2" x2="8" y2="18"></line>
                    <line x1="16" y1="6" x2="16" y2="22"></line>
                </svg>
                <span>Mappa</span>
            </a>
        </nav>

        <!-- Mobile: Hamburger a destra -->
        <button id="rb-hamburger-btn" type="button" aria-label="Apri menu" aria-expanded="false" class="rb-mobile-btn">
            <svg id="rb-icon-bars" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
            <svg id="rb-icon-close" style="display:none;" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>
    </div>

    <!-- Menu Tendina Mobile: Provincia + Home, Mappa, Statistiche -->
    <div id="rb-mobile-dropdown" class="rb-mobile-menu">
        <div class="max-w-2xl mx-auto px-4 py-3 flex flex-col gap-2">
            <div style="padding: 4px 4px 8px 4px; border-bottom: 1px solid rgba(255,255,255,0.15);">
                <label style="display:block; font-size:11px; text-transform:uppercase; letter-spacing:0.05em; color:#bbf7d0; margin-bottom:6px; font-weight:700;">Provincia Veneto</label>
                <select aria-label="Seleziona provincia mobile" onchange="rbChangeProvince(this.value)" class="rb-prov-select" style="width:100%; padding:8px 32px 8px 14px; font-size:14px;">
                    @foreach($venetoProvs as $code => $label)
                        <option value="{{ $code }}" {{ $activeProv === $code ? 'selected' : '' }}>📍 {{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <a href="{{ route('stations.index') }}"
               style="display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;color:#fff;font-weight:600;font-size:15px;text-decoration:none;background:{{ request()->routeIs('stations.*') ? 'rgba(255,255,255,0.18)' : 'transparent' }};">
                <span>🏠</span> <span>Home</span>
            </a>
            <a href="{{ url('/mappa') }}"
               style="display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;color:#fff;font-weight:600;font-size:15px;text-decoration:none;background:{{ request()->is('mappa*') ? 'rgba(255,255,255,0.18)' : 'transparent' }};">
                <span>🗺️</span> <span>Mappa</span>
            </a>
            <a href="{{ url('/statistiche') }}"
               style="display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;color:#fff;font-weight:600;font-size:15px;text-decoration:none;background:{{ request()->is('statistiche*') ? 'rgba(255,255,255,0.18)' : 'transparent' }};">
                <span>📊</span> <span>Statistiche</span>
            </a>
        </div>
    </div>
</header>

<main class="flex-1 max-w-2xl w-full mx-auto px-4 py-5 pb-16">
    @yield('content')
</main>

<footer class="border-t border-slate-200 bg-white mt-auto">
    <div class="max-w-2xl mx-auto px-4 py-5 text-center text-xs text-slate-500 space-y-2">
        <p>
            Dati aggiornati quotidianamente ·
            Fonte: <a href="https://mimit.gov.it" target="_blank" rel="noopener"
                      class="text-green-700 font-medium hover:underline">MIMIT Open Data</a>
            · Licenza IODL 2.0
        </p>
        <p>
            Progetto indipendente e libero ·
            <a href="https://github.com" target="_blank" rel="noopener"
               class="text-green-700 font-medium hover:underline">GitHub</a>
            · Sviluppato da
            <a href="https://fabioteck.it" target="_blank" rel="noopener"
               class="text-green-700 font-medium hover:underline">Fabio Frigeri</a>
        </p>
    </div>
</footer>

<script>
    function rbChangeProvince(prov) {
        var url = new URL(window.location.href);
        url.searchParams.set('province', prov);
        url.searchParams.delete('municipality');
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }

    (function () {
        var btn = document.getElementById("rb-hamburger-btn");
        var menu = document.getElementById("rb-mobile-dropdown");
        var bars = document.getElementById("rb-icon-bars");
        var close = document.getElementById("rb-icon-close");
        if (btn && menu) {
            btn.addEventListener("click", function (e) {
                e.preventDefault();
                var isOpen = menu.classList.toggle("open");
                bars.style.display = isOpen ? "none" : "block";
                close.style.display = isOpen ? "block" : "none";
                btn.setAttribute("aria-expanded", isOpen ? "true" : "false");
            });
        }
    })();
</script>

@stack('scripts')
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        });
    }
</script>
</body>
</html>
