# ⛽ RoBenz – Monitoraggio Prezzi Carburanti Veneto

**RoBenz** è una Web Application indipendente e open source sviluppata in **Laravel**, **PHP 8.4** e **Tailwind CSS v4**, progettata per confrontare in tempo reale i prezzi dei carburanti praticati dai distributori di **tutte le 7 province del Veneto** (*Rovigo, Padova, Venezia, Verona, Vicenza, Treviso, Belluno*).

I dati vengono scaricati e aggiornati automaticamente due volte al giorno dagli **Open Data ufficiali del MIMIT** (Ministero delle Imprese e del Made in Italy).

---

## 🚀 Funzionalità Principali

- **Copertura Regionale Veneto (7 Province):** Selettore rapido nell'header (desktop e mobile) per passare istantaneamente tra **Rovigo (RO)**, **Padova (PD)**, **Venezia (VE)**, **Verona (VR)**, **Vicenza (VI)**, **Treviso (TV)** e **Belluno (BL)** con persistenza in sessione.
- **Lista Distributori & Filtri Rapidi:**
  - Apertura predefinita su **📍 Tutti i comuni** della provincia selezionata, con filtro opzionale per singolo comune.
  - Selezione immediata per tipologia di carburante (**Benzina, Gasolio, GPL, Metano**) e modalità di erogazione (**Self / Servito**).
  - Ordinamento automatico dal prezzo più basso al più alto con badge **`🏆 Più economico`** sul primo distributore.
- **Mappa Interattiva Generale (`/mappa`):**
  - Visualizzazione geolocalizzata tramite **Leaflet.js + OpenStreetMap** con centratura automatica sulla provincia scelta.
  - Marker colorati dinamicamente in base alla fascia di prezzo (*Verde = economico, Ambra = medio, Rosso = caro*) e popup con dettaglio prezzo e link diretto alla scheda impianto.
- **Scheda Dettaglio Distributore (`/distributore/{id}`):**
  - Listino completo per tutti i carburanti e modalità erogate dall'impianto, mappa in close-up e link diretto per la navigazione su **Google Maps**.
- **Dashboard Statistiche & Trend (`/statistiche`):**
  - Analisi aggregata provinciale con prezzi **Minimo, Medio, Mediano e Massimo**, spread min-max, numero impianti monitorati e serie storiche sugli ultimi 30 giorni.
- **Semaforo di Freschezza Dati:**
  - Indicatore visivo a 3 stati (*Verde < 24h, Giallo 24–48h, Rosso > 48h*) basato sulla data di comunicazione al MIMIT.
- **Interfaccia Mobile-First:**
  - Header responsive con menu **Hamburger** su smartphone e navigazione rapida tra *Home*, *Mappa* e *Statistiche*.

---

## 🛠️ Stack Tecnico & Architettura

| Componente | Tecnologia |
| :--- | :--- |
| **Backend** | PHP 8.4, Laravel Framework |
| **Frontend** | Blade Templates, Tailwind CSS v4 (Vite), Vanilla JS |
| **Mappe & Grafici** | Leaflet.js 1.9.4 (OpenStreetMap), Chart.js 4.4 |
| **Database** | SQLite (con tabelle `stations`, `prices`, `price_history`, `daily_stats`) |
| **Caching** | Laravel File/DB Cache (15–30 min su query UI, GeoJSON e statistiche) |
| **Fonte Dati** | MIMIT Open Data CSV (`anagrafica_impianti_attivi.csv` & `prezzo_alle_8.csv`) |
| **Web Server** | Apache2 su Ubuntu Server + SSL Let's Encrypt (Certbot) |

---

## ⚙️ Comandi Artisan & Automazione

### Sincronizzazione Manuale Dati MIMIT
```bash
# Sincronizza tutte le 7 province del Veneto
php artisan fuel:sync --province=RO,VE,PD,VR,VI,TV,BL --force

# Calcola gli aggregati statistici giornalieri
php artisan stats:compute --province=RO,VE,PD,VR,VI,TV,BL --days=31
```

### Scheduler Automatico (`routes/console.php` + `crontab`)
Nel `crontab` di sistema è configurato lo scheduler di Laravel:
```cron
* * * * * cd /var/www/html/robenz && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```
Lo scheduler esegue automaticamente:
- **08:30 & 13:30 UTC**: `fuel:sync` su tutte le province del Veneto
- **08:35 & 13:35 UTC**: `stats:compute` per aggiornare medie e serie storiche

---

## 📦 Setup Locale / Deploy

```bash
# 1. Clona il repository e installa le dipendenze
git clone https://github.com
cd robenz
composer install
npm install && npm run build

# 2. Configura ambiente e database SQLite
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate

# 3. Popola i dati iniziali e le statistiche
php artisan fuel:sync --province=RO,VE,PD,VR,VI,TV,BL --force
php artisan stats:compute --province=RO,VE,PD,VR,VI,TV,BL --days=31
```

---

## 📄 Licenza & Crediti

- **Dati Carburanti:** [Osservaprezzi Carburanti – MIMIT](https://mimit.gov.it) rilasciati sotto licenza **IODL 2.0** (*Italian Open Data License*).
- **Sviluppo:** Progetto indipendente realizzato da [Fabio Frigeri](https://fabioteck.it).
