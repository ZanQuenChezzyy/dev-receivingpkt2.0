<?php

namespace App\Services;

use App\Models\SparepartIssue;
use App\Models\SparepartIssueItem;
use App\Models\SparepartLoanReceipt;
use App\Models\SparepartReceipt;
use App\Models\SparepartStock;
use App\Models\SparepartStockCard;
use App\Models\SparepartWarehouse;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use XMLReader;
use ZipArchive;

class SparepartR15ImportService
{
    private const CHUNK_SIZE = 500;

    /**
     * @var array<string, int>
     */
    private array $warehouseIdBySloc = [];

    /**
     * Menghapus seluruh data operasional & stok milik Unit Pergudangan Sparepart saja
     * (tidak menyentuh data Gudang Receiving maupun master 6 gudang `sparepart_warehouses`).
     *
     * @return array<string, int>
     */
    public function clearSparepartData(): array
    {
        return DB::transaction(static function (): array {
            $deleted = [
                'sparepart_issue_items' => SparepartIssueItem::query()->delete(),
                'sparepart_issues' => SparepartIssue::query()->delete(),
                'sparepart_stock_cards' => SparepartStockCard::query()->delete(),
                'sparepart_loan_receipts' => SparepartLoanReceipt::query()->delete(),
                'sparepart_receipts' => SparepartReceipt::query()->delete(),
                'sparepart_stocks' => SparepartStock::query()->delete(),
            ];

            return $deleted;
        });
    }

