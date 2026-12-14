<?php

namespace App\Console\Commands;

use App\Models\SparepartWarehouse;
use App\Services\SparepartSpreadsheetImportService;
use Database\Seeders\SparepartWarehouseSeeder;
use Illuminate\Console\Command;

class ImportSparepartSpreadsheetCommand extends Command
{
    protected $signature = 'sparepart:import-sheet {directory : Path direktori berisi file CSV hasil ekspor 11 tab Google Sheet Gudang Sparepart}';

    protected $description = 'Mengimpor secara idempoten data 11 tab Google Sheet Copy of Gudang SPAREPART 123 ke database Unit Pergudangan Sparepart.';

    public function handle(SparepartSpreadsheetImportService $service): int
    {
        $directory = (string) $this->argument('directory');
        if (! is_dir($directory)) {
            $this->error("Direktori tidak ditemukan: {$directory}");

            return self::FAILURE;
        }

        if (SparepartWarehouse::query()->count() === 0) {
            $this->info('Menjalankan SparepartWarehouseSeeder untuk 6 kode SLoc (3B01–3C02)...');
            $this->call(SparepartWarehouseSeeder::class);
        }

        $this->info("Memulai impor data Gudang Sparepart dari: {$directory}");
        $startedAt = microtime(true);

        $summary = $service->importDirectory($directory);
        $elapsed = round(microtime(true) - $startedAt, 2);

        $rows = [];
        foreach ($summary as $key => $count) {
            $rows[] = [$key, number_format($count)];
        }

        $this->table(['Entitas / Tab', 'Baris Diproses'], $rows);
        $this->info("Impor selesai dalam {$elapsed} detik.");

        return self::SUCCESS;
    }
}
