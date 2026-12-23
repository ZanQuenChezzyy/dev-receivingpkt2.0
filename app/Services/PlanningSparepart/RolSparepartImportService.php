<?php

namespace App\Services\PlanningSparepart;

use App\Models\SpPlanAssetNumber;
use App\Models\SpPlanMmmRequest;
use App\Models\SpPlanPicProgress;
use App\Models\SpPlanRolItem;
use App\Models\SpPlanRolPeriod;
use App\Models\SpPlanRotorEvaluation;
use App\Models\SpPlanScpFund;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class RolSparepartImportService
{
    /** @var array<string, int> */
    private const MONTH_MAP = [
        'JANUARI' => 1, 'JANUARY' => 1, 'JAN' => 1,
        'FEBRUARI' => 2, 'FEBRUARY' => 2, 'FEB' => 2,
        'MARET' => 3, 'MARCH' => 3, 'MAR' => 3,
        'APRIL' => 4, 'APR' => 4,
        'MEI' => 5, 'MAY' => 5,
        'JUNI' => 6, 'JUNE' => 6, 'JUN' => 6,
        'JULI' => 7, 'JULY' => 7, 'JUL' => 7,
        'AGUSTUS' => 8, 'AUGUST' => 8, 'AGU' => 8, 'AUG' => 8,
        'SEPTEMBER' => 9, 'SEP' => 9,
        'OKTOBER' => 10, 'OCTOBER' => 10, 'OKT' => 10, 'OCT' => 10,
        'NOVEMBER' => 11, 'NOV' => 11,
        'DESEMBER' => 12, 'DECEMBER' => 12, 'DES' => 12, 'DEC' => 12,
    ];

    /**
     * Mengimpor workbook ROL Sparepart secara penuh (snapshot ROL, MMM, Laporan Progress, ROTOR, dan D NO. ASSET).
     *
     * @return array{
     *     periods: int,
     *     rol_items: int,
     *     mmm_requests: int,
     *     pic_progresses: int,
     *     rotor_rows: int,
     *     asset_rows: int,
     *     fund_rows: int
     * }
     */
    public function import(string $path, ?int $uploadedBy = null): array
    {
        $reader = new NativeXlsxReader($path);
        $sheetNames = $reader->sheetNames();

        $summary = [
            'periods' => 0,
            'rol_items' => 0,
            'mmm_requests' => 0,
            'pic_progresses' => 0,
            'rotor_rows' => 0,
            'asset_rows' => 0,
            'fund_rows' => 0,
        ];

        $periodByDate = [];
        $newestPeriod = null;

        DB::transaction(function () use ($reader, $sheetNames, $uploadedBy, &$summary, &$periodByDate, &$newestPeriod): void {
            // 1. Sheet snapshot tanggal ROL (mis. "23 NOVEMBER 2026", "16 NOVEMBER 2026")
            foreach ($sheetNames as $name) {
                $snapshotDate = $this->parseIndonesianSheetDate($name);
                if ($snapshotDate === null) {
                    continue;
                }

                $sheet = $reader->readSheet($name);
                $rows = $sheet['rows'];
                if ($rows === []) {
                    continue;
                }

                $period = SpPlanRolPeriod::query()->updateOrCreate(
                    ['name' => strtoupper(trim($name))],
                    [
                        'snapshot_date' => $snapshotDate->format('Y-m-d'),
                        'uploaded_by' => $uploadedBy,
                    ],
                );

                SpPlanRolItem::query()->where('period_id', $period->id)->delete();

                $now = now();
                $batch = [];
                $count = 0;

                foreach ($rows as $rowIndex => $cells) {
                    if ($rowIndex < 3) {
                        continue;
                    }

                    $matCode = NativeXlsxReader::cleanString($cells['A'] ?? null);
                    if ($matCode === null) {
                        continue;
                    }

                    $prioRaw = NativeXlsxReader::parseNumber($cells['N'] ?? null);
                    $critRaw = strtoupper((string) NativeXlsxReader::cleanString($cells['O'] ?? null));
                    $createdPr = NativeXlsxReader::cleanString($cells['AC'] ?? null);

                    $batch[] = [
                        'period_id' => $period->id,
                        'material_code' => $matCode,
                        'description' => NativeXlsxReader::cleanString($cells['B'] ?? null),
                        'mvt_type' => strtoupper((string) NativeXlsxReader::cleanString($cells['C'] ?? null)) ?: null,
                        'boh' => NativeXlsxReader::parseNumber($cells['D'] ?? null),
                        'uom' => NativeXlsxReader::cleanString($cells['E'] ?? null),
                        'min_stock' => NativeXlsxReader::parseNumber($cells['F'] ?? null),
                        'rop' => NativeXlsxReader::parseNumber($cells['G'] ?? null),
                        'roq' => NativeXlsxReader::parseNumber($cells['H'] ?? null),
                        'max_stock' => NativeXlsxReader::parseNumber($cells['I'] ?? null),
                        'mrp_type' => strtoupper((string) NativeXlsxReader::cleanString($cells['J'] ?? null)) ?: null,
                        'abc_indicator' => strtoupper((string) NativeXlsxReader::cleanString($cells['K'] ?? null)) ?: null,
                        'purchasing_group' => strtoupper((string) NativeXlsxReader::cleanString($cells['L'] ?? null)) ?: null,
                        'material_group' => NativeXlsxReader::cleanString($cells['M'] ?? null),
                        'priority' => $prioRaw > 0 ? (int) round($prioRaw) : null,
                        'is_critical' => in_array($critRaw, ['YES', 'YA', 'Y', '1', 'TRUE'], true),
                        'eca_status' => $this->normalizeEcaStatus(NativeXlsxReader::cleanString($cells['P'] ?? null)),
                        'boo1_pr' => NativeXlsxReader::parseNumber($cells['Q'] ?? null),
                        'boo2_po' => NativeXlsxReader::parseNumber($cells['R'] ?? null),
                        'qty_mmm' => NativeXlsxReader::parseNumber($cells['S'] ?? null),
                        'qty_order_ror' => NativeXlsxReader::parseNumber($cells['T'] ?? null),
                        'qty_order_combined' => NativeXlsxReader::parseNumber($cells['U'] ?? null),
                        'draft_pr' => NativeXlsxReader::cleanString($cells['V'] ?? null),
                        'pr_date' => NativeXlsxReader::parseDate($cells['W'] ?? null),
                        'last_po' => NativeXlsxReader::cleanString($cells['X'] ?? null),
                        'last_po_price' => NativeXlsxReader::cleanString($cells['Y'] ?? null) !== null
                            ? NativeXlsxReader::parseNumber($cells['Y'] ?? null)
                            : null,
                        'last_po_vendor' => NativeXlsxReader::cleanString($cells['Z'] ?? null),
                        'currency' => strtoupper((string) NativeXlsxReader::cleanString($cells['AA'] ?? null)) ?: null,
                        'rol_priority_label' => NativeXlsxReader::cleanString($cells['AB'] ?? null),
                        'created_pr_number' => $createdPr,
                        'created_pr_at' => $createdPr !== null ? $snapshotDate->format('Y-m-d') : null,
                        'pic_name' => strtoupper((string) NativeXlsxReader::cleanString($cells['AD'] ?? null)) ?: null,
                        'asset_note' => NativeXlsxReader::cleanString($cells['AE'] ?? null),
                        'rotor_note' => NativeXlsxReader::cleanString($cells['AF'] ?? null),
                        'remarks' => NativeXlsxReader::cleanString($cells['AG'] ?? null),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $count++;

                    if (count($batch) >= 500) {
                        DB::table('sp_plan_rol_items')->insert($batch);
                        $batch = [];
                    }
                }

                if ($batch !== []) {
                    DB::table('sp_plan_rol_items')->insert($batch);
                }

                $period->forceFill(['total_rol_count' => $count])->save();
                $periodByDate[$snapshotDate->format('Y-m-d')] = $period;

                if ($newestPeriod === null || $snapshotDate->greaterThan($newestPeriod['date'])) {
                    $newestPeriod = ['date' => $snapshotDate, 'period' => $period];
                }

                $summary['periods']++;
                $summary['rol_items'] += $count;
            }

            if ($newestPeriod !== null) {
                SpPlanRolPeriod::query()->update(['is_active' => false]);
                $newestPeriod['period']->forceFill(['is_active' => true])->save();
            }

            // 2. Sheet MMM (ddmmyyyy)
            foreach ($sheetNames as $name) {
                if (preg_match('/^MMM\s*\(\s*(\d{2})(\d{2})(\d{4})\s*\)/i', trim($name), $matches) !== 1) {
                    continue;
                }

                $dateKey = sprintf('%04d-%02d-%02d', (int) $matches[3], (int) $matches[2], (int) $matches[1]);
                $period = $periodByDate[$dateKey] ?? $newestPeriod['period'] ?? null;
                if (! $period instanceof SpPlanRolPeriod) {
                    continue;
                }

                $sheet = $reader->readSheet($name);
                SpPlanMmmRequest::query()->where('period_id', $period->id)->delete();

                $now = now();
                $batch = [];
                $count = 0;

                foreach ($sheet['rows'] as $rowIndex => $cells) {
                    if ($rowIndex < 2) {
                        continue;
                    }

                    $matCode = NativeXlsxReader::cleanString($cells['B'] ?? null);
                    if ($matCode === null) {
                        continue;
                    }

                    $rowNo = NativeXlsxReader::parseNumber($cells['A'] ?? null);

                    $batch[] = [
                        'period_id' => $period->id,
                        'row_no' => $rowNo > 0 ? (int) round($rowNo) : null,
                        'material_code' => $matCode,
                        'description' => NativeXlsxReader::cleanString($cells['C'] ?? null),
                        'purchasing_group' => strtoupper((string) NativeXlsxReader::cleanString($cells['D'] ?? null)) ?: null,
                        'material_group' => NativeXlsxReader::cleanString($cells['E'] ?? null),
                        'requirement_qty' => NativeXlsxReader::parseNumber($cells['F'] ?? null),
                        'uom' => NativeXlsxReader::cleanString($cells['G'] ?? null),
                        'plant_name' => NativeXlsxReader::cleanString($cells['H'] ?? null),
                        'wo_number' => NativeXlsxReader::cleanString($cells['I'] ?? null),
                        'validity_status' => NativeXlsxReader::cleanString($cells['J'] ?? null),
                        'priority' => strtoupper((string) NativeXlsxReader::cleanString($cells['K'] ?? null)) ?: null,
                        'pr_po_number' => NativeXlsxReader::cleanString($cells['L'] ?? null),
                        'pic_name' => strtoupper((string) NativeXlsxReader::cleanString($cells['M'] ?? null)) ?: null,
                        'remarks' => NativeXlsxReader::cleanString($cells['N'] ?? null),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $count++;

                    if (count($batch) >= 500) {
                        DB::table('sp_plan_mmm_requests')->insert($batch);
                        $batch = [];
                    }
                }

                if ($batch !== []) {
                    DB::table('sp_plan_mmm_requests')->insert($batch);
                }

                $summary['mmm_requests'] += $count;
            }

            // 3. Sheet LAPORAN PROGRESS (blok mingguan per PIC)
            $progressSheetName = $this->findSheetByPrefix($sheetNames, 'LAPORAN PROGRESS');
            if ($progressSheetName !== null) {
                $summary['pic_progresses'] = $this->importLaporanProgress(
                    $reader->readSheet($progressSheetName),
                    $periodByDate,
                );
            }

            // 4. Sheet ROTOR
            $rotorSheetName = $this->findSheetByPrefix($sheetNames, 'ROTOR');
            if ($rotorSheetName !== null) {
                $summary['rotor_rows'] = $this->importRotor($reader->readSheet($rotorSheetName));
            }

            // 5. Sheet D NO. ASSET
            $assetSheetName = $this->findSheetByPrefix($sheetNames, 'D NO. ASSET');
            if ($assetSheetName !== null) {
                [$fundCount, $assetCount] = $this->importAssetNumbers($reader->readSheet($assetSheetName));
                $summary['fund_rows'] = $fundCount;
                $summary['asset_rows'] = $assetCount;
            }
        });

        return $summary;
    }

    /**
     * @param  array{rows: array<int, array<string, string>>, merges: list<array{startCol: string, startRow: int, endCol: string, endRow: int}>}  $sheet
     * @param  array<string, SpPlanRolPeriod>  $periodByDate
     */
    private function importLaporanProgress(array $sheet, array $periodByDate): int
    {
        $rows = $sheet['rows'];
        $headerRow1 = $rows[1] ?? [];
        $headerRow2 = $rows[2] ?? [];

        if ($headerRow1 === [] || $headerRow2 === []) {
            return 0;
        }

        // Identifikasi batas kolom tiap blok "Periode dd/mm/yy"
        $blocks = [];
        $sortedCols = array_keys($headerRow1);
        usort($sortedCols, fn (string $a, string $b): int => NativeXlsxReader::colLetterToIndex($a) <=> NativeXlsxReader::colLetterToIndex($b));

        foreach ($sortedCols as $col) {
            $label = trim($headerRow1[$col] ?? '');
            if (stripos($label, 'Periode') === false) {
                continue;
            }

            $blocks[] = [
                'label' => $label,
                'startIdx' => NativeXlsxReader::colLetterToIndex($col),
                'endIdx' => 999,
            ];
        }

        for ($i = 0; $i < count($blocks) - 1; $i++) {
            $blocks[$i]['endIdx'] = $blocks[$i + 1]['startIdx'] - 1;
        }

        if ($blocks === []) {
            return 0;
        }

        $maxHeaderColIdx = 0;
        foreach (array_keys($headerRow2) as $col) {
            $maxHeaderColIdx = max($maxHeaderColIdx, NativeXlsxReader::colLetterToIndex($col));
        }
        $blocks[count($blocks) - 1]['endIdx'] = $maxHeaderColIdx;

        $count = 0;
        foreach ($blocks as $block) {
            $periodDate = null;
            if (preg_match('/(\d{2})\/(\d{2})\/(\d{2,4})/', $block['label'], $m) === 1) {
                $year = strlen($m[3]) === 2 ? 2000 + (int) $m[3] : (int) $m[3];
                $periodDate = CarbonImmutable::create($year, (int) $m[2], (int) $m[1])->format('Y-m-d');
            }

            $periodId = $periodDate !== null && isset($periodByDate[$periodDate])
                ? $periodByDate[$periodDate]->id
                : null;

            $colMap = [];
            $targetRutin = 25;
            $targetTaP4 = 0;

            for ($idx = $block['startIdx']; $idx <= $block['endIdx']; $idx++) {
                $col = NativeXlsxReader::colIndexToLetter($idx);
                $sub = strtoupper(trim(preg_replace('/\s+/', ' ', $headerRow2[$col] ?? '') ?? ''));
                if ($sub === '') {
                    continue;
                }

                if (str_contains($sub, 'RUTIN')) {
                    $colMap['realisasi_rutin'] = $col;
                    if (preg_match('/TARGET\s*(\d+)/', $sub, $tm) === 1) {
                        $targetRutin = (int) $tm[1];
                    }
                } elseif (str_contains($sub, 'PR TA P4')) {
                    $colMap['realisasi_ta_p4'] = $col;
                    if (preg_match('/TARGET\s*(\d+)/', $sub, $tm) === 1) {
                        $targetTaP4 = (int) $tm[1];
                    }
                } elseif (str_contains($sub, 'TOTAL REALISASI')) {
                    $colMap['total_realisasi'] = $col;
                } elseif (str_contains($sub, 'REALISASI')) {
                    $colMap['realisasi_rutin'] = $col;
                } elseif (str_contains($sub, 'TARGET AKUMULASI')) {
                    $colMap['target_akumulasi'] = $col;
                } elseif (str_contains($sub, 'KEKURANGAN')) {
                    $colMap['kekurangan_akhir'] = $col;
                }
            }

            $firstCol = NativeXlsxReader::colIndexToLetter($block['startIdx']);
            $totalRolSnapshot = (int) round(NativeXlsxReader::parseNumber($rows[9][$firstCol] ?? null));
            $sisaRolSnapshot = (int) round(NativeXlsxReader::parseNumber($rows[10][$firstCol] ?? null));

            // Jika kolom Total ROL ada di kolom "Total Realisasi" / kolom blok
            if ($totalRolSnapshot === 0) {
                for ($idx = $block['startIdx']; $idx <= $block['endIdx']; $idx++) {
                    $col = NativeXlsxReader::colIndexToLetter($idx);
                    $val = (int) round(NativeXlsxReader::parseNumber($rows[9][$col] ?? null));
                    if ($val > 0) {
                        $totalRolSnapshot = $val;
                        $sisaRolSnapshot = (int) round(NativeXlsxReader::parseNumber($rows[10][$col] ?? null));
                        break;
                    }
                }
            }

            foreach ($rows as $rowIndex => $cells) {
                if ($rowIndex < 3 || $rowIndex > 7) {
                    continue;
                }

                $picName = strtoupper((string) NativeXlsxReader::cleanString($cells['A'] ?? null));
                if ($picName === '' || $picName === 'TOTAL') {
                    continue;
                }

                $realisasiRutin = (int) round(NativeXlsxReader::parseNumber($cells[$colMap['realisasi_rutin'] ?? ''] ?? null));
                $realisasiTaP4 = (int) round(NativeXlsxReader::parseNumber($cells[$colMap['realisasi_ta_p4'] ?? ''] ?? null));
                $totalRealisasi = isset($colMap['total_realisasi'])
                    ? (int) round(NativeXlsxReader::parseNumber($cells[$colMap['total_realisasi']] ?? null))
                    : ($realisasiRutin + $realisasiTaP4);

                if ($totalRealisasi === 0 && ($realisasiRutin + $realisasiTaP4) > 0) {
                    $totalRealisasi = $realisasiRutin + $realisasiTaP4;
                }

                $targetAkumulasi = (int) round(NativeXlsxReader::parseNumber($cells[$colMap['target_akumulasi'] ?? ''] ?? null));
                $kekuranganAkhir = isset($colMap['kekurangan_akhir'])
                    ? (int) round(NativeXlsxReader::parseNumber($cells[$colMap['kekurangan_akhir']] ?? null))
                    : max(0, $targetAkumulasi - $totalRealisasi);

                SpPlanPicProgress::query()->updateOrCreate(
                    [
                        'period_label' => $block['label'],
                        'pic_name' => $picName,
                    ],
                    [
                        'period_id' => $periodId,
                        'period_date' => $periodDate,
                        'target_rutin' => $targetRutin,
                        'realisasi_rutin' => $realisasiRutin,
                        'target_ta_p4' => $targetTaP4,
                        'realisasi_ta_p4' => $realisasiTaP4,
                        'total_realisasi' => $totalRealisasi,
                        'target_akumulasi' => $targetAkumulasi,
                        'kekurangan_akhir' => max(0, $kekuranganAkhir),
                        'total_rol_snapshot' => $totalRolSnapshot,
                        'sisa_rol' => $sisaRolSnapshot,
                    ],
                );
                $count++;
            }
        }

        return $count;
    }

    /**
     * @param  array{rows: array<int, array<string, string>>, merges: list<array{startCol: string, startRow: int, endCol: string, endRow: int}>}  $sheet
     */
    private function importRotor(array $sheet): int
    {
        $rows = $sheet['rows'];
        $updatedLabel = NativeXlsxReader::cleanString($rows[1]['A'] ?? null);

        SpPlanRotorEvaluation::query()->delete();

        $now = now();
        $batch = [];
        $count = 0;

        foreach ($rows as $rowIndex => $cells) {
            if ($rowIndex < 3) {
                continue;
            }

            $matCode = NativeXlsxReader::cleanString($cells['B'] ?? null);
            if ($matCode === null) {
                continue;
            }

            $rowNo = NativeXlsxReader::parseNumber($cells['A'] ?? null);

            $batch[] = [
                'row_no' => $rowNo > 0 ? (int) round($rowNo) : null,
                'material_code' => $matCode,
                'description' => NativeXlsxReader::cleanString($cells['C'] ?? null),
                'boh' => NativeXlsxReader::parseNumber($cells['D'] ?? null),
                'uom' => NativeXlsxReader::cleanString($cells['E'] ?? null),
                'rop' => NativeXlsxReader::parseNumber($cells['F'] ?? null),
                'max_stock' => NativeXlsxReader::parseNumber($cells['G'] ?? null),
                'mrp_type' => strtoupper((string) NativeXlsxReader::cleanString($cells['H'] ?? null)) ?: null,
                'abc_indicator' => strtoupper((string) NativeXlsxReader::cleanString($cells['I'] ?? null)) ?: null,
                'purchasing_group' => strtoupper((string) NativeXlsxReader::cleanString($cells['J'] ?? null)) ?: null,
                'recommendation_note' => NativeXlsxReader::cleanString($cells['K'] ?? null),
                'additional_note' => NativeXlsxReader::cleanString($cells['L'] ?? null),
                'user_confirmation' => NativeXlsxReader::cleanString($cells['M'] ?? null),
                'conclusion' => strtoupper((string) NativeXlsxReader::cleanString($cells['N'] ?? null)) ?: null,
                'letter_number' => NativeXlsxReader::cleanString($cells['O'] ?? null),
                'source_updated_label' => $updatedLabel,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $count++;

            if (count($batch) >= 500) {
                DB::table('sp_plan_rotor_evaluations')->insert($batch);
                $batch = [];
            }
        }

        if ($batch !== []) {
            DB::table('sp_plan_rotor_evaluations')->insert($batch);
        }

        return $count;
    }

    /**
     * @param  array{rows: array<int, array<string, string>>, merges: list<array{startCol: string, startRow: int, endCol: string, endRow: int}>}  $sheet
     * @return array{0: int, 1: int}
     */
    private function importAssetNumbers(array $sheet): array
    {
        $rows = $sheet['rows'];
        $fundCount = 0;

        for ($r = 2; $r <= 8; $r++) {
            $plant = NativeXlsxReader::cleanString($rows[$r]['A'] ?? null);
            $fund = NativeXlsxReader::cleanString($rows[$r]['B'] ?? null);
            if ($plant === null || $fund === null || str_contains(strtoupper($plant), 'CARA CEK')) {
                continue;
            }

            SpPlanScpFund::query()->updateOrCreate(
                ['plant_label' => $plant],
                ['fund_number' => $fund, 'is_active' => true],
            );
            $fundCount++;
        }

        SpPlanAssetNumber::query()->delete();

        $now = now();
        $batch = [];
        $assetCount = 0;

        foreach ($rows as $rowIndex => $cells) {
            if ($rowIndex < 11) {
                continue;
            }

            $matCode = NativeXlsxReader::cleanString($cells['A'] ?? null);
            if ($matCode === null) {
                continue;
            }

            $assetNumber = NativeXlsxReader::cleanString($cells['G'] ?? null);
            $usedAsset = NativeXlsxReader::cleanString($cells['H'] ?? null);
            $createdPr = NativeXlsxReader::cleanString($cells['I'] ?? null);
            $statusNote = NativeXlsxReader::cleanString($cells['K'] ?? null);

            $isUsed = $usedAsset !== null
                || ($createdPr !== null && ! str_contains(strtoupper((string) $statusNote), 'BELUM'));

            $batch[] = [
                'material_code' => $matCode,
                'description' => NativeXlsxReader::cleanString($cells['B'] ?? null),
                'dof_letter_number' => NativeXlsxReader::cleanString($cells['C'] ?? null),
                'mrp_type' => strtoupper((string) NativeXlsxReader::cleanString($cells['D'] ?? null)) ?: null,
                'abc_indicator' => strtoupper((string) NativeXlsxReader::cleanString($cells['E'] ?? null)) ?: null,
                'purchasing_group' => strtoupper((string) NativeXlsxReader::cleanString($cells['F'] ?? null)) ?: null,
                'asset_number' => $assetNumber,
                'used_asset_number' => $usedAsset,
                'created_pr_number' => $createdPr,
                'pic_name' => strtoupper((string) NativeXlsxReader::cleanString($cells['J'] ?? null)) ?: null,
                'status_note' => $statusNote,
                'is_used' => $isUsed,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $assetCount++;

            if (count($batch) >= 500) {
                DB::table('sp_plan_asset_numbers')->insert($batch);
                $batch = [];
            }
        }

        if ($batch !== []) {
            DB::table('sp_plan_asset_numbers')->insert($batch);
        }

        return [$fundCount, $assetCount];
    }

    private function parseIndonesianSheetDate(string $sheetName): ?CarbonImmutable
    {
        if (preg_match('/^\s*(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})\s*$/', $sheetName, $matches) !== 1) {
            return null;
        }

        $month = self::MONTH_MAP[strtoupper($matches[2])] ?? null;
        if ($month === null) {
            return null;
        }

        return CarbonImmutable::create((int) $matches[3], $month, (int) $matches[1]);
    }

    /**
     * @param  list<string>  $sheetNames
     */
    private function findSheetByPrefix(array $sheetNames, string $prefix): ?string
    {
        foreach ($sheetNames as $name) {
            if (stripos(trim($name), $prefix) === 0) {
                return $name;
            }
        }

        return null;
    }

    private function normalizeEcaStatus(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        return match (strtoupper($raw)) {
            'HIGH' => 'High',
            'MEDIUM' => 'Medium',
            'LOW' => 'Low',
            default => $raw,
        };
    }
}
