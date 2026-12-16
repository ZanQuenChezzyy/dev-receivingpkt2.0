<?php

namespace App\Console\Commands;

use App\Models\SparepartWarehouse;
use App\Services\SparepartR15ImportService;
use Database\Seeders\SparepartWarehouseSeeder;
use Illuminate\Console\Command;

class ImportSparepartR15Command extends Command
{
    protected $signature = 'sparepart:import-r15
        {file : Path file Excel (.xlsx) atau CSV laporan SAP R15}
        {--reset : Hapus seluruh data Pergudangan Sparepart (stok & transaksi sparepart, BUKAN data Receiving) sebelum impor}';

    protected $description = 'Mengimpor data stok SAP R15 ke Unit Pergudangan Sparepart (6 SLoc: 3B01, 3B02, 3C01, 3H01, 3B04, 3C02).';

    public function handle(SparepartR15ImportService $service): int
    {
        $file = (string) $this->argument('file');
        if (! is_file($file)) {
            $this->error("File tidak ditemukan: {$file}");

            return self::FAILURE;
        }

        if (SparepartWarehouse::query()->count() === 0) {
            $this->info('Menjalankan SparepartWarehouseSeeder untuk 6 kode SLoc (3B01–3C02)...');
            $this->call(SparepartWarehouseSeeder::class);
        }

        $reset = (bool) $this->option('reset');
        if ($reset) {
            $this->warn('Opsi --reset aktif: menghapus seluruh data Pergudangan Sparepart sebelum impor (data Receiving tidak disentuh).');
        }

        $this->info("Memulai impor R15 dari: {$file}");
        $startedAt = microtime(true);

        $summary = $service->importFile($file, resetBeforeImport: $reset);
        $elapsed = round(microtime(true) - $startedAt, 2);

        if ($summary['deleted'] !== []) {
            $deletedRows = [];
            foreach ($summary['deleted'] as $table => $count) {
                $deletedRows[] = [$table, number_format($count)];
            }
            $this->info('Ringkasan penghapusan data lama Pergudangan Sparepart:');
            $this->table(['Tabel', 'Baris Dihapus'], $deletedRows);
        }

        $slocRows = [];
        foreach ($summary['per_sloc'] as $sloc => $count) {
            $slocRows[] = [$sloc, number_format($count)];
        }
        $this->info('Ringkasan impor per SLoc Pergudangan Sparepart:');
        $this->table(['SLoc', 'Material Diimpor'], $slocRows);

        $this->table(['Metrik', 'Jumlah'], [
            ['Total baris dibaca dari file', number_format($summary['total_rows'])],
            ['Total material diimpor (6 SLoc Sparepart)', number_format($summary['imported'])],
            ['Diabaikan — 3P01 Receiving', number_format($summary['skipped_receiving'])],
            ['Diabaikan — SLoc TEMP (Z*)', number_format($summary['skipped_temp'])],
            ['Diabaikan — SLoc lain / baris kosong', number_format($summary['skipped_other'])],
            ['Durasi proses', "{$elapsed} detik"],
        ]);

        return self::SUCCESS;
    }
}
