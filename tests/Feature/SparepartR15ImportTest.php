<?php

use App\Models\SparepartStock;
use App\Models\SparepartStockCard;
use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Models\WarehouseDestination;
use App\Services\SparepartR15ImportService;
use Database\Seeders\SparepartWarehouseSeeder;
use Illuminate\Database\Schema\Blueprint;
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
        '2026_12_15_000100_create_sparepart_warehouse_core_tables.php',
        '2026_12_15_000200_add_handover_columns_and_sparepart_receipts_table.php',
        '2026_12_15_000300_create_sparepart_loan_receipts_table.php',
        '2026_12_15_000400_create_sparepart_issues_tables.php',
        '2026_12_17_005902_add_sap_r15_columns_to_sparepart_stocks_table.php',
    ] as $file) {
        $path = database_path('migrations/'.$file);
        if (is_file($path)) {
            (include $path)->up();
        }
    }
});

/**
 * Membuat arsip XLSX minimal yang valid untuk pengujian streaming importer R15.
 *
 * @param  list<list<string|int|float>>  $rows
 */
function createTestR15Xlsx(array $rows): string
{
    $tmp = tempnam(sys_get_temp_dir(), 'r15_test_').'.xlsx';
    $zip = new ZipArchive;
    $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);

    $sharedStrings = [];
    $ssIndex = [];

    $getSsIdx = static function (string $val) use (&$sharedStrings, &$ssIndex): int {
        if (! array_key_exists($val, $ssIndex)) {
            $ssIndex[$val] = count($sharedStrings);
            $sharedStrings[] = $val;
        }

        return $ssIndex[$val];
    };

    $colLetter = static function (int $idx): string {
        $letter = '';
        $n = $idx + 1;
        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $letter = chr(65 + $rem).$letter;
            $n = intdiv($n - 1, 26);
        }

        return $letter;
    };

    $sheetRowsXml = '';
    foreach ($rows as $rIdx => $row) {
        $rowNum = $rIdx + 1;
        $sheetRowsXml .= "<row r=\"{$rowNum}\">";
        foreach ($row as $cIdx => $val) {
            $ref = $colLetter($cIdx).$rowNum;
            if (is_int($val) || is_float($val)) {
                $sheetRowsXml .= "<c r=\"{$ref}\"><v>{$val}</v></c>";
            } else {
                $si = $getSsIdx((string) $val);
                $sheetRowsXml .= "<c r=\"{$ref}\" t=\"s\"><v>{$si}</v></c>";
            }
        }
        $sheetRowsXml .= '</row>';
    }

    $ssXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'.count($sharedStrings).'" uniqueCount="'.count($sharedStrings).'">';
    foreach ($sharedStrings as $s) {
        $escaped = htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $ssXml .= "<si><t>{$escaped}</t></si>";
    }
    $ssXml .= '</sst>';

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
        .$sheetRowsXml
        .'</sheetData></worksheet>';

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        .'<sheets><sheet name="Sheet1" sheetId="1" r:id="rId1"/></sheets></workbook>';

    $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        .'</Relationships>';

    $zip->addFromString('xl/workbook.xml', $workbookXml);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $relsXml);
    $zip->addFromString('xl/sharedStrings.xml', $ssXml);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
    $zip->close();

    return $tmp;
}

