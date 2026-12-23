<?php

namespace App\Services\PlanningSparepart;

use App\Models\SpPlanInvestmentItem;
use Illuminate\Support\Facades\DB;

class InvestmentMonitorImportService
{
    /**
     * Mengimpor sheet "Detail Rutin" dari file Monitoring Investasi Rutin (menangani merged cell multi-MR/SR/PR/PO).
     *
     * @return array{items: int, lines: int, total_rkap: float, total_realization: float, total_prognosa: float}
     */
    public function import(string $path, int $fiscalYear = 2026): array
    {
        $reader = new NativeXlsxReader($path);
        $sheetName = $reader->hasSheet('Detail Rutin') ? 'Detail Rutin' : ($reader->sheetNames()[0] ?? '');
        if ($sheetName === '') {
            return ['items' => 0, 'lines' => 0, 'total_rkap' => 0.0, 'total_realization' => 0.0, 'total_prognosa' => 0.0];
        }

        $sheet = $reader->readSheet($sheetName);
        $rows = $sheet['rows'];
        $merges = $sheet['merges'];

        // Bangun peta baris akhir merge berdasarkan baris awal kolom A / D / AH
        $blockEndByStartRow = [];
        foreach ($merges as $merge) {
            if (in_array($merge['startCol'], ['A', 'D', 'AH', 'AJ'], true)) {
                $existing = $blockEndByStartRow[$merge['startRow']] ?? $merge['endRow'];
                $blockEndByStartRow[$merge['startRow']] = max($existing, $merge['endRow']);
            }
        }

        $rowIndexes = array_keys($rows);
        sort($rowIndexes);
        $maxRow = $rowIndexes === [] ? 0 : max($rowIndexes);

        $itemsCount = 0;
        $linesCount = 0;
        $sumRkap = 0.0;
        $sumRealization = 0.0;
        $sumPrognosa = 0.0;

        DB::transaction(function () use (
            $rows,
            $rowIndexes,
            $blockEndByStartRow,
            $maxRow,
            $fiscalYear,
            &$itemsCount,
            &$linesCount,
            &$sumRkap,
            &$sumRealization,
            &$sumPrognosa,
        ): void {
            SpPlanInvestmentItem::query()->where('fiscal_year', $fiscalYear)->delete();

            // Temukan semua baris awal item (kolom A numerik & kolom D memiliki nama item)
            $startRows = [];
            foreach ($rowIndexes as $rIdx) {
                if ($rIdx < 2) {
                    continue;
                }

                $noRaw = NativeXlsxReader::cleanString($rows[$rIdx]['A'] ?? null);
                $nameRaw = NativeXlsxReader::cleanString($rows[$rIdx]['D'] ?? null);
                $ukpaRaw = NativeXlsxReader::cleanString($rows[$rIdx]['K'] ?? null);
                $originCheck = NativeXlsxReader::cleanString($rows[$rIdx]['O'] ?? null);

                // Lewati baris keterangan/legenda di bagian bawah sheet (tidak memiliki UKPA maupun Asal Baru/Carryover)
                if ($noRaw !== null && is_numeric($noRaw) && $nameRaw !== null && ($ukpaRaw !== null || $originCheck !== null)) {
                    $startRows[] = $rIdx;
                }
            }

            $now = now();
            $totalStarts = count($startRows);

            for ($i = 0; $i < $totalStarts; $i++) {
                $startRow = $startRows[$i];
                $nextStartRow = $startRows[$i + 1] ?? ($maxRow + 1);
                $endRow = min($blockEndByStartRow[$startRow] ?? ($nextStartRow - 1), $nextStartRow - 1);
                $endRow = max($startRow, $endRow);

                $cells = $rows[$startRow] ?? [];
                $itemName = NativeXlsxReader::cleanString($cells['D'] ?? null);
                if ($itemName === null) {
                    continue;
                }

                $investmentType = NativeXlsxReader::cleanString($cells['C'] ?? null);
                $statusRamon = NativeXlsxReader::cleanString($cells['AJ'] ?? null)
                    ?? NativeXlsxReader::cleanString($cells['AI'] ?? null);

                $originRaw = NativeXlsxReader::cleanString($cells['O'] ?? null);
                $originType = $originRaw !== null && stripos($originRaw, 'carry') !== false
                    ? 'Carryover'
                    : ($originRaw !== null && stripos($originRaw, 'baru') !== false ? 'Baru' : $originRaw);

                $realizationMonthly = $this->extractMonthlyValues($cells, 'AW', 'BH');
                $targetRkapMonthly = $this->extractMonthlyValues($cells, 'BL', 'BW');

                // Prognosa: BX adalah gabungan Jan-Jul, BY..CC adalah Agu..Des
                $prognosaMonthly = [
                    '1_7' => NativeXlsxReader::parseNumber($cells['BX'] ?? null),
                    '8' => NativeXlsxReader::parseNumber($cells['BY'] ?? null),
                    '9' => NativeXlsxReader::parseNumber($cells['BZ'] ?? null),
                    '10' => NativeXlsxReader::parseNumber($cells['CA'] ?? null),
                    '11' => NativeXlsxReader::parseNumber($cells['CB'] ?? null),
                    '12' => NativeXlsxReader::parseNumber($cells['CC'] ?? null),
                ];

                $rkapAmount = NativeXlsxReader::parseNumber($cells['S'] ?? null);
                $totalRealYear = NativeXlsxReader::parseNumber($cells['BI'] ?? null);
                $totalPrognosa = NativeXlsxReader::parseNumber($cells['CD'] ?? null);

                $item = SpPlanInvestmentItem::query()->create([
                    'fiscal_year' => $fiscalYear,
                    'item_no' => (int) round(NativeXlsxReader::parseNumber($cells['A'] ?? null)),
                    'item_code' => NativeXlsxReader::cleanString($cells['B'] ?? null),
                    'investment_type' => $investmentType,
                    'category_group' => SpPlanInvestmentItem::resolveCategoryGroup($investmentType),
                    'item_name' => $itemName,
                    'fund_center' => NativeXlsxReader::cleanString($cells['E'] ?? null),
                    'commit_item' => NativeXlsxReader::cleanString($cells['F'] ?? null),
                    'fund_code' => NativeXlsxReader::cleanString($cells['G'] ?? null),
                    'asset_number' => NativeXlsxReader::cleanString($cells['H'] ?? null),
                    'qty' => NativeXlsxReader::cleanString($cells['I'] ?? null) !== null
                        ? NativeXlsxReader::parseNumber($cells['I'] ?? null)
                        : null,
                    'uom' => NativeXlsxReader::cleanString($cells['J'] ?? null),
                    'ukpa' => NativeXlsxReader::cleanString($cells['K'] ?? null),
                    'user_unit' => NativeXlsxReader::cleanString($cells['L'] ?? null),
                    'location' => NativeXlsxReader::cleanString($cells['M'] ?? null),
                    'ta_category' => NativeXlsxReader::cleanString($cells['N'] ?? null),
                    'origin_type' => $originType,
                    'eac_amount' => NativeXlsxReader::parseNumber($cells['P'] ?? null),
                    'duration_type' => NativeXlsxReader::cleanString($cells['Q'] ?? null),
                    'year_span' => NativeXlsxReader::cleanString($cells['R'] ?? null),
                    'rkap_amount' => $rkapAmount,
                    'total_pr_value' => NativeXlsxReader::parseNumber($cells['AB'] ?? null),
                    'total_po_value' => NativeXlsxReader::parseNumber($cells['AH'] ?? null),
                    'status_ramon' => $statusRamon,
                    'status_internal' => SpPlanInvestmentItem::mapStatusInternal($statusRamon),
                    'status_external' => SpPlanInvestmentItem::mapStatusExternal($statusRamon),
                    'procurement_channel' => strtoupper((string) NativeXlsxReader::cleanString($cells['AN'] ?? null)) ?: null,
                    'procurement_type' => NativeXlsxReader::cleanString($cells['AP'] ?? null),
                    'pic_names' => NativeXlsxReader::cleanString($cells['AO'] ?? null),
                    'eta_info' => NativeXlsxReader::cleanString($cells['AM'] ?? null),
                    'previous_progress' => NativeXlsxReader::cleanString($cells['AK'] ?? null),
                    'recent_update' => NativeXlsxReader::cleanString($cells['AL'] ?? null),
                    'realization_until_prev_year' => NativeXlsxReader::parseNumber($cells['AV'] ?? null),
                    'realization_monthly' => $realizationMonthly,
                    'total_realization_year' => $totalRealYear,
                    'target_rkap_monthly' => $targetRkapMonthly,
                    'prognosa_monthly' => $prognosaMonthly,
                    'total_prognosa_year' => $totalPrognosa,
                ]);

                $itemsCount++;
                $sumRkap += $rkapAmount;
                $sumRealization += $totalRealYear;
                $sumPrognosa += $totalPrognosa;

                $lineBatch = [];
                $lineIdx = 1;
                for ($r = $startRow; $r <= $endRow; $r++) {
                    $lineCells = $rows[$r] ?? [];
                    $mrSr = NativeXlsxReader::cleanString($lineCells['T'] ?? null);
                    $procurex = NativeXlsxReader::cleanString($lineCells['W'] ?? null);
                    $prNo = NativeXlsxReader::cleanString($lineCells['Z'] ?? null);
                    $poNo = NativeXlsxReader::cleanString($lineCells['AF'] ?? null);
                    $lineUpdate = NativeXlsxReader::cleanString($lineCells['AL'] ?? null);

                    if ($mrSr === null && $procurex === null && $prNo === null && $poNo === null && $lineUpdate === null) {
                        continue;
                    }

                    $lineBatch[] = [
                        'investment_item_id' => $item->id,
                        'line_index' => $lineIdx++,
                        'mr_sr_number' => $mrSr,
                        'sent_to_ppbj_at' => NativeXlsxReader::cleanString($lineCells['U'] ?? null),
                        'verified_ppbj_at' => NativeXlsxReader::cleanString($lineCells['V'] ?? null),
                        'procurex_number' => $procurex,
                        'submitted_procurex_at' => NativeXlsxReader::cleanString($lineCells['X'] ?? null),
                        'sent_to_pi_at' => NativeXlsxReader::cleanString($lineCells['Y'] ?? null),
                        'pr_number' => $prNo,
                        'pr_oe_value' => NativeXlsxReader::cleanString($lineCells['AA'] ?? null) !== null
                            ? NativeXlsxReader::parseNumber($lineCells['AA'] ?? null)
                            : null,
                        'sent_to_daan_pkt_at' => NativeXlsxReader::cleanString($lineCells['AC'] ?? null),
                        'po_number' => $poNo,
                        'po_value_excl_ppn' => NativeXlsxReader::cleanString($lineCells['AG'] ?? null) !== null
                            ? NativeXlsxReader::parseNumber($lineCells['AG'] ?? null)
                            : null,
                        'line_status' => NativeXlsxReader::cleanString($lineCells['AI'] ?? null),
                        'line_update' => $lineUpdate,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $linesCount++;
                }

                if ($lineBatch !== []) {
                    DB::table('sp_plan_investment_lines')->insert($lineBatch);
                }
            }
        });

        return [
            'items' => $itemsCount,
            'lines' => $linesCount,
            'total_rkap' => $sumRkap,
            'total_realization' => $sumRealization,
            'total_prognosa' => $sumPrognosa,
        ];
    }

    /**
     * @param  array<string, string>  $cells
     * @return array<int, float>
     */
    private function extractMonthlyValues(array $cells, string $startCol, string $endCol): array
    {
        $start = NativeXlsxReader::colLetterToIndex($startCol);
        $end = NativeXlsxReader::colLetterToIndex($endCol);
        $result = [];
        $month = 1;

        for ($idx = $start; $idx <= $end && $month <= 12; $idx++, $month++) {
            $col = NativeXlsxReader::colIndexToLetter($idx);
            $result[$month] = NativeXlsxReader::parseNumber($cells[$col] ?? null);
        }

        return $result;
    }
}
