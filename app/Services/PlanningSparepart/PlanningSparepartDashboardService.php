<?php

namespace App\Services\PlanningSparepart;

use App\Filament\PlanningSparepart\Resources\InvestmentItems\InvestmentItemResource;
use App\Filament\PlanningSparepart\Resources\MmmRequests\MmmRequestResource;
use App\Filament\PlanningSparepart\Resources\RolItems\RolItemResource;
use App\Models\SpPlanAssetNumber;
use App\Models\SpPlanInvestmentItem;
use App\Models\SpPlanMmmRequest;
use App\Models\SpPlanPicProgress;
use App\Models\SpPlanRamonSnapshot;
use App\Models\SpPlanRolItem;
use App\Models\SpPlanRolPeriod;
use App\Models\SpPlanRotorEvaluation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PlanningSparepartDashboardService
{
    /**
     * Membangun seluruh dataset dashboard ala presentasi Ramon D3 Dept. PP&P (bagian Perencanaan Sparepart).
     *
     * @return array<string, mixed>
     */
    public function buildDashboardData(
        ?User $user,
        ?int $ramonSnapshotId = null,
        ?int $rolPeriodId = null,
        int $fiscalYear = 2026,
        string $investmentCategory = 'all',
    ): array {
        $ramonSnapshots = Schema::hasTable('sp_plan_ramon_snapshots')
            ? SpPlanRamonSnapshot::query()->orderByDesc('period_year')->orderByDesc('period_month')->get()
            : collect();

        $activeRamon = $ramonSnapshotId
            ? $ramonSnapshots->firstWhere('id', $ramonSnapshotId)
            : ($ramonSnapshots->firstWhere('is_active', true) ?? $ramonSnapshots->first());

        $rolPeriods = Schema::hasTable('sp_plan_rol_periods')
            ? SpPlanRolPeriod::query()->orderByDesc('snapshot_date')->orderByDesc('id')->get()
            : collect();

        $activeRolPeriod = $rolPeriodId
            ? $rolPeriods->firstWhere('id', $rolPeriodId)
            : ($rolPeriods->firstWhere('is_active', true) ?? $rolPeriods->first());

        $investment = $this->buildInvestmentAnalytics($fiscalYear, $investmentCategory);
        $rol = $this->buildRolAndPicAnalytics($activeRolPeriod);
        $inventory = $this->buildLiveInventoryAnalytics();
        $myTasks = $this->buildMyTasks($activeRolPeriod, $fiscalYear);

        return [
            'currentUser' => $user,
            'roleSummary' => $user?->getRoleNames()->implode(', ') ?: '-',
            'ramonSnapshots' => $ramonSnapshots,
            'activeRamon' => $activeRamon,
            'rolPeriods' => $rolPeriods,
            'activeRolPeriod' => $activeRolPeriod,
            'fiscalYear' => $fiscalYear,
            'investmentCategory' => $investmentCategory,
            'investment' => $investment,
            'rol' => $rol,
            'inventory' => $inventory,
            'myTasks' => $myTasks,
        ];
    }

    /**
     * @return list<array{tag: string, title: string, subtitle: string, url: string}>
     */
    private function buildMyTasks(?SpPlanRolPeriod $period, int $fiscalYear): array
    {
        $tasks = [];

        if ($period !== null && Schema::hasTable('sp_plan_rol_items')) {
            $urgentRolCount = SpPlanRolItem::query()
                ->where('period_id', $period->id)
                ->where('priority', 1)
                ->where('is_critical', true)
                ->where(function ($q): void {
                    $q->whereNull('created_pr_number')->orWhere('created_pr_number', '');
                })
                ->count();

            if ($urgentRolCount > 0) {
                $tasks[] = [
                    'tag' => 'ROL Prioritas 1',
                    'title' => number_format($urgentRolCount, 0, ',', '.').' Material Critical Belum PR',
                    'subtitle' => 'Periode '.$period->name,
                    'url' => RolItemResource::getUrl('index', [
                        'tableFilters' => [
                            'period_id' => ['value' => $period->id],
                            'priority' => ['value' => 1],
                            'is_critical' => ['value' => true],
                        ],
                    ]),
                ];
            }
        }

        if ($period !== null && Schema::hasTable('sp_plan_mmm_requests')) {
            $urgentMmmCount = SpPlanMmmRequest::query()
                ->where('period_id', $period->id)
                ->where('priority', 'URGENT')
                ->where(function ($q): void {
                    $q->whereNull('pr_po_number')->orWhere('pr_po_number', '');
                })
                ->count();

            if ($urgentMmmCount > 0) {
                $tasks[] = [
                    'tag' => 'MMM Urgent',
                    'title' => number_format($urgentMmmCount, 0, ',', '.').' WO Urgent Belum PR/PO',
                    'subtitle' => 'Cek validitas & tindak lanjut PR',
                    'url' => MmmRequestResource::getUrl('index', [
                        'tableFilters' => [
                            'period_id' => ['value' => $period->id],
                            'priority' => ['value' => 'URGENT'],
                        ],
                    ]),
                ];
            }
        }

        if (Schema::hasTable('sp_plan_investment_items')) {
            $pendingMrCount = SpPlanInvestmentItem::query()
                ->where('fiscal_year', $fiscalYear)
                ->whereIn('status_internal', ['Belum Submit MR/SR', 'Proses Penerbitan PR'])
                ->count();

            if ($pendingMrCount > 0) {
                $tasks[] = [
                    'tag' => 'Investasi Rutin',
                    'title' => number_format($pendingMrCount, 0, ',', '.').' Item Tahap MR/SR & PR',
                    'subtitle' => 'Monitor RKAP '.$fiscalYear,
                    'url' => InvestmentItemResource::getUrl('index', [
                        'tableFilters' => [
                            'status_internal' => ['value' => 'Proses Penerbitan PR'],
                        ],
                    ]),
                ];
            }
        }

        return $tasks;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildInvestmentAnalytics(int $fiscalYear, string $category): array
    {
        if (! Schema::hasTable('sp_plan_investment_items')) {
            return [
                'total_items' => 0,
                'carryover_count' => 0,
                'baru_count' => 0,
                'pi_count' => 0,
                'pkt_count' => 0,
                'total_rkap' => 0.0,
                'total_po' => 0.0,
                'total_realization' => 0.0,
                'total_prognosa' => 0.0,
                'realization_pct' => 0.0,
                'prognosa_pct' => 0.0,
                'stages' => [],
                'ukpas' => [],
                'monthly_series' => [],
                'pabrik_rkap' => 0.0,
                'non_pabrik_rkap' => 0.0,
            ];
        }

        $query = SpPlanInvestmentItem::query()->where('fiscal_year', $fiscalYear);
        if (in_array($category, ['Pabrik', 'Non-Pabrik'], true)) {
            $query->where('category_group', $category);
        }

        $items = $query->get();
        $totalRkap = (float) $items->sum('rkap_amount');
        $totalPo = (float) $items->sum('total_po_value');
        $totalRealization = (float) $items->sum('total_realization_year');
        $totalPrognosa = (float) $items->sum('total_prognosa_year');

        $stageLabels = array_keys(SpPlanInvestmentItem::STATUS_INTERNAL_OPTIONS);
        $stages = [];
        foreach ($stageLabels as $stage) {
            $subset = $items->where('status_internal', $stage);
            $rkap = (float) $subset->sum('rkap_amount');
            $stages[] = [
                'label' => $stage,
                'count' => $subset->count(),
                'rkap_billion' => round($rkap / 1_000_000_000, 2),
                'pct' => $totalRkap > 0 ? round(($rkap / $totalRkap) * 100, 1) : 0.0,
            ];
        }

        $ukpas = $items->groupBy(fn (SpPlanInvestmentItem $i): string => $i->ukpa ?: 'Lainnya')
            ->map(function ($group, string $name): array {
                $total = $group->count();
                $done = $group->where('status_internal', 'GRS/SA')->count();

                return [
                    'ukpa' => $name,
                    'total' => $total,
                    'pi' => $group->where('procurement_channel', 'PI')->count(),
                    'pkt' => $group->where('procurement_channel', 'PKT')->count(),
                    'grs_sa' => $done,
                    'rkap_billion' => round((float) $group->sum('rkap_amount') / 1_000_000_000, 2),
                    'real_billion' => round((float) $group->sum('total_realization_year') / 1_000_000_000, 2),
                    'completion_pct' => $total > 0 ? round(($done / $total) * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        // Hitung kumulatif bulanan Jan–Des untuk grafik S-Curve (Target RKAP vs Realisasi vs Prognosa)
        $monthNames = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
        $targetPerMonth = array_fill(1, 12, 0.0);
        $realPerMonth = array_fill(1, 12, 0.0);

        foreach ($items as $item) {
            $tMonthly = $item->target_rkap_monthly ?? [];
            $rMonthly = $item->realization_monthly ?? [];
            for ($m = 1; $m <= 12; $m++) {
                $targetPerMonth[$m] += (float) ($tMonthly[$m] ?? ($tMonthly[(string) $m] ?? 0));
                $realPerMonth[$m] += (float) ($rMonthly[$m] ?? ($rMonthly[(string) $m] ?? 0));
            }
        }

        $cumTarget = 0.0;
        $cumReal = 0.0;
        $monthlySeries = [];
        $maxVal = 1.0;

        for ($m = 1; $m <= 12; $m++) {
            $cumTarget += $targetPerMonth[$m];
            $cumReal += $realPerMonth[$m];
            $tBillion = round($cumTarget / 1_000_000_000, 1);
            $rBillion = round($cumReal / 1_000_000_000, 1);
            $maxVal = max($maxVal, $tBillion, $rBillion);

            $monthlySeries[] = [
                'month' => $monthNames[$m],
                'target_billion' => $tBillion,
                'real_billion' => $rBillion,
                'monthly_real_billion' => round($realPerMonth[$m] / 1_000_000_000, 1),
            ];
        }

        return [
            'total_items' => $items->count(),
            'carryover_count' => $items->where('origin_type', 'Carryover')->count(),
            'baru_count' => $items->where('origin_type', 'Baru')->count(),
            'pi_count' => $items->where('procurement_channel', 'PI')->count(),
            'pkt_count' => $items->where('procurement_channel', 'PKT')->count(),
            'total_rkap' => $totalRkap,
            'total_po' => $totalPo,
            'total_realization' => $totalRealization,
            'total_prognosa' => $totalPrognosa,
            'realization_pct' => $totalRkap > 0 ? round(($totalRealization / $totalRkap) * 100, 1) : 0.0,
            'prognosa_pct' => $totalRkap > 0 ? round(($totalPrognosa / $totalRkap) * 100, 1) : 0.0,
            'stages' => $stages,
            'ukpas' => $ukpas,
            'monthly_series' => $monthlySeries,
            'monthly_max_billion' => $maxVal,
            'pabrik_rkap' => (float) $items->where('category_group', 'Pabrik')->sum('rkap_amount'),
            'non_pabrik_rkap' => (float) $items->where('category_group', 'Non-Pabrik')->sum('rkap_amount'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildRolAndPicAnalytics(?SpPlanRolPeriod $period): array
    {
        $result = [
            'total_rol' => 0,
            'ta_count' => 0,
            'rutin_count' => 0,
            'critical_count' => 0,
            'created_pr_count' => 0,
            'priorities' => [],
            'mmm_total' => 0,
            'mmm_urgent' => 0,
            'mmm_valid' => 0,
            'rotor_total' => 0,
            'rotor_order' => 0,
            'asset_total' => 0,
            'asset_unused' => 0,
            'pic_latest_label' => null,
            'pic_rows' => [],
            'pic_sisa_rol' => 0,
        ];

        if ($period !== null && Schema::hasTable('sp_plan_rol_items')) {
            $base = SpPlanRolItem::query()->where('period_id', $period->id);
            $result['total_rol'] = (clone $base)->count();
            $result['ta_count'] = (clone $base)->where('mvt_type', 'TA')->count();
            $result['rutin_count'] = (clone $base)->where('mvt_type', 'RUTIN')->count();
            $result['critical_count'] = (clone $base)->where('is_critical', true)->count();
            $result['created_pr_count'] = (clone $base)->whereNotNull('created_pr_number')->where('created_pr_number', '!=', '')->count();

            $prioRows = (clone $base)
                ->selectRaw('COALESCE(priority, 0) as prio, COUNT(*) as total')
                ->groupBy('prio')
                ->orderBy('prio')
                ->pluck('total', 'prio')
                ->all();

            foreach ([1, 2, 3, 4, 5, 6] as $p) {
                $result['priorities'][] = [
                    'label' => "P{$p}",
                    'count' => (int) ($prioRows[$p] ?? 0),
                ];
            }
        }

        if ($period !== null && Schema::hasTable('sp_plan_mmm_requests')) {
            $mmm = SpPlanMmmRequest::query()->where('period_id', $period->id);
            $result['mmm_total'] = (clone $mmm)->count();
            $result['mmm_urgent'] = (clone $mmm)->where('priority', 'URGENT')->count();
            $result['mmm_valid'] = (clone $mmm)->where('validity_status', 'Valid')->count();
        }

        if (Schema::hasTable('sp_plan_rotor_evaluations')) {
            $result['rotor_total'] = SpPlanRotorEvaluation::query()->count();
            $result['rotor_order'] = SpPlanRotorEvaluation::query()->where('conclusion', 'ORDER')->count();
        }

        if (Schema::hasTable('sp_plan_asset_numbers')) {
            $result['asset_total'] = SpPlanAssetNumber::query()->count();
            $result['asset_unused'] = SpPlanAssetNumber::query()->where('is_used', false)->count();
        }

        if (Schema::hasTable('sp_plan_pic_progresses')) {
            // Pilih periode terbaru yang memiliki realisasi > 0
            $latestWithData = SpPlanPicProgress::query()
                ->where('total_realisasi', '>', 0)
                ->orderByDesc('period_date')
                ->value('period_label')
                ?? SpPlanPicProgress::query()->orderByDesc('period_date')->value('period_label');

            if ($latestWithData !== null) {
                $rows = SpPlanPicProgress::query()
                    ->where('period_label', $latestWithData)
                    ->orderBy('pic_name')
                    ->get();

                $result['pic_latest_label'] = $latestWithData;
                $result['pic_sisa_rol'] = (int) $rows->max('sisa_rol');
                $result['pic_rows'] = $rows->map(fn (SpPlanPicProgress $r): array => [
                    'pic' => $r->pic_name,
                    'realisasi' => $r->total_realisasi,
                    'rutin' => $r->realisasi_rutin,
                    'ta_p4' => $r->realisasi_ta_p4,
                    'target' => $r->target_akumulasi,
                    'shortfall' => $r->kekurangan_akhir,
                    'pct' => $r->target_akumulasi > 0 ? min(100, round(($r->total_realisasi / $r->target_akumulasi) * 100, 1)) : 0.0,
                ])->all();
            }
        }

        return $result;
    }

    /**
     * Mengambil komposisi Nilai Inventori ABC (V1 vs PD) secara live dari tabel `sparepart_stocks`.
     *
     * @return array<string, mixed>
     */
    private function buildLiveInventoryAnalytics(): array
    {
        if (! Schema::hasTable('sparepart_stocks')) {
            return ['v1' => [], 'pd' => [], 'v1_items' => 0, 'v1_value' => 0.0, 'pd_items' => 0, 'pd_value' => 0.0, 'grand_items' => 0, 'grand_value' => 0.0];
        }

        $rows = DB::table('sparepart_stocks')
            ->selectRaw("UPPER(COALESCE(NULLIF(mrp_type, ''), 'OTHER')) as mrp, UPPER(COALESCE(NULLIF(abc_indicator, ''), '-')) as abc, COUNT(*) as total_items, SUM(COALESCE(value_inventory, 0)) as total_value")
            ->groupBy('mrp', 'abc')
            ->get();

        $labels = ['A', 'B', 'C', 'D', 'E', 'X'];
        $buildSeries = static function (string $mrp) use ($rows, $labels): array {
            $subset = $rows->where('mrp', $mrp);
            $series = [];
            foreach ($labels as $abc) {
                $match = $subset->firstWhere('abc', $abc);
                $series[] = [
                    'abc' => $abc,
                    'items' => (int) ($match->total_items ?? 0),
                    'value_billion' => round((float) ($match->total_value ?? 0) / 1_000_000_000, 2),
                ];
            }

            return $series;
        };

        $v1Rows = $rows->where('mrp', 'V1');
        $pdRows = $rows->where('mrp', 'PD');

        return [
            'v1' => $buildSeries('V1'),
            'pd' => $buildSeries('PD'),
            'v1_items' => (int) $v1Rows->sum('total_items'),
            'v1_value' => (float) $v1Rows->sum('total_value'),
            'pd_items' => (int) $pdRows->sum('total_items'),
            'pd_value' => (float) $pdRows->sum('total_value'),
            'grand_items' => (int) $rows->sum('total_items'),
            'grand_value' => (float) $rows->sum('total_value'),
        ];
    }
}