it('clears only pergudangan sparepart data and imports 6 sparepart slocs from r15 xlsx without touching receiving data', function (): void {
    $pic = User::factory()->create();
    $receivingDest = WarehouseDestination::query()->create([
        'name' => 'GUDANG RECEIVING 3P01',
        'pic_id' => $pic->id,
    ]);

    $this->seed(SparepartWarehouseSeeder::class);

    $wh3b01 = SparepartWarehouse::query()->where('storage_location', '3B01')->firstOrFail();

    // Data lama pergudangan sparepart yang harus terhapus saat --reset
    $oldStock = SparepartStock::query()->create([
        'sparepart_warehouse_id' => $wh3b01->id,
        'material_code_sap' => 'OLD-9999999',
        'description' => 'MATERIAL LAMA',
        'uom' => 'EA',
        'qty_boh' => 50,
    ]);
    SparepartStockCard::query()->create([
        'sparepart_warehouse_id' => $wh3b01->id,
        'sparepart_stock_id' => $oldStock->id,
        'material_code_sap' => 'OLD-9999999',
        'description' => 'MATERIAL LAMA',
        'movement_type' => SparepartStockCard::MOVEMENT_IN,
        'qty_in' => 50,
        'qty_out' => 0,
        'sisa_stok' => 50,
    ]);

    $headers = [
        'Material', 'Deskripsi', 'Qty on hand', 'UoM', 'BIN Location', 'Storage Location',
        'MRP Type', 'ABC Indicator', 'MIN (Re-Order Point)', 'MAX (Max Stock Lvl)',
        'Moving Avrg Price', 'Last Issue', 'Last Receipt', 'PO On Order Stock',
        'PR Open Quantity', 'Value Inventory', 'Purch. Group', 'MRP Controller',
        'Mat. Type', 'Material Group', 'Plant', 'Lot Size', 'Val. Type',
    ];

    $xlsxPath = createTestR15Xlsx([
        $headers,
        [
            '6176198', 'CABLE TIES:SIZE3.6X250 MM;NYLON;WHITE', 34254, 'PAK', 'O7SAFETY', '3C01 - GD 07 BULK MAT\'L',
            'V1', 'A', 38042, 66581, 10433, 46363, 46231, 0, '3.080,000', 357371982,
            'D12', 'P01', 'ZSP', '5900', 'D601 - PERGUDANGAN & PEMELIHARAAN', 'HB', 'ZORI',
        ],
        [
            '6099001', 'ROTOR SHAFT ASSEMBLY', 2, 'EA', 'R3-A1', '3C02 - GD SPAREPART 3',
            'PD', 'B', 1, 3, 5000000, 0, 45800, 1, '0,000', 10000000,
            'D08', 'P01', 'ZSP', '5100', 'D601 - PERGUDANGAN & PEMELIHARAAN', 'EX', '',
        ],
        [
            '6099002', 'BEARING EX KPA', 5, 'EA', 'KPA-01', '3B04 - GD S\'PART EX KPA',
            'V1', 'C', 2, 10, 125000, 46300, 46200, 0, '', 625000,
            'D10', 'P01', 'ZSP', '5310', 'D601 - PERGUDANGAN & PEMELIHARAAN', 'HB', '',
        ],
        // Harus diabaikan: 3P01 Receiving
        [
            '6900001', 'RECEIVING ITEM', 100, 'EA', 'RCV-01', '3P01 - GD RECEIVING',
            'V1', 'A', 10, 20, 1000, 46363, 46363, 0, '0,000', 100000,
            'D10', 'P01', 'ZSP', '5310', 'D601 - PERGUDANGAN & PEMELIHARAAN', 'HB', '',
        ],
        // Harus diabaikan: TEMP ZB02
        [
            '6900002', 'TEMP ITEM', 0, 'EA', '', 'ZB02 - TEMP GD 02 SPARE',
            'V1', 'B', 0, 0, 0, 0, 0, 0, '', 0,
            'D10', 'P01', 'ZSP', '5310', 'D601 - PERGUDANGAN & PEMELIHARAAN', 'HB', '',
        ],
        // Harus diabaikan: SLoc lain (3B03 Non Stock)
        [
            '6900003', 'NON STOCK ITEM', 5, 'EA', '', '3B03 - GD 04 NON STOCK',
            'PD', 'C', 0, 0, 0, 0, 0, 0, '', 0,
            'D10', 'P01', 'ZSP', '5310', 'D601 - PERGUDANGAN & PEMELIHARAAN', 'HB', '',
        ],
    ]);

    try {
        $service = app(SparepartR15ImportService::class);
        $summary = $service->importFile($xlsxPath, resetBeforeImport: true);

        expect($summary['total_rows'])->toBe(6)
            ->and($summary['imported'])->toBe(3)
            ->and($summary['skipped_receiving'])->toBe(1)
            ->and($summary['skipped_temp'])->toBe(1)
            ->and($summary['skipped_other'])->toBe(1)
            ->and($summary['deleted']['sparepart_stocks'])->toBe(1)
            ->and($summary['deleted']['sparepart_stock_cards'])->toBe(1);

        // Data lama terhapus, master gudang (6) & Receiving tetap utuh
        expect(SparepartStock::query()->where('material_code_sap', 'OLD-9999999')->exists())->toBeFalse()
            ->and(SparepartStockCard::query()->count())->toBe(0)
            ->and(SparepartWarehouse::query()->count())->toBe(6)
            ->and(WarehouseDestination::query()->where('id', $receivingDest->id)->exists())->toBeTrue();

        // Verifikasi parsing angka SAP, tanggal serial Excel, dan kolom R15 lengkap
        $imported = SparepartStock::query()->where('material_code_sap', '6176198')->firstOrFail();
        expect($imported->warehouse->storage_location)->toBe('3C01')
            ->and((float) $imported->qty_boh)->toBe(34254.0)
            ->and($imported->uom)->toBe('PAK')
            ->and($imported->bin_lokasi)->toBe('O7SAFETY')
            ->and($imported->mrp_type)->toBe('V1')
            ->and($imported->abc_indicator)->toBe('A')
            ->and((float) $imported->min_reorder_point)->toBe(38042.0)
            ->and((float) $imported->max_stock_level)->toBe(66581.0)
            ->and((float) $imported->moving_avg_price)->toBe(10433.0)
            ->and($imported->last_issue_date?->toDateString())->toBe('2026-12-07')
            ->and($imported->last_receipt_date?->toDateString())->toBe('2026-07-28')
            ->and((float) $imported->pr_open_quantity)->toBe(3080.0)
            ->and((float) $imported->value_inventory)->toBe(357371982.0)
            ->and($imported->purchasing_group)->toBe('D12')
            ->and($imported->mrp_controller)->toBe('P01')
            ->and($imported->material_type)->toBe('ZSP')
            ->and($imported->material_group)->toBe('5900')
            ->and($imported->lot_size)->toBe('HB')
            ->and($imported->valuation_type)->toBe('ZORI');

        // Verifikasi nilai 0 pada tanggal serial menjadi null
        $rotor = SparepartStock::query()->where('material_code_sap', '6099001')->firstOrFail();
        expect($rotor->warehouse->storage_location)->toBe('3C02')
            ->and($rotor->last_issue_date)->toBeNull()
            ->and((float) $rotor->pr_open_quantity)->toBe(0.0);
    } finally {
        @unlink($xlsxPath);
    }
});

it('runs artisan sparepart:import-r15 command with --reset cleanly', function (): void {
    $this->seed(SparepartWarehouseSeeder::class);

    $headers = ['Material', 'Deskripsi', 'Qty on hand', 'UoM', 'BIN Location', 'Storage Location'];
    $xlsxPath = createTestR15Xlsx([
        $headers,
        ['6033961', 'WASHER,FLAT', 120, 'EA', '01A-01', '3B01 - GD 01 SPARE PART'],
    ]);

    try {
        $this->artisan('sparepart:import-r15', [
            'file' => $xlsxPath,
            '--reset' => true,
        ])->assertExitCode(0);

        expect(SparepartStock::query()->count())->toBe(1)
            ->and(SparepartStock::query()->firstOrFail()->material_code_sap)->toBe('6033961');
    } finally {
        @unlink($xlsxPath);
    }
});
