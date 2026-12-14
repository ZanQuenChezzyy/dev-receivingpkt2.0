<?php

use App\Models\SparepartIssue;
use App\Models\SparepartIssueItem;
use App\Models\SparepartMasterPlanner;
use App\Models\SparepartMasterPlantArea;
use App\Models\SparepartMasterUser;
use App\Models\SparepartReceipt;
use App\Models\SparepartStock;
use App\Models\SparepartStockCard;
use App\Services\SparepartSpreadsheetImportService;
use Database\Seeders\SparepartWarehouseSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('npk')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('warehouse_destinations')) {
        Schema::create('warehouse_destinations', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->foreignId('pic_id')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('warehouse_transmittals')) {
        Schema::create('warehouse_transmittals', function (Blueprint $table): void {
            $table->id();
            $table->string('transmittal_no')->unique();
            $table->foreignId('warehouse_destination_id')->nullable();
            $table->date('tanggal')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('warehouse_transmittal_items')) {
        Schema::create('warehouse_transmittal_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('warehouse_transmittal_id');
            $table->timestamps();
        });
    }

    foreach ([
        '2026_12_15_000100_create_sparepart_warehouse_core_tables.php' => 'sparepart_warehouses',
        '2026_12_15_000200_add_handover_columns_and_sparepart_receipts_table.php' => 'sparepart_receipts',
        '2026_12_15_000400_create_sparepart_issues_tables.php' => 'sparepart_issues',
    ] as $file => $table) {
        $path = database_path('migrations/'.$file);
        if (is_file($path) && ! Schema::hasTable($table)) {
            (include $path)->up();
        }
    }

    $this->seed(SparepartWarehouseSeeder::class);
});

