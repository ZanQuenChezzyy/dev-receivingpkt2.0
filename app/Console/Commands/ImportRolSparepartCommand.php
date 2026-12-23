<?php

namespace App\Console\Commands;

use App\Services\PlanningSparepart\RolSparepartImportService;
use Illuminate\Console\Command;

class ImportRolSparepartCommand extends Command
{
    protected $signature = 'planning-sparepart:import-rol {path : Path file Excel ROL SPAREPART} {--user-id= : ID user pengunggah}';

    protected $description = 'Mengimpor workbook ROL Sparepart (snapshot mingguan, MMM, Laporan Progress PIC, ROTOR, dan D NO. ASSET)';

    public function handle(RolSparepartImportService $service): int
    {
        $path = (string) $this->argument('path');
        $userId = $this->option('user-id') ? (int) $this->option('user-id') : null;

        $this->info("Mengimpor ROL Sparepart dari: {$path}");
        $summary = $service->import($path, $userId);

        $this->table(
            ['Entitas', 'Jumlah'],
            [
                ['Periode ROL', $summary['periods']],
                ['Item ROL', $summary['rol_items']],
                ['Pengajuan MMM (WO)', $summary['mmm_requests']],
                ['Baris Progress PIC', $summary['pic_progresses']],
                ['Evaluasi Tim Rotor', $summary['rotor_rows']],
                ['Nomor Fund SCP', $summary['fund_rows']],
                ['Nomor Asset ABC-D', $summary['asset_rows']],
            ],
        );

        return self::SUCCESS;
    }
}