    /**
     * Mengimpor data stok SAP R15 (.xlsx atau .csv) khusus untuk Storage Location aktif di `sparepart_warehouses`
     * (3B01, 3B02, 3C01, 3H01, 3B04, 3C02). Baris 3P01 (Receiving), TEMP (Z*), dan SLoc lain diabaikan.
     *
     * @return array{
     *     total_rows: int,
     *     imported: int,
     *     skipped_receiving: int,
     *     skipped_temp: int,
     *     skipped_other: int,
     *     per_sloc: array<string, int>,
     *     deleted: array<string, int>
     * }
     */
    public function importFile(string $filePath, bool $resetBeforeImport = false): array
    {
        if (! is_file($filePath)) {
            throw new RuntimeException("File R15 tidak ditemukan: {$filePath}");
        }

        $this->loadWarehouseMaps();
        if ($this->warehouseIdBySloc === []) {
            throw new RuntimeException('Master gudang (sparepart_warehouses) masih kosong. Jalankan SparepartWarehouseSeeder terlebih dahulu.');
        }

        $deleted = $resetBeforeImport ? $this->clearSparepartData() : [];

        $totalRows = 0;
        $imported = 0;
        $skippedReceiving = 0;
        $skippedTemp = 0;
        $skippedOther = 0;
        $perSloc = array_fill_keys(array_keys($this->warehouseIdBySloc), 0);
        $buffer = [];
        $now = now()->toDateTimeString();

        $flush = function () use (&$buffer, &$imported): void {
            if ($buffer === []) {
                return;
            }

            $deduped = [];
            foreach ($buffer as $item) {
                $key = $item['sparepart_warehouse_id'].'|'.Str::upper($item['material_code_sap']);
                $deduped[$key] = $item;
            }

            $rows = array_values($deduped);
            SparepartStock::query()->upsert(
                $rows,
                ['sparepart_warehouse_id', 'material_code_sap'],
                [
                    'description',
                    'uom',
                    'qty_boh',
                    'bin_lokasi',
                    'sap_storage_label',
                    'mrp_type',
                    'abc_indicator',
                    'min_reorder_point',
                    'max_stock_level',
                    'moving_avg_price',
                    'last_issue_date',
                    'last_receipt_date',
                    'po_on_order_stock',
                    'pr_open_quantity',
                    'value_inventory',
                    'purchasing_group',
                    'mrp_controller',
                    'material_type',
                    'material_group',
                    'plant',
                    'lot_size',
                    'valuation_type',
                    'updated_at',
                ],
            );

            $imported += count($rows);
            $buffer = [];
        };

        $extension = Str::lower(pathinfo($filePath, PATHINFO_EXTENSION));
        $generator = $extension === 'xlsx'
            ? $this->streamXlsxRows($filePath)
            : $this->streamCsvRows($filePath);

        foreach ($generator as $row) {
            $totalRows++;

            $materialCode = $this->cleanString($this->pick($row, ['MATERIAL', 'MATERIAL_CODE_SAP', 'MATERIAL_CODE']));
            if ($materialCode === null) {
                $skippedOther++;

                continue;
            }

            $storageLabel = $this->cleanString($this->pick($row, ['STORAGE LOCATION', 'STORAGE_LOCATION', 'SLOC']));
            $slocCode = $this->extractSlocCode($storageLabel);

            if ($slocCode === null || ! isset($this->warehouseIdBySloc[$slocCode])) {
                if ($slocCode === '3P01' || ($storageLabel !== null && str_contains(Str::upper($storageLabel), 'RECEIVING'))) {
                    $skippedReceiving++;
                } elseif ($slocCode !== null && str_starts_with($slocCode, 'Z')) {
                    $skippedTemp++;
                } else {
                    $skippedOther++;
                }

                continue;
            }

            $warehouseId = $this->warehouseIdBySloc[$slocCode];
            $perSloc[$slocCode] = ($perSloc[$slocCode] ?? 0) + 1;

            $buffer[] = [
                'sparepart_warehouse_id' => $warehouseId,
                'material_code_sap' => mb_substr($materialCode, 0, 64),
                'description' => mb_substr($this->cleanString($this->pick($row, ['DESKRIPSI', 'DESCRIPTION'])) ?? $materialCode, 0, 500),
                'uom' => mb_substr($this->cleanString($this->pick($row, ['UOM', 'SATUAN'])) ?? 'EA', 0, 32),
                'qty_boh' => $this->parseNumber($this->pick($row, ['QTY ON HAND', 'QTY_ON_HAND', 'QTY_BOH', 'BOH'])),
                'qty_issued_total' => 0,
                'bin_lokasi' => $this->truncateNullable($this->cleanString($this->pick($row, ['BIN LOCATION', 'BIN_LOKASI', 'BIN'])), 120),
                'old_stock_no' => $this->truncateNullable($this->cleanString($this->pick($row, ['OLD STOCK NO', 'OLD_STOCK_NO'])), 120),
                'sap_storage_label' => $this->truncateNullable($storageLabel, 150),
                'mrp_type' => $this->truncateNullable($this->cleanString($this->pick($row, ['MRP TYPE', 'MRP_TYPE'])), 16),
                'abc_indicator' => $this->truncateNullable($this->cleanString($this->pick($row, ['ABC INDICATOR', 'ABC_INDICATOR'])), 8),
                'min_reorder_point' => $this->parseNullableNumber($this->pick($row, ['MIN (RE-ORDER POINT)', 'MIN_REORDER_POINT', 'MIN'])),
                'max_stock_level' => $this->parseNullableNumber($this->pick($row, ['MAX (MAX STOCK LVL)', 'MAX_STOCK_LEVEL', 'MAX'])),
                'moving_avg_price' => $this->parseNullableNumber($this->pick($row, ['MOVING AVRG PRICE', 'MOVING_AVG_PRICE', 'MAP']), 2),
                'last_issue_date' => $this->parseDate($this->pick($row, ['LAST ISSUE', 'LAST_ISSUE_DATE'])),
                'last_receipt_date' => $this->parseDate($this->pick($row, ['LAST RECEIPT', 'LAST_RECEIPT_DATE'])),
                'po_on_order_stock' => $this->parseNullableNumber($this->pick($row, ['PO ON ORDER STOCK', 'PO_ON_ORDER_STOCK'])),
                'pr_open_quantity' => $this->parseNullableNumber($this->pick($row, ['PR OPEN QUANTITY', 'PR_OPEN_QUANTITY'])),
                'value_inventory' => $this->parseNullableNumber($this->pick($row, ['VALUE INVENTORY', 'VALUE_INVENTORY']), 2),
                'purchasing_group' => $this->truncateNullable($this->cleanString($this->pick($row, ['PURCH. GROUP', 'PURCH GROUP', 'PURCHASING_GROUP'])), 16),
                'mrp_controller' => $this->truncateNullable($this->cleanString($this->pick($row, ['MRP CONTROLLER', 'MRP_CONTROLLER'])), 16),
                'material_type' => $this->truncateNullable($this->cleanString($this->pick($row, ['MAT. TYPE', 'MAT TYPE', 'MATERIAL_TYPE', 'MTART'])), 16),
                'material_group' => $this->truncateNullable($this->cleanString($this->pick($row, ['MATERIAL GROUP', 'MATERIAL_GROUP'])), 32),
                'plant' => $this->truncateNullable($this->cleanString($this->pick($row, ['PLANT'])), 120),
                'lot_size' => $this->truncateNullable($this->cleanString($this->pick($row, ['LOT SIZE', 'LOT_SIZE'])), 16),
                'valuation_type' => $this->truncateNullable($this->cleanString($this->pick($row, ['VAL. TYPE', 'VAL TYPE', 'VALUATION_TYPE'])), 32),
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($buffer) >= self::CHUNK_SIZE) {
                $flush();
            }
        }

        $flush();

        return [
            'total_rows' => $totalRows,
            'imported' => $imported,
            'skipped_receiving' => $skippedReceiving,
            'skipped_temp' => $skippedTemp,
            'skipped_other' => $skippedOther,
            'per_sloc' => $perSloc,
            'deleted' => $deleted,
        ];
    }