test('SparepartSpreadsheetImportService & artisan command import all 11 CSV tabs cleanly and idempotently', function (): void {
    $tmpDir = storage_path('framework/testing/sparepart_csv_'.uniqid());
    File::ensureDirectoryExists($tmpDir);

    try {
        file_put_contents($tmpDir.'/MASTER_USER.csv', implode("\n", [
            'NPK,NAMA,UNIT_KERJA',
            '2100111,Budi Santoso,HARMEKANIK P1A',
            '2100222,Siti Aminah,HARLISTRIK P2',
        ]));

        file_put_contents($tmpDir.'/MASTER_PLANNER.csv', implode("\n", [
            'NAMA_PLANNER',
            'Hendra Wijaya',
            'Rina Kusuma',
        ]));

        file_put_contents($tmpDir.'/MASTER_PABRIK_AREA.csv', implode("\n", [
            'PABRIK,AREA',
            'Pabrik 1A,Ammonia',
            'Pabrik 2,Urea',
        ]));

        file_put_contents($tmpDir.'/STOK_BARANG.csv', implode("\n", [
            'NAMA_GUDANG,MATERIAL_CODE_SAP,DESCRIPTION,UoM,QTY_TERAKHIR,BIN_LOKASI,OLD_STOCK_NO,STORAGE_LOCATION,QTY_DIAMBIL',
            'GUDANG SPAREPART 1,10000101,"BEARING 6205-2Z",EA,12,A1-01,#N/A,3B01 - GD 01 SPARE PART,3',
            'GUDANG SPAREPART 2,10000101,"BEARING 6205-2Z",EA,-51,BLK-09,-,3C01 - GD BULK MATERIAL,51',
        ]));

        file_put_contents($tmpDir.'/PENERIMAAN.csv', implode("\n", [
            'TANGGAL_PENGECEKAN_MATERIAL,NO_PO,NO_DOCUMENT,MATERIAL_CODE,DESCRIPTION,QTY,UOM,LOCATION,TANGGAL_TERIMA_DOKUMEN,TANGGAL_FINAL_POST',
            '23/11/2026,5300067111,5001112221,10000101,"BEARING 6205-2Z",10,EA,3B01,24/11/2026,25/11/2026',
        ]));

        file_put_contents($tmpDir.'/KARTU_STOK.csv', implode("\n", [
            'DATE,MATERIAL_CODE,DESCRIPTION,PP/PO NO,IN,OUT,SISA_STOK',
            '23/11/2026 20:00:16,10000101,"BEARING 6205-2Z",5300067111,10,0,12',
            '27/11/2026 6:48:49,10000101,"BEARING 6205-2Z",RES-001,0,63,-51',
        ]));

        file_put_contents($tmpDir.'/PENGAMBILAN RUTIN.csv', implode("\n", [
            'TANGGAL_INPUT,TIMESTAMP,GUDANG_ASAL,INSPECT_RESERVASI,RESERVASI,INSPECT_CI,MATERIAL_CODE,DESCRIPTION,QTY_DIAMBIL,UOM,NPK_SAP,NAMA_USER,UNIT_KERJA,SISA_STOK,NOMOR_EQUIPMENT,PABRIK,AREA,NO_HP,PLANNER',
            '23/11/2026,23/11/2026 20:00:16,3B01,TRUE,RES-RUT-1,FALSE,10000101,"BEARING 6205-2Z",5,EA,2100111,Budi Santoso,HARMEKANIK P1A,-3,P-101,Pabrik 1A,Ammonia,08123,Hendra Wijaya',
        ]));

        file_put_contents($tmpDir.'/PENGAMBILAN TA.csv', implode("\n", [
            'TANGGAL_INPUT,TIMESTAMP,GUDANG_ASAL,INSPECT_RESERVASI,RESERVASI,INSPEK_CI,MATERIAL_CODE,DESCRIPTION,QTY_DIAMBIL,UOM,NPK_SAP,NAMA_USER/PARKUOR,UNIT_KERJA,SISA_STOK,NOMOR_EQUIPMENT,PABRIK,AREA,NO_HP,PLANNER',
            '24/11/2026,24/11/2026 09:15:00,3C01,FALSE,RES-TA-1,FALSE,10000101,"BEARING 6205-2Z",2,EA,2100222,Siti Aminah,HARLISTRIK P2,10,P-202,Pabrik 2,Urea,08124,Rina Kusuma',
        ]));

        file_put_contents($tmpDir.'/Riwayat Issued Rutin.csv', implode("\n", [
            'TANGGAL_INPUT,TIMESTAMP,GUDANG_ASAL,INSPECT_RESERVASI,RESERVASI,INSPEK_CI,MATERIAL_CODE,DESCRIPTION,QTY_DIAMBIL,UOM,NPK_SAP,NAMA_USER,UNIT_KERJA,SISA_STOK,NOMOR_EQUIPMENT,PABRIK,AREA,NO_HP,PLANNER',
            '20/11/2026,20/11/2026 10:00:00,3B01,TRUE,RES-HIS-1,TRUE,10000101,"BEARING 6205-2Z",4,EA,2100111,Budi Santoso,HARMEKANIK P1A,8,P-101,Pabrik 1A,Ammonia,08123,Hendra Wijaya',
        ]));

        file_put_contents($tmpDir.'/Riwayat Issued TA.csv', implode("\n", [
            'TANGGAL_INPUT,TIMESTAMP,GUDANG_ASAL,INSPECT_RESERVASI,RESERVASI,INSPEK_CI,MATERIAL_CODE,DESCRIPTION,QTY_DIAMBIL,UOM,NPK_SAP,NAMA_USER/PARKUOR,UNIT_KERJA,SISA_STOK,NOMOR_EQUIPMENT,PABRIK,AREA,NO_HP,PLANNER',
            '21/11/2026,21/11/2026 11:30:00,3C01,TRUE,RES-HISTA-1,TRUE,10000101,"BEARING 6205-2Z",3,EA,2100222,Siti Aminah,HARLISTRIK P2,-51,P-202,Pabrik 2,Urea,08124,Rina Kusuma',
        ]));

        // Run #1 via Artisan command
        $this->artisan('sparepart:import-sheet', ['directory' => $tmpDir])
            ->assertExitCode(0);

        expect(SparepartMasterUser::query()->count())->toBe(2)
            ->and(SparepartMasterPlanner::query()->count())->toBe(2)
            ->and(SparepartMasterPlantArea::query()->count())->toBe(2)
            ->and(SparepartStock::query()->count())->toBe(2)
            ->and(SparepartReceipt::query()->count())->toBe(1)
            ->and(SparepartStockCard::query()->count())->toBe(2)
            ->and(SparepartIssue::query()->count())->toBe(4)
            ->and(SparepartIssueItem::query()->count())->toBe(4);

        // Verify #N/A normalized to null & negative stock preserved
        $stock3b01 = SparepartStock::query()->whereHas('warehouse', fn ($q) => $q->where('storage_location', '3B01'))->firstOrFail();
        $stock3c01 = SparepartStock::query()->whereHas('warehouse', fn ($q) => $q->where('storage_location', '3C01'))->firstOrFail();

        expect($stock3b01->old_stock_no)->toBeNull()
            ->and((float) $stock3b01->qty_boh)->toBe(12.0)
            ->and((float) $stock3c01->qty_boh)->toBe(-51.0);

        $negCard = SparepartStockCard::query()->where('reference_no', 'RES-001')->firstOrFail();
        expect($negCard->is_negative_stock)->toBeTrue()
            ->and((float) $negCard->sisa_stok)->toBe(-51.0);

        $rutinActive = SparepartIssue::query()->where('reservation_no', 'RES-RUT-1')->firstOrFail();
        expect($rutinActive->issue_type)->toBe('rutin')
            ->and($rutinActive->status)->toBe('pending_inspection')
            ->and($rutinActive->inspect_reservasi)->toBeTrue()
            ->and($rutinActive->inspect_ci)->toBeFalse()
            ->and($rutinActive->has_negative_stock_override)->toBeTrue();

        $taHistory = SparepartIssue::query()->where('reservation_no', 'RES-HISTA-1')->firstOrFail();
        expect($taHistory->issue_type)->toBe('ta')
            ->and($taHistory->status)->toBe('issued')
            ->and($taHistory->has_negative_stock_override)->toBeTrue();

        // Run #2 (idempotency check — ZERO duplicates)
        $summary2 = app(SparepartSpreadsheetImportService::class)->importDirectory($tmpDir);
        expect(SparepartMasterUser::query()->count())->toBe(2)
            ->and(SparepartMasterPlanner::query()->count())->toBe(2)
            ->and(SparepartMasterPlantArea::query()->count())->toBe(2)
            ->and(SparepartStock::query()->count())->toBe(2)
            ->and(SparepartReceipt::query()->count())->toBe(1)
            ->and(SparepartStockCard::query()->count())->toBe(2)
            ->and(SparepartIssue::query()->count())->toBe(4)
            ->and(SparepartIssueItem::query()->count())->toBe(4)
            ->and($summary2)->toBeArray();
    } finally {
        File::deleteDirectory($tmpDir);
    }
});
