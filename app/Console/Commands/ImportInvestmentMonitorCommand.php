<?php

namespace App\Console\Commands;

use App\Services\PlanningSparepart\InvestmentMonitorImportService;
use Illuminate\Console\Command;

class ImportInvestmentMonitorCommand extends Command
{
    protected $signature = 'planning-sparepart:import-investment {path : Path file Excel Monitoring Investasi Rutin} {--year=2026 : Tahun RKAP}';

    protected $description = 'Mengimpor sheet Detail Rutin dari workbook Monitoring Investasi Rutin';

    public function handle(InvestmentMonitorImportService $service): int
    {
        $path = (string) $this->argument('path');
        $year = (int) $this->option('year');

        $this->info("Mengimpor Monitoring Investasi Rutin {$year} dari: {$path}");
        $summary = $service->import($path, $year);

        $this->table(
            ['Metrik', 'Nilai'],
            [
                ['Total Item Investasi', number_format($summary['items'], 0, ',', '.')],
                ['Total Baris Detail MR/SR/PR/PO', number_format($summary['lines'], 0, ',', '.')],
                ['Total RKAP (Rp)', number_format($summary['total_rkap'], 0, ',', '.')],
                ['Total Realisasi (Rp)', number_format($summary['total_realization'], 0, ',', '.')],
                ['Total Prognosa (Rp)', number_format($summary['total_prognosa'], 0, ',', '.')],
            ],
        );

        return self::SUCCESS;
    }
}