    private function loadWarehouseMaps(): void
    {
        $this->warehouseIdBySloc = [];
        $warehouses = SparepartWarehouse::query()->orderBy('storage_location')->get();
        foreach ($warehouses as $warehouse) {
            $sloc = Str::upper(trim($warehouse->storage_location));
            $this->warehouseIdBySloc[$sloc] = $warehouse->id;
        }
    }

    private function extractSlocCode(?string $storageLabel): ?string
    {
        if ($storageLabel === null) {
            return null;
        }

        $upper = Str::upper(trim($storageLabel));
        if (preg_match('/^([A-Z0-9]{4})\b/', $upper, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Streaming reader XLSX berbasis ZipArchive + XMLReader (hemat memori untuk 125.000+ baris).
     *
     * @return \Generator<int, array<string, string>>
     */
    private function streamXlsxRows(string $filePath): \Generator
    {
        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException("Gagal membuka arsip XLSX: {$filePath}");
        }

        $sheetPath = $this->resolveFirstWorksheetPath($zip);
        $sharedStrings = $this->readSharedStrings($zip);

        $stream = $zip->getStream($sheetPath);
        if ($stream === false) {
            $zip->close();
            throw new RuntimeException("Worksheet tidak ditemukan di XLSX: {$sheetPath}");
        }

        $tmpSheet = tempnam(sys_get_temp_dir(), 'r15_sh_');
        if ($tmpSheet === false) {
            fclose($stream);
            $zip->close();
            throw new RuntimeException('Gagal membuat berkas sementara untuk pembacaan worksheet XLSX.');
        }

        try {
            file_put_contents($tmpSheet, $stream);
            fclose($stream);
            $zip->close();

            $reader = new XMLReader;
            $reader->open($tmpSheet);

            $headers = null;
            $inRow = false;
            $curRow = [];
            $curCol = 0;
            $curType = '';
            $inVal = false;
            $valBuf = '';

            try {
                while ($reader->read()) {
                    if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'row') {
                        $inRow = true;
                        $curRow = [];
                    } elseif ($inRow && $reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'c') {
                        $curCol = $this->colRefToIndex((string) $reader->getAttribute('r'));
                        $curType = (string) $reader->getAttribute('t');
                        $valBuf = '';
                    } elseif ($inRow && $reader->nodeType === XMLReader::ELEMENT && ($reader->localName === 'v' || $reader->localName === 't')) {
                        $inVal = true;
                        $valBuf = '';
                    } elseif ($inVal && in_array($reader->nodeType, [XMLReader::TEXT, XMLReader::SIGNIFICANT_WHITESPACE, XMLReader::CDATA], true)) {
                        $valBuf .= $reader->value;
                    } elseif ($inVal && $reader->nodeType === XMLReader::END_ELEMENT && ($reader->localName === 'v' || $reader->localName === 't')) {
                        $inVal = false;
                        $curRow[$curCol] = $curType === 's'
                            ? ($sharedStrings[(int) $valBuf] ?? '')
                            : $valBuf;
                    } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'row') {
                        $inRow = false;
                        if ($curRow === []) {
                            continue;
                        }

                        if ($headers === null) {
                            $headers = [];
                            $maxCol = max(array_keys($curRow));
                            for ($i = 0; $i <= $maxCol; $i++) {
                                $rawHeader = (string) ($curRow[$i] ?? '');
                                $cleanHeader = preg_replace('/^\xEF\xBB\xBF/', '', $rawHeader) ?? $rawHeader;
                                $headers[$i] = Str::upper(trim($cleanHeader));
                            }

                            continue;
                        }

                        $assoc = [];
                        foreach ($headers as $idx => $headerName) {
                            if ($headerName === '') {
                                continue;
                            }
                            $assoc[$headerName] = (string) ($curRow[$idx] ?? '');
                        }

                        yield $assoc;
                    }
                }
            } finally {
                $reader->close();
            }
        } finally {
            @unlink($tmpSheet);
        }
    }

