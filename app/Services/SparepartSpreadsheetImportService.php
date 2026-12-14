<?php

namespace App\Services;

use App\Models\SparepartIssue;
use App\Models\SparepartIssueItem;
use App\Models\SparepartMasterPlanner;
use App\Models\SparepartMasterPlantArea;
use App\Models\SparepartMasterUser;
use App\Models\SparepartReceipt;
use App\Models\SparepartStock;
use App\Models\SparepartStockCard;
use App\Models\SparepartWarehouse;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SparepartSpreadsheetImportService
{
    private const CHUNK_SIZE = 500;

    /**
     * @var array<string, int>
     */
    private array $warehouseIdBySloc = [];

    /**
     * @var array<string, int>
     */
    private array $defaultWarehouseIdByGroup = [];

    /**
     * Mengimpor seluruh file CSV hasil ekspor 11 tab Google Sheet `Copy of Gudang SPAREPART 123` secara idempoten.
     *
     * @return array<string, int>
     */
    public function importDirectory(string $directory): array
    {
        $this->loadWarehouseMaps();

        $dir = rtrim($directory, '/\\');
        $summary = [
            'master_warehouses' => SparepartWarehouse::query()->count(),
            'master_users' => 0,
            'master_planners' => 0,
            'master_plant_areas' => 0,
            'stocks' => 0,
            'receipts' => 0,
            'stock_cards' => 0,
            'issues_rutin' => 0,
            'issues_ta' => 0,
            'history_rutin' => 0,
            'history_ta' => 0,
        ];

        if ($file = $this->findCsv($dir, ['MASTER_USER.csv', 'master_user.csv'])) {
            $summary['master_users'] = $this->importMasterUsers($file);
        }

        if ($file = $this->findCsv($dir, ['MASTER_PLANNER.csv', 'master_planner.csv'])) {
            $summary['master_planners'] = $this->importMasterPlanners($file);
        }

        if ($file = $this->findCsv($dir, ['MASTER_PABRIK_AREA.csv', 'master_pabrik_area.csv'])) {
            $summary['master_plant_areas'] = $this->importMasterPlantAreas($file);
        }

        if ($file = $this->findCsv($dir, ['STOK_BARANG.csv', 'stok_barang.csv'])) {
            $summary['stocks'] = $this->importStocksCsv($file)['processed'];
        }

        if ($file = $this->findCsv($dir, ['PENERIMAAN.csv', 'penerimaan.csv'])) {
            $summary['receipts'] = $this->importReceiptsCsv($file);
        }

        if ($file = $this->findCsv($dir, ['KARTU_STOK.csv', 'kartu_stok.csv'])) {
            $summary['stock_cards'] = $this->importStockCardsCsv($file);
        }

        if ($file = $this->findCsv($dir, ['PENGAMBILAN RUTIN.csv', 'PENGAMBILAN_RUTIN.csv'])) {
            $summary['issues_rutin'] = $this->importIssuesCsv($file, SparepartIssue::TYPE_RUTIN, isHistory: false);
        }

        if ($file = $this->findCsv($dir, ['PENGAMBILAN TA.csv', 'PENGAMBILAN_TA.csv'])) {
            $summary['issues_ta'] = $this->importIssuesCsv($file, SparepartIssue::TYPE_TA, isHistory: false);
        }

        if ($file = $this->findCsv($dir, ['Riwayat Issued Rutin.csv', 'RIWAYAT_ISSUED_RUTIN.csv'])) {
            $summary['history_rutin'] = $this->importIssuesCsv($file, SparepartIssue::TYPE_RUTIN, isHistory: true);
        }

        if ($file = $this->findCsv($dir, ['Riwayat Issued TA.csv', 'RIWAYAT_ISSUED_TA.csv'])) {
            $summary['history_ta'] = $this->importIssuesCsv($file, SparepartIssue::TYPE_TA, isHistory: true);
        }

        return $summary;
    }

    /**
     * Mengimpor file CSV `STOK_BARANG` (skala 43.000+ baris) dalam chunk 500 baris secara idempoten.
     *
     * @return array{processed: int, skipped: int}
     */
    public function importStocksCsv(string $filePath): array
    {
        $this->loadWarehouseMaps();

        $processed = 0;
        $skipped = 0;
        $buffer = [];
        $now = now()->toDateTimeString();

        $flush = function () use (&$buffer, &$processed): void {
            if ($buffer === []) {
                return;
            }

            // Dedup dalam satu chunk berdasarkan (sparepart_warehouse_id, material_code_sap) case-insensitive agar upsert MySQL bersih
            $deduped = [];
            foreach ($buffer as $row) {
                $key = $row['sparepart_warehouse_id'].'|'.Str::upper($row['material_code_sap']);
                $deduped[$key] = $row;
            }

            $rows = array_values($deduped);
            SparepartStock::query()->upsert(
                $rows,
                ['sparepart_warehouse_id', 'material_code_sap'],
                ['description', 'uom', 'qty_boh', 'qty_issued_total', 'bin_lokasi', 'old_stock_no', 'sap_storage_label', 'updated_at'],
            );

            $processed += count($rows);
            $buffer = [];
        };

        foreach ($this->streamCsvRows($filePath) as $row) {
            $materialCode = $this->cleanString($this->pick($row, ['MATERIAL_CODE_SAP', 'MATERIAL_CODE', 'KODE_MATERIAL']));
            if ($materialCode === null) {
                $skipped++;

                continue;
            }

            $storageLabel = $this->cleanString($this->pick($row, ['STORAGE_LOCATION', 'SLOC']));
            $namaGudang = $this->cleanString($this->pick($row, ['NAMA_GUDANG', 'GUDANG']));
            $warehouseId = $this->resolveWarehouseId($storageLabel, $namaGudang);

            if ($warehouseId === null) {
                $skipped++;

                continue;
            }

            $buffer[] = [
                'sparepart_warehouse_id' => $warehouseId,
                'material_code_sap' => mb_substr($materialCode, 0, 64),
                'description' => mb_substr($this->cleanString($this->pick($row, ['DESCRIPTION', 'DESKRIPSI'])) ?? $materialCode, 0, 500),
                'uom' => mb_substr($this->cleanString($this->pick($row, ['UOM', 'UoM', 'SATUAN'])) ?? 'EA', 0, 32),
                'qty_boh' => $this->parseNumber($this->pick($row, ['QTY_TERAKHIR', 'QTY_BOH', 'BOH', 'QTY'])),
                'qty_issued_total' => $this->parseNumber($this->pick($row, ['QTY_DIAMBIL', 'QTY_ISSUED_TOTAL'])),
                'bin_lokasi' => ($bin = $this->cleanString($this->pick($row, ['BIN_LOKASI', 'BIN']))) !== null ? mb_substr($bin, 0, 120) : null,
                'old_stock_no' => ($old = $this->cleanString($this->pick($row, ['OLD_STOCK_NO']))) !== null ? mb_substr($old, 0, 120) : null,
                'sap_storage_label' => ($label = $storageLabel ?? $namaGudang) !== null ? mb_substr($label, 0, 150) : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($buffer) >= self::CHUNK_SIZE) {
                $flush();
            }
        }

        $flush();

        return [
            'processed' => $processed,
            'skipped' => $skipped,
        ];
    }

    protected function importMasterUsers(string $filePath): int
    {
        $now = now()->toDateTimeString();
        $buffer = [];
        $count = 0;

        $flush = function () use (&$buffer, &$count): void {
            if ($buffer === []) {
                return;
            }
            $rows = array_values($buffer);
            SparepartMasterUser::query()->upsert($rows, ['npk', 'name'], ['unit_kerja', 'is_active', 'updated_at']);
            $count += count($rows);
            $buffer = [];
        };

        foreach ($this->streamCsvRows($filePath) as $row) {
            $npk = $this->cleanString($this->pick($row, ['NPK', 'NPK_SAP']));
            $name = $this->cleanString($this->pick($row, ['NAMA', 'NAME', 'NAMA_USER']));
            if ($npk === null || $name === null) {
                continue;
            }

            $npkVal = mb_substr($npk, 0, 64);
            $nameVal = mb_substr($name, 0, 180);
            $key = Str::upper($npkVal).'|'.Str::upper($nameVal);
            $buffer[$key] = [
                'npk' => $npkVal,
                'name' => $nameVal,
                'unit_kerja' => ($u = $this->cleanString($this->pick($row, ['UNIT_KERJA', 'UNIT']))) !== null ? mb_substr($u, 0, 180) : null,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($buffer) >= self::CHUNK_SIZE) {
                $flush();
            }
        }

        $flush();

        return $count;
    }

    protected function importMasterPlanners(string $filePath): int
    {
        $now = now()->toDateTimeString();
        $buffer = [];
        $count = 0;

        $flush = function () use (&$buffer, &$count): void {
            if ($buffer === []) {
                return;
            }
            $rows = array_values($buffer);
            SparepartMasterPlanner::query()->upsert($rows, ['name'], ['is_active', 'updated_at']);
            $count += count($rows);
            $buffer = [];
        };

        foreach ($this->streamCsvRows($filePath) as $row) {
            $name = $this->cleanString($this->pick($row, ['NAMA_PLANNER', 'PLANNER', 'NAMA']));
            if ($name === null) {
                continue;
            }

            $nameVal = mb_substr($name, 0, 180);
            $key = Str::upper($nameVal);
            $buffer[$key] = [
                'name' => $nameVal,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($buffer) >= self::CHUNK_SIZE) {
                $flush();
            }
        }

        $flush();

        return $count;
    }

    protected function importMasterPlantAreas(string $filePath): int
    {
        $now = now()->toDateTimeString();
        $buffer = [];
        $count = 0;

        foreach ($this->streamCsvRows($filePath) as $row) {
            $pabrik = $this->cleanString($this->pick($row, ['PABRIK', 'PLANT']));
            $area = $this->cleanString($this->pick($row, ['AREA']));
            if ($pabrik === null || $area === null) {
                continue;
            }

            $p = mb_substr($pabrik, 0, 120);
            $a = mb_substr($area, 0, 180);
            $buffer[Str::upper($p).'|'.Str::upper($a)] = [
                'pabrik' => $p,
                'area' => $a,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($buffer !== []) {
            $rows = array_values($buffer);
            SparepartMasterPlantArea::query()->upsert($rows, ['pabrik', 'area'], ['is_active', 'updated_at']);
            $count = count($rows);
        }

        return $count;
    }

    protected function importReceiptsCsv(string $filePath): int
    {
        $now = now()->toDateTimeString();
        $buffer = [];
        $count = 0;
        $lineNo = 0;

        $flush = function () use (&$buffer, &$count): void {
            if ($buffer === []) {
                return;
            }
            $rows = array_values($buffer);
            SparepartReceipt::query()->upsert(
                $rows,
                ['import_hash'],
                ['sparepart_warehouse_id', 'inspection_date', 'po_number', 'document_no', 'description', 'qty_sent', 'qty_received', 'uom', 'location', 'document_received_date', 'final_post_date', 'updated_at'],
            );
            $count += count($rows);
            $buffer = [];
        };

        foreach ($this->streamCsvRows($filePath) as $row) {
            $lineNo++;
            $materialCode = $this->cleanString($this->pick($row, ['MATERIAL_CODE', 'MATERIAL_CODE_SAP']));
            if ($materialCode === null) {
                continue;
            }

            $location = $this->cleanString($this->pick($row, ['LOCATION', 'STORAGE_LOCATION']));
            $poNumber = $this->cleanString($this->pick($row, ['NO_PO', 'PO_NUMBER']));
            $docNo = $this->cleanString($this->pick($row, ['NO_DOCUMENT', 'DOCUMENT_NO']));
            $qty = $this->parseNumber($this->pick($row, ['QTY', 'QTY_RECEIVED']));
            $inspDate = $this->parseDate($this->pick($row, ['TANGGAL_PENGECEKAN_MATERIAL']));

            $hash = hash('sha256', implode('|', ['PENERIMAAN', $lineNo, $materialCode, $poNumber ?? '', $docNo ?? '', $qty]));

            $buffer[$hash] = [
                'sparepart_warehouse_id' => $this->resolveWarehouseId($location, null),
                'inspection_date' => $inspDate?->toDateString(),
                'po_number' => $poNumber !== null ? mb_substr($poNumber, 0, 64) : null,
                'document_no' => $docNo !== null ? mb_substr($docNo, 0, 100) : null,
                'material_code_sap' => mb_substr($materialCode, 0, 64),
                'description' => mb_substr($this->cleanString($this->pick($row, ['DESCRIPTION'])) ?? $materialCode, 0, 500),
                'qty_sent' => $qty,
                'qty_received' => $qty,
                'qty_discrepancy' => 0,
                'uom' => mb_substr($this->cleanString($this->pick($row, ['UOM', 'UoM'])) ?? 'EA', 0, 32),
                'location' => $location !== null ? mb_substr($location, 0, 120) : null,
                'document_received_date' => $this->parseDate($this->pick($row, ['TANGGAL_TERIMA_DOKUMEN']))?->toDateString(),
                'final_post_date' => $this->parseDate($this->pick($row, ['TANGGAL_FINAL_POST']))?->toDateString(),
                'status' => 'manual',
                'import_hash' => $hash,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($buffer) >= self::CHUNK_SIZE) {
                $flush();
            }
        }

        $flush();

        return $count;
    }

    protected function importStockCardsCsv(string $filePath): int
    {
        $now = now()->toDateTimeString();
        $buffer = [];
        $count = 0;
        $lineNo = 0;

        $flush = function () use (&$buffer, &$count): void {
            if ($buffer === []) {
                return;
            }
            $rows = array_values($buffer);
            SparepartStockCard::query()->upsert(
                $rows,
                ['import_hash'],
                ['transaction_date', 'description', 'reference_no', 'movement_type', 'qty_in', 'qty_out', 'sisa_stok', 'is_negative_stock', 'updated_at'],
            );
            $count += count($rows);
            $buffer = [];
        };

        foreach ($this->streamCsvRows($filePath) as $row) {
            $lineNo++;
            $materialCode = $this->cleanString($this->pick($row, ['MATERIAL_CODE', 'MATERIAL_CODE_SAP']));
            if ($materialCode === null) {
                continue;
            }

            $dateVal = $this->parseDate($this->pick($row, ['DATE', 'TANGGAL']));
            $refNo = $this->cleanString($this->pick($row, ['PP/PO NO', 'PP_PO_NO', 'NO_PO', 'REFERENCE_NO']));
            $qtyIn = $this->parseNumber($this->pick($row, ['IN', 'QTY_IN']));
            $qtyOut = $this->parseNumber($this->pick($row, ['OUT', 'QTY_OUT']));
            $sisa = $this->parseNumber($this->pick($row, ['SISA_STOK', 'BOH']));
            $movementType = $qtyOut > 0 && $qtyIn == 0.0
                ? SparepartStockCard::MOVEMENT_OUT
                : SparepartStockCard::MOVEMENT_IN;

            $hash = hash('sha256', implode('|', ['KARTU_STOK', $lineNo, $materialCode, $refNo ?? '', $qtyIn, $qtyOut, $sisa]));

            $buffer[$hash] = [
                'sparepart_warehouse_id' => null,
                'sparepart_stock_id' => null,
                'transaction_date' => $dateVal?->toDateTimeString(),
                'material_code_sap' => mb_substr($materialCode, 0, 64),
                'description' => mb_substr($this->cleanString($this->pick($row, ['DESCRIPTION'])) ?? $materialCode, 0, 500),
                'reference_no' => $refNo !== null ? mb_substr($refNo, 0, 120) : null,
                'movement_type' => $movementType,
                'qty_in' => $qtyIn,
                'qty_out' => $qtyOut,
                'sisa_stok' => $sisa,
                'is_negative_stock' => $sisa < 0,
                'import_hash' => $hash,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($buffer) >= self::CHUNK_SIZE) {
                $flush();
            }
        }

        $flush();

        return $count;
    }

    protected function importIssuesCsv(string $filePath, string $issueType, bool $isHistory): int
    {
        $count = 0;
        $lineNo = 0;
        $tag = ($isHistory ? 'HIST_' : 'ACT_').strtoupper($issueType);

        // Preload existing import_hashes untuk skip cepat O(1) saat rerun
        $existingHashes = array_flip(
            SparepartIssue::query()
                ->whereNotNull('import_hash')
                ->pluck('import_hash')
                ->all()
        );

        DB::transaction(function () use ($filePath, $issueType, $isHistory, $tag, &$existingHashes, &$count, &$lineNo): void {
            foreach ($this->streamCsvRows($filePath) as $row) {
                $lineNo++;
                $materialCode = $this->cleanString($this->pick($row, ['MATERIAL_CODE', 'MATERIAL_CODE_SAP']));
                if ($materialCode === null) {
                    continue;
                }

                $reservation = $this->cleanString($this->pick($row, ['RESERVASI', 'RESERVATION_NO']));
                $gudangAsal = $this->cleanString($this->pick($row, ['GUDANG_ASAL', 'GUDANG']));
                $qtyDiambil = $this->parseNumber($this->pick($row, ['QTY_DIAMBIL', 'QTY']));
                $sisaStok = $this->parseNumber($this->pick($row, ['SISA_STOK']));
                $timestamp = $this->parseDate($this->pick($row, ['TIMESTAMP', 'TANGGAL_INPUT']));
                $npk = $this->cleanString($this->pick($row, ['NPK_SAP', 'NPK']));
                $namaUser = $this->cleanString($this->pick($row, ['NAMA_USER', 'NAMA_USER/PARKUOR', 'NAMA']));

                $hash = hash('sha256', implode('|', [
                    $tag,
                    $lineNo,
                    $materialCode,
                    $reservation ?? '',
                    $gudangAsal ?? '',
                    $qtyDiambil,
                    $npk ?? '',
                ]));

                if (isset($existingHashes[$hash])) {
                    $count++;

                    continue;
                }

                $inspectRes = $isHistory ? true : $this->parseBool($this->pick($row, ['INSPECT_RESERVASI']));
                $inspectCi = $isHistory ? true : $this->parseBool($this->pick($row, ['INSPECT_CI', 'INSPEK_CI']));
                $isNeg = $sisaStok < 0;
                $status = ($isHistory || ($inspectRes && $inspectCi))
                    ? SparepartIssue::STATUS_ISSUED
                    : SparepartIssue::STATUS_PENDING_INSPECTION;

                $mirNumber = 'IMP-'.$tag.'-'.Str::upper(substr($hash, 0, 12));
                $warehouseId = $this->resolveWarehouseId($gudangAsal, $gudangAsal);

                $issue = SparepartIssue::query()->create([
                    'mir_number' => $mirNumber,
                    'issue_type' => $issueType,
                    'sparepart_warehouse_id' => $warehouseId,
                    'reservation_no' => $reservation !== null ? mb_substr($reservation, 0, 100) : null,
                    'inspect_reservasi' => $inspectRes,
                    'inspect_ci' => $inspectCi,
                    'status' => $status,
                    'has_negative_stock_override' => $isNeg,
                    'requester_npk' => $npk !== null ? mb_substr($npk, 0, 64) : null,
                    'requester_name' => $namaUser !== null ? mb_substr($namaUser, 0, 180) : null,
                    'unit_kerja' => ($uk = $this->cleanString($this->pick($row, ['UNIT_KERJA']))) !== null ? mb_substr($uk, 0, 180) : null,
                    'no_hp' => ($hp = $this->cleanString($this->pick($row, ['NO_HP']))) !== null ? mb_substr($hp, 0, 60) : null,
                    'equipment_no' => ($eq = $this->cleanString($this->pick($row, ['NOMOR_EQUIPMENT', 'EQUIPMENT']))) !== null ? mb_substr($eq, 0, 120) : null,
                    'pabrik' => ($pb = $this->cleanString($this->pick($row, ['PABRIK']))) !== null ? mb_substr($pb, 0, 120) : null,
                    'area' => ($ar = $this->cleanString($this->pick($row, ['AREA']))) !== null ? mb_substr($ar, 0, 180) : null,
                    'planner_name' => ($pl = $this->cleanString($this->pick($row, ['PLANNER']))) !== null ? mb_substr($pl, 0, 180) : null,
                    'requested_at' => $timestamp,
                    'issued_at' => $status === SparepartIssue::STATUS_ISSUED ? ($timestamp ?? now()) : null,
                    'import_hash' => $hash,
                ]);

                SparepartIssueItem::query()->create([
                    'sparepart_issue_id' => $issue->id,
                    'material_code_sap' => mb_substr($materialCode, 0, 64),
                    'description' => mb_substr($this->cleanString($this->pick($row, ['DESCRIPTION'])) ?? $materialCode, 0, 500),
                    'uom' => mb_substr($this->cleanString($this->pick($row, ['UOM', 'UoM'])) ?? 'EA', 0, 32),
                    'qty_requested' => $qtyDiambil,
                    'qty_issued' => $qtyDiambil,
                    'boh_before' => round($sisaStok + $qtyDiambil, 4),
                    'boh_after' => $sisaStok,
                    'is_negative_stock_override' => $isNeg,
                ]);

                $existingHashes[$hash] = true;
                $count++;
            }
        });

        return $count;
    }

    private function loadWarehouseMaps(): void
    {
        if ($this->warehouseIdBySloc !== []) {
            return;
        }

        $warehouses = SparepartWarehouse::query()->orderBy('storage_location')->get();
        foreach ($warehouses as $wh) {
            $sloc = Str::upper(trim($wh->storage_location));
            $this->warehouseIdBySloc[$sloc] = $wh->id;
            if (! isset($this->defaultWarehouseIdByGroup[$wh->group_code])) {
                $this->defaultWarehouseIdByGroup[$wh->group_code] = $wh->id;
            }
        }
    }

    private function resolveWarehouseId(?string $storageLabel, ?string $namaGudang): ?int
    {
        foreach ([$storageLabel, $namaGudang] as $candidate) {
            if ($candidate === null || trim($candidate) === '') {
                continue;
            }

            $upper = Str::upper(trim($candidate));
            if (isset($this->warehouseIdBySloc[$upper])) {
                return $this->warehouseIdBySloc[$upper];
            }

            if (preg_match('/\b(3B01|3B02|3C01|3H01|3B04|3C02)\b/', $upper, $matches)) {
                $sloc = $matches[1];
                if (isset($this->warehouseIdBySloc[$sloc])) {
                    return $this->warehouseIdBySloc[$sloc];
                }
            }

            if (str_contains($upper, 'SPAREPART 1') || str_contains($upper, 'GD 01') || str_contains($upper, 'GD SP 1')) {
                return $this->defaultWarehouseIdByGroup['GS1'] ?? null;
            }
            if (str_contains($upper, 'SPAREPART 2') || str_contains($upper, 'BULK') || str_contains($upper, 'ALAT BERAT') || str_contains($upper, 'GD SP 2')) {
                return $this->defaultWarehouseIdByGroup['GS2'] ?? null;
            }
            if (str_contains($upper, 'SPAREPART 3') || str_contains($upper, 'EX KPA') || str_contains($upper, 'EX-KPA') || str_contains($upper, 'ROTOR') || str_contains($upper, 'GD SP 3')) {
                return $this->defaultWarehouseIdByGroup['GS3'] ?? null;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $candidates
     */
    private function findCsv(string $directory, array $candidates): ?string
    {
        foreach ($candidates as $filename) {
            $path = $directory.DIRECTORY_SEPARATOR.$filename;
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * @return \Generator<int, array<string, string>>
     */
    private function streamCsvRows(string $filePath): \Generator
    {
        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            return;
        }

        try {
            $headers = null;
            while (($rawRow = fgetcsv($handle)) !== false) {
                if ($rawRow === [null] || $rawRow === []) {
                    continue;
                }

                if ($headers === null) {
                    $headers = array_map(static function (?string $h): string {
                        $clean = preg_replace('/^\xEF\xBB\xBF/', '', (string) $h) ?? (string) $h;

                        return Str::upper(trim($clean));
                    }, $rawRow);

                    continue;
                }

                $assoc = [];
                foreach ($headers as $idx => $headerName) {
                    if ($headerName === '') {
                        continue;
                    }
                    $assoc[$headerName] = isset($rawRow[$idx]) ? (string) $rawRow[$idx] : '';
                }

                yield $assoc;
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  array<string, string>  $row
     * @param  list<string>  $keys
     */
    private function pick(array $row, array $keys): ?string
    {
        foreach ($keys as $key) {
            $upper = Str::upper($key);
            if (array_key_exists($upper, $row) && trim($row[$upper]) !== '') {
                return $row[$upper];
            }
        }

        return null;
    }

    private function cleanString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || in_array(Str::upper($trimmed), ['#N/A', 'N/A', 'NULL', '-'], true)) {
            return null;
        }

        return $trimmed;
    }

    private function parseNumber(?string $value): float
    {
        $clean = $this->cleanString($value);
        if ($clean === null) {
            return 0.0;
        }

        $isAccountingNegative = preg_match('/^\(.*\)$/', $clean) === 1;
        $stripped = preg_replace('/[^\d.,\-]/', '', $clean) ?? '';
        if ($stripped === '' || $stripped === '-') {
            return 0.0;
        }

        // Tangani pemisah ribuan titik Indonesia vs koma desimal
        if (str_contains($stripped, ',') && str_contains($stripped, '.')) {
            if (strrpos($stripped, ',') > strrpos($stripped, '.')) {
                $stripped = str_replace('.', '', $stripped);
                $stripped = str_replace(',', '.', $stripped);
            } else {
                $stripped = str_replace(',', '', $stripped);
            }
        } elseif (str_contains($stripped, ',')) {
            if (preg_match('/^-?\d{1,3}(,\d{3})+$/', $stripped)) {
                $stripped = str_replace(',', '', $stripped);
            } else {
                $stripped = str_replace(',', '.', $stripped);
            }
        } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $stripped)) {
            $stripped = str_replace('.', '', $stripped);
        }

        if (! is_numeric($stripped)) {
            return 0.0;
        }

        $num = round((float) $stripped, 4);

        return $isAccountingNegative ? -abs($num) : $num;
    }

    private function parseDate(?string $value): ?Carbon
    {
        $clean = $this->cleanString($value);
        if ($clean === null) {
            return null;
        }

        foreach ([
            'd/m/Y H:i:s',
            'd/m/Y G:i:s',
            'd/m/Y H:i',
            'd/m/Y',
            'Y-m-d H:i:s',
            'Y-m-d',
            'm/d/Y H:i:s',
            'm/d/Y',
            'd.m.Y',
        ] as $format) {
            try {
                return Carbon::createFromFormat($format, $clean);
            } catch (\Throwable) {
                continue;
            }
        }

        try {
            return Carbon::parse($clean);
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseBool(?string $value): bool
    {
        $clean = Str::upper(trim((string) $value));

        return in_array($clean, ['TRUE', '1', 'YES', 'YA', 'OK', 'DONE', 'CHECKED'], true);
    }
}
