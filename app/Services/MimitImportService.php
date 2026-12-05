<?php

namespace App\Services;

use App\Models\Price;
use App\Models\Station;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MimitImportService
{
    const URL_ANAGRAFICA = 'https://www.mimit.gov.it/images/exportCSV/anagrafica_impianti_attivi.csv';
    const URL_PREZZI     = 'https://www.mimit.gov.it/images/exportCSV/prezzo_alle_8.csv';
    const TARGET_PROVINCES = ['RO', 'VE', 'PD', 'VR', 'VI', 'TV', 'BL'];

    private int $stationsImported = 0;
    private int $pricesImported   = 0;

    public function run(array $provinces = ['RO']): array
    {
        Log::info('[MimitImport] Avvio sync', ['province' => $provinces]);

        $anagrafica = $this->downloadCsv(self::URL_ANAGRAFICA, 'anagrafica.csv');
        $prezzi     = $this->downloadCsv(self::URL_PREZZI, 'prezzi.csv');

        $stationIds = $this->importStations($anagrafica, $provinces);
        $this->importPrices($prezzi, $stationIds);

        // Rimuove prezzi vecchi/orfani delle province appena sincronizzate
        $this->pruneStalePrices(array_values($stationIds));

        // Salva il timestamp reale dell'ultimo aggiornamento
        Cache::forever('mimit_last_sync_at', now()->setTimezone('Europe/Rome')->format('d/m/Y H:i'));

        Log::info('[MimitImport] Completato', [
            'stazioni' => $this->stationsImported,
            'prezzi'   => $this->pricesImported,
        ]);

        return [
            'stations' => $this->stationsImported,
            'prices'   => $this->pricesImported,
        ];
    }

    private function downloadCsv(string $url, string $localName): string
    {
        $response = Http::timeout(60)->get($url);

        if (!$response->successful()) {
            throw new \RuntimeException("Download fallito: {$url} → HTTP {$response->status()}");
        }

        $path = storage_path("app/mimit/{$localName}");
        @mkdir(dirname($path), 0755, true);
        file_put_contents($path, $response->body());

        return $path;
    }

    private function importStations(string $filePath, array $provinces): array
    {
        $handle = fopen($filePath, 'r');
        fgetcsv($handle, 0, '|'); // riga estrazione
        fgetcsv($handle, 0, '|'); // header colonne

        $stationIds = [];

        DB::transaction(function () use ($handle, $provinces, &$stationIds) {
            while (($row = fgetcsv($handle, 0, '|')) !== false) {
                if (count($row) < 10) continue;

                [$mimitId, $manager, $flag, $type, $name, $address, $municipality, $province, $lat, $lng] = $row;

                $province = strtoupper(trim($province));
                if (!in_array($province, $provinces)) continue;

                $cleanName    = trim($name);
                $cleanFlag    = trim($flag);
                $cleanManager = trim($manager);
                $cleanMun     = ucwords(strtolower(trim($municipality)));

                // Fallback se Nome Impianto è vuoto nel CSV MIMIT
                $displayName = $cleanName
                    ?: ($cleanFlag && strtolower($cleanFlag) !== 'pompe bianche' ? "{$cleanFlag} - {$cleanMun}" : ($cleanManager ?: null));

                $station = Station::updateOrCreate(
                    ['mimit_id' => (int) $mimitId],
                    [
                        'manager'      => $cleanManager,
                        'flag'         => $cleanFlag ?: null,
                        'type'         => trim($type),
                        'name'         => $displayName,
                        'address'      => trim($address),
                        'municipality' => strtoupper(trim($municipality)),
                        'province'     => $province,
                        'lat'          => $lat ? (float) str_replace(',', '.', $lat) : null,
                        'lng'          => $lng ? (float) str_replace(',', '.', $lng) : null,
                    ]
                );

                $stationIds[$mimitId] = $station->id;
                $this->stationsImported++;
            }
        });

        fclose($handle);

        return $stationIds;
    }

    private function importPrices(string $filePath, array $stationIds): void
    {
        $handle = fopen($filePath, 'r');
        fgetcsv($handle, 0, '|'); // riga estrazione
        fgetcsv($handle, 0, '|'); // header colonne

        $today  = now()->toDateString();
        $buffer = [];

        while (($row = fgetcsv($handle, 0, '|')) !== false) {
            if (count($row) < 5) continue;

            [$mimitId, $fuelType, $price, $isSelf, $dtComu] = $row;

            if (!isset($stationIds[$mimitId])) continue;

            $numericPrice = (float) str_replace(',', '.', $price);
            if ($numericPrice <= 0.5 || $numericPrice >= 5.0) continue; // scarta prezzi anomali/errati

            $stationId  = $stationIds[$mimitId];
            $fuelType   = $this->normalizeFuelType(trim($fuelType));
            $reportedAt = $this->parseDate($dtComu);

            $buffer[] = [
                'station_id'     => $stationId,
                'fuel_type'      => $fuelType,
                'price'          => $numericPrice,
                'is_self'        => (int) $isSelf === 1,
                'reported_at'    => $reportedAt,
                'reference_date' => $today,
                'created_at'     => now(),
                'updated_at'     => now(),
            ];

            if (count($buffer) >= 500) {
                $this->upsertPrices($buffer);
                $buffer = [];
            }
        }

        if (!empty($buffer)) {
            $this->upsertPrices($buffer);
        }

        fclose($handle);
    }

    private function upsertPrices(array $rows): void
    {
        Price::upsert(
            $rows,
            ['station_id', 'fuel_type', 'is_self'],
            ['price', 'reported_at', 'reference_date', 'updated_at']
        );
        $this->pricesImported += count($rows);
    }

    private function pruneStalePrices(array $dbStationIds): void
    {
        if (empty($dbStationIds)) return;

        // Elimina prezzi non aggiornati nell'import odierno o più vecchi di 7 giorni
        foreach (array_chunk($dbStationIds, 500) as $chunk) {
            Price::whereIn('station_id', $chunk)
                ->where(function ($q) {
                    $q->where('reference_date', '<', now()->toDateString())
                      ->orWhere('reported_at', '<', now()->subDays(7));
                })
                ->delete();
        }
    }

    private function normalizeFuelType(string $raw): string
    {
        $raw = strtolower(trim($raw));

        return match (true) {
            str_contains($raw, 'benzina') => 'Benzina',
            str_contains($raw, 'gasolio') => 'Gasolio',
            str_contains($raw, 'gpl')     => 'GPL',
            str_contains($raw, 'metano')  => 'Metano',
            str_contains($raw, 'gnl')     => 'GNL',
            default                       => ucfirst($raw),
        };
    }

    private function parseDate(string $raw): string
    {
        try {
            return \Carbon\Carbon::createFromFormat('d/m/Y H:i:s', trim($raw))->toDateTimeString();
        } catch (\Exception) {
            return now()->toDateTimeString();
        }
    }
}