    private function resolveFirstWorksheetPath(ZipArchive $zip): string
    {
        $wbContent = $zip->getFromName('xl/workbook.xml');
        $relsContent = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($wbContent !== false && $relsContent !== false) {
            $wbXml = @simplexml_load_string($wbContent);
            $relsXml = @simplexml_load_string($relsContent);
            if ($wbXml !== false && $relsXml !== false && isset($wbXml->sheets->sheet[0])) {
                $relMap = [];
                foreach ($relsXml->Relationship as $rel) {
                    $relMap[(string) $rel['Id']] = (string) $rel['Target'];
                }

                $firstSheet = $wbXml->sheets->sheet[0];
                $rId = (string) $firstSheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                if (isset($relMap[$rId])) {
                    $target = ltrim($relMap[$rId], '/');

                    return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    /**
     * @return list<string>
     */
    private function readSharedStrings(ZipArchive $zip): array
    {
        $stream = $zip->getStream('xl/sharedStrings.xml');
        if ($stream === false) {
            return [];
        }

        $tmp = tempnam(sys_get_temp_dir(), 'r15_ss_');
        if ($tmp === false) {
            fclose($stream);

            return [];
        }

        $strings = [];
        try {
            file_put_contents($tmp, $stream);
            fclose($stream);

            $reader = new XMLReader;
            $reader->open($tmp);
            $inSi = false;
            $inT = false;
            $buffer = '';

            try {
                while ($reader->read()) {
                    if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'si') {
                        $inSi = true;
                        $buffer = '';
                    } elseif ($inSi && $reader->nodeType === XMLReader::ELEMENT && $reader->localName === 't') {
                        $inT = true;
                    } elseif ($inT && in_array($reader->nodeType, [XMLReader::TEXT, XMLReader::SIGNIFICANT_WHITESPACE, XMLReader::CDATA], true)) {
                        $buffer .= $reader->value;
                    } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 't') {
                        $inT = false;
                    } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'si') {
                        $strings[] = $buffer;
                        $inSi = false;
                    }
                }
            } finally {
                $reader->close();
            }
        } finally {
            @unlink($tmp);
        }

        return $strings;
    }

    private function colRefToIndex(string $cellRef): int
    {
        if (preg_match('/^([A-Z]+)/', Str::upper($cellRef), $matches) !== 1) {
            return 0;
        }

        $letters = $matches[1];
        $index = 0;
        $length = strlen($letters);
        for ($i = 0; $i < $length; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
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
                    $headers = array_map(static function (?string $header): string {
                        $clean = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header) ?? (string) $header;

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

    private function truncateNullable(?string $value, int $maxLength): ?string
    {
        if ($value === null) {
            return null;
        }

        return mb_substr($value, 0, $maxLength);
    }

    private function parseNullableNumber(?string $value, int $precision = 4): ?float
    {
        if ($this->cleanString($value) === null) {
            return null;
        }

        return $this->parseNumber($value, $precision);
    }

    private function parseNumber(?string $value, int $precision = 4): float
    {
        $clean = $this->cleanString($value);
        if ($clean === null) {
            return 0.0;
        }

        $isAccountingNegative = preg_match('/^\(.*\)$/', $clean) === 1;
        $stripped = preg_replace('/[^\d.,\-E+e]/', '', $clean) ?? '';
        if ($stripped === '' || $stripped === '-') {
            return 0.0;
        }

        // Tangani angka ilmiah dari Excel XML terlebih dahulu (mis. 1.23E+05)
        if (is_numeric($stripped) && ! str_contains($stripped, ',')) {
            $num = round((float) $stripped, $precision);

            return $isAccountingNegative ? -abs($num) : $num;
        }

        // Format SAP/Indonesia (mis. "3.080,000" atau "0,000") vs internasional ("3,080.00")
        if (str_contains($stripped, ',') && str_contains($stripped, '.')) {
            if (strrpos($stripped, ',') > strrpos($stripped, '.')) {
                $stripped = str_replace('.', '', $stripped);
                $stripped = str_replace(',', '.', $stripped);
            } else {
                $stripped = str_replace(',', '', $stripped);
            }
        } elseif (str_contains($stripped, ',')) {
            if (preg_match('/^-?\d{1,3}(,\d{3})+$/', $stripped) === 1) {
                $stripped = str_replace(',', '', $stripped);
            } else {
                $stripped = str_replace(',', '.', $stripped);
            }
        } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $stripped) === 1) {
            $stripped = str_replace('.', '', $stripped);
        }

        if (! is_numeric($stripped)) {
            return 0.0;
        }

        $num = round((float) $stripped, $precision);

        return $isAccountingNegative ? -abs($num) : $num;
    }

    private function parseDate(?string $value): ?string
    {
        $clean = $this->cleanString($value);
        if ($clean === null || $clean === '0' || $clean === '0.0') {
            return null;
        }

        // Excel serial date (contoh: 46363 -> 2026-12-07)
        if (is_numeric($clean)) {
            $serial = (float) $clean;
            if ($serial > 1000 && $serial < 100000) {
                return Carbon::create(1899, 12, 30, 0, 0, 0, 'UTC')
                    ->addDays((int) floor($serial))
                    ->toDateString();
            }

            return null;
        }

        foreach (['d.m.Y', 'd/m/Y', 'Y-m-d', 'm/d/Y', 'd-m-Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, $clean)->toDateString();
            } catch (\Throwable) {
                continue;
            }
        }

        try {
            return Carbon::parse($clean)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
