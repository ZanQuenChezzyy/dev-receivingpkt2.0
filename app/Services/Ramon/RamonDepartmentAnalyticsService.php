<?php

namespace App\Services\Ramon;

use App\Models\DeliveryOrderReceiptDetail;
use App\Models\PlanningMaterial;
use App\Models\SparepartIssue;
use App\Models\SparepartWarehouse;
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

class RamonDepartmentAnalyticsService
{
    public const UNIT_PLANNING_SP = 'planning_sparepart';

    public const UNIT_PLANNING_NON_SP = 'planning_non_sp';

    public const UNIT_RECEIVING = 'receiving';

    public const UNIT_WAREHOUSE_SP = 'warehouse_sparepart';

    public const UNIT_BOD = 'department_bod';

    /**
     * Metadata 5 kelompok unit di Dashboard Ramon D3 & Eksekutif.
     *
     * @return array<string, array{label: string, short: string, badge_class: string}>
     */
    public function unitMeta(): array
    {
        return [
            self::UNIT_PLANNING_SP => [
                'label' => 'Perencanaan Sparepart',
                'short' => 'Perencanaan SP',
                'badge_class' => 'bg-[#0054A6]/12 text-[#0054A6] dark:bg-[#60A5FA]/15 dark:text-[#93C5FD]',
            ],
            self::UNIT_PLANNING_NON_SP => [
                'label' => 'Perencanaan Non-Sparepart & Jasa',
                'short' => 'Perencanaan Non-SP',
                'badge_class' => 'bg-[#F47920]/12 text-[#F47920] dark:bg-[#F47920]/20 dark:text-orange-300',
            ],
            self::UNIT_RECEIVING => [
                'label' => 'Penerimaan (Receiving)',
                'short' => 'Receiving',
                'badge_class' => 'bg-emerald-500/12 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300',
            ],
            self::UNIT_WAREHOUSE_SP => [
                'label' => 'Pergudangan Sparepart',
                'short' => 'Gudang SP',
                'badge_class' => 'bg-sky-500/12 text-sky-700 dark:bg-sky-400/15 dark:text-sky-300',
            ],
            self::UNIT_BOD => [
                'label' => 'Arahan Direksi (BOD)',
                'short' => 'BOD',
                'badge_class' => 'bg-slate-900/10 text-slate-800 dark:bg-white/15 dark:text-slate-100',
            ],
        ];
    }

    /**
     * Katalog lengkap 19 widget/chart Ramon D3 lintas 4 unit + BOD.
     *
     * @return array<string, array{
     *     key: string,
     *     unit: string,
     *     title: string,
     *     description: string,
     *     default_span: 'half'|'full',
     *     default_enabled: bool
     * }>
     */
    public function widgetCatalog(): array
    {
        return [
            // Unit 1: Perencanaan Sparepart
            'sp_balansitas' => [
                'key' => 'sp_balansitas',
                'unit' => self::UNIT_PLANNING_SP,
                'title' => 'Balansitas Sparepart',
                'description' => 'Capaian kumulatif vs target bulanan/D1, penurunan & penambahan persediaan.',
                'default_span' => 'half',
                'default_enabled' => true,
            ],
            'sp_sla_pr' => [
                'key' => 'sp_sla_pr',
                'unit' => self::UNIT_PLANNING_SP,
                'title' => 'SLA Penerbitan PR',
                'description' => 'Lead time rata-rata penerbitan PR PKT (bulanan & akumulasi) vs target 7 hari.',
                'default_span' => 'half',
                'default_enabled' => true,
            ],
            'sp_investasi_curve' => [
                'key' => 'sp_investasi_curve',
                'unit' => self::UNIT_PLANNING_SP,
                'title' => 'Realisasi Investasi Rutin RKAP 2026',
                'description' => 'Kurva kumulatif Target RKAP vs Realisasi aktual & Prognosa (Live DB 565 item).',
                'default_span' => 'full',
                'default_enabled' => true,
            ],
            'sp_investasi_funnel' => [
                'key' => 'sp_investasi_funnel',
                'unit' => self::UNIT_PLANNING_SP,
                'title' => 'Progress 7 Tahap & 9 UKPA Investasi',
                'description' => 'Distribusi nilai RKAP per tahap pengadaan dan capaian GRS/SA per UKPA.',
                'default_span' => 'half',
                'default_enabled' => true,
            ],
            'sp_rol_pic' => [
                'key' => 'sp_rol_pic',
                'unit' => self::UNIT_PLANNING_SP,
                'title' => 'Realisasi PIC & Antrean ROL/MMM',
                'description' => 'Realisasi vs target akumulasi per PIC serta komposisi prioritas ROL & MMM urgent.',
                'default_span' => 'half',
                'default_enabled' => true,
            ],
            'sp_shp_kataloging' => [
                'key' => 'sp_shp_kataloging',
                'unit' => self::UNIT_PLANNING_SP,
                'title' => 'SHP, Kataloging & Duplikasi Material',
                'description' => 'Progres Stock Holding Policy (V1→PD, PD→V1, Obsolete) & harmonisasi kataloging.',
                'default_span' => 'half',
                'default_enabled' => true,
            ],

            // Unit 2: Perencanaan Non-Sparepart & Jasa
            'nonsp_npk_projection' => [
                'key' => 'nonsp_npk_projection',
                'unit' => self::UNIT_PLANNING_NON_SP,
                'title' => 'Bahan Baku NPK — Proyeksi Stok & Kapal',
                'description' => 'BOH, safety stock, proyeksi stok 5 bahan baku NPK & jadwal kedatangan vessel.',
                'default_span' => 'full',
                'default_enabled' => true,
            ],
            'nonsp_critical_materials' => [
                'key' => 'nonsp_critical_materials',
                'unit' => self::UNIT_PLANNING_NON_SP,
                'title' => 'Item Concern — Material Kritis',
                'description' => 'Pemantauan kimia & bahan baku NPK kritis beserta deteksi live di bawah ROP.',
                'default_span' => 'full',
                'default_enabled' => true,
            ],
            'nonsp_karung_stock' => [
                'key' => 'nonsp_karung_stock',
                'unit' => self::UNIT_PLANNING_NON_SP,
                'title' => 'Stok Karung Urea & NPK vs Kapasitas',
                'description' => 'Perbandingan kapasitas gudang vs BOH karung Subsidi/Non-Subsidi + tabel Top-Down.',
                'default_span' => 'half',
                'default_enabled' => true,
            ],
            'nonsp_sentralisasi' => [
                'key' => 'nonsp_sentralisasi',
                'unit' => self::UNIT_PLANNING_NON_SP,
                'title' => 'Sentralisasi Pengadaan (PR)',
                'description' => 'Perbandingan nilai PR Stock, Non-Stock, Investasi & Jasa (2021–2025 vs 2026).',
                'default_span' => 'half',
                'default_enabled' => true,
            ],

            // Unit 3: Penerimaan (Receiving)
            'rec_sla_receiving' => [
                'key' => 'rec_sla_receiving',
                'unit' => self::UNIT_RECEIVING,
                'title' => 'SLA Penerimaan Barang & Jasa',
                'description' => 'Tren capaian SLA penyelesaian Barang (DO→GRS) & Jasa (SA) vs target 95%.',
                'default_span' => 'half',
                'default_enabled' => true,
            ],
            'rec_vendor_vpr' => [
                'key' => 'rec_vendor_vpr',
                'unit' => self::UNIT_RECEIVING,
                'title' => 'Vendor Management — Status & VPR',
                'description' => 'Komposisi 6.472 rekanan, distribusi skor VPR (Biru/Hijau/Kuning) & tren Suspend.',
                'default_span' => 'half',
                'default_enabled' => true,
            ],
            'rec_grs_overview' => [
                'key' => 'rec_grs_overview',
                'unit' => self::UNIT_RECEIVING,
                'title' => 'Nilai & Item GRS per MRP Type',
                'description' => 'Realisasi nilai GRS & jumlah item live Receiving (V1, PD, Non-Stock, Investasi).',
                'default_span' => 'full',
                'default_enabled' => true,
            ],
            'rec_nonstock_concern' => [
                'key' => 'rec_nonstock_concern',
                'unit' => self::UNIT_RECEIVING,
                'title' => 'Item Concern — Non-Stock & ND',
                'description' => 'Akumulasi penurunan nilai Non-Stock (Rp 50 M) & ND (Rp 2,5 M).',
                'default_span' => 'half',
                'default_enabled' => true,
            ],

            // Unit 4: Pergudangan Sparepart
            'wh_pelayanan_material' => [
                'key' => 'wh_pelayanan_material',
                'unit' => self::UNIT_WAREHOUSE_SP,
                'title' => 'Pelayanan Material Bulanan & Akumulasi',
                'description' => 'Capaian pelayanan material vs target 90% beserta antrean MIR live gudang.',
                'default_span' => 'half',
                'default_enabled' => true,
            ],
            'wh_inventory_abc' => [
                'key' => 'wh_inventory_abc',
                'unit' => self::UNIT_WAREHOUSE_SP,
                'title' => 'Nilai Inventori — Laju Pakai & ABC (V1 vs PD)',
                'description' => 'Tren 2022–2026 serta sebaran nilai live 6 SLoc berdasarkan V1 vs PD dan ABC.',
                'default_span' => 'full',
                'default_enabled' => true,
            ],
            'wh_aging_movement' => [
                'key' => 'wh_aging_movement',
                'unit' => self::UNIT_WAREHOUSE_SP,
                'title' => 'Aging Slow / Non-Moving & Insurance',
                'description' => 'Nilai persediaan tidak bergerak kategori B, C, D & tren penurunan tahunan.',
                'default_span' => 'half',
                'default_enabled' => true,
            ],
            'wh_6sloc_summary' => [
                'key' => 'wh_6sloc_summary',
                'unit' => self::UNIT_WAREHOUSE_SP,
                'title' => 'Ringkasan Kapasitas & BOH 6 SLoc',
                'description' => 'Jumlah SKU, nilai inventori, alarm BOH negatif & MIR aktif pada 6 SLoc.',
                'default_span' => 'half',
                'default_enabled' => true,
            ],

            // Lintas Departemen: Arahan Direksi (BOD)
            'dept_bod_instructions' => [
                'key' => 'dept_bod_instructions',
                'unit' => self::UNIT_BOD,
                'title' => 'BOD Instructions (Arahan Direksi)',
                'description' => 'Daftar arahan direksi, rencana tindak lanjut, dan status penyelesaian.',
                'default_span' => 'full',
                'default_enabled' => true,
            ],
        ];
    }

    /**
     * Preset cepat pengaturan widget pada Dashboard Eksekutif.
     *
     * @return array<string, array{label: string, description: string, keys: list<string>}>
     */
    public function presets(): array
    {
        $allKeys = array_keys($this->widgetCatalog());

        return [
            'ramon_full' => [
                'label' => 'Lengkap (Semua Unit)',
                'description' => 'Seluruh 19 widget lintas 4 unit + BOD.',
                'keys' => $allKeys,
            ],
            'executive_compact' => [
                'label' => 'Ringkasan Eksekutif (8)',
                'description' => '8 metrik paling strategis dari 4 unit & BOD.',
                'keys' => [
                    'sp_balansitas',
                    'sp_sla_pr',
                    'wh_pelayanan_material',
                    'sp_investasi_curve',
                    'nonsp_npk_projection',
                    'rec_vendor_vpr',
                    'wh_inventory_abc',
                    'dept_bod_instructions',
                ],
            ],
            'planning_focus' => [
                'label' => 'Fokus Perencanaan',
                'description' => 'Widget Perencanaan SP, Non-SP & BOD.',
                'keys' => array_keys(array_filter(
                    $this->widgetCatalog(),
                    static fn (array $w): bool => in_array($w['unit'], [self::UNIT_PLANNING_SP, self::UNIT_PLANNING_NON_SP, self::UNIT_BOD], true),
                )),
            ],
            'operations_focus' => [
                'label' => 'Fokus Operasional',
                'description' => 'Widget Receiving, Gudang SP & BOD.',
                'keys' => array_keys(array_filter(
                    $this->widgetCatalog(),
                    static fn (array $w): bool => in_array($w['unit'], [self::UNIT_RECEIVING, self::UNIT_WAREHOUSE_SP, self::UNIT_BOD], true),
                )),
            ],
        ];
    }

    /**
     * Mengembalikan daftar konfigurasi widget ter-sanitasi untuk user Eksekutif/VP.
     *
     * @return list<array{key: string, enabled: bool, span: 'half'|'full'}>
     */
    public function resolveUserWidgetConfig(?User $user): array
    {
        $catalog = $this->widgetCatalog();
        $saved = is_array($user?->executive_dashboard_config) ? $user->executive_dashboard_config : [];

        $result = [];
        $seen = [];

        foreach ($saved as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $key = (string) ($entry['key'] ?? '');
            if (! isset($catalog[$key]) || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $span = ($entry['span'] ?? $catalog[$key]['default_span']) === 'full' ? 'full' : 'half';
            $result[] = [
                'key' => $key,
                'enabled' => (bool) ($entry['enabled'] ?? true),
                'span' => $span,
            ];
        }

        // Lengkapi widget baru di katalog yang belum pernah tersimpan
        foreach ($catalog as $key => $meta) {
            if (isset($seen[$key])) {
                continue;
            }
            $result[] = [
                'key' => $key,
                'enabled' => $saved === [] ? $meta['default_enabled'] : false,
                'span' => $meta['default_span'],
            ];
        }

        return $result;
    }

    /**
     * Membangun seluruh payload data & konfigurasi Chart.js untuk seluruh 19 widget.
     *
     * @return array<string, mixed>
     */
    public function buildAllData(?int $ramonSnapshotId = null, ?int $month = null, ?int $year = null): array
    {
        $month = $month ?: (int) now()->month;
        $year = $year ?: (int) now()->year;

        $snapshots = Schema::hasTable('sp_plan_ramon_snapshots')
            ? SpPlanRamonSnapshot::query()->orderByDesc('period_year')->orderByDesc('period_month')->get()
            : collect();

        $snapshot = $ramonSnapshotId
            ? $snapshots->firstWhere('id', $ramonSnapshotId)
            : ($snapshots->firstWhere('is_active', true) ?? $snapshots->first());

        return [
            'snapshot' => $snapshot,
            'snapshots' => $snapshots,
            'month' => $month,
            'year' => $year,
            'unit_meta' => $this->unitMeta(),
            'catalog' => $this->widgetCatalog(),
            'sp_balansitas' => $this->buildBalansitas($snapshot),
            'sp_sla_pr' => $this->buildSlaPr($snapshot),
            'sp_investasi' => $this->buildInvestasi($year),
            'sp_rol_pic' => $this->buildRolPic(),
            'sp_shp' => $this->buildShp($snapshot),
            'nonsp_npk' => $this->buildNpkProjection($snapshot),
            'nonsp_critical' => $this->buildCriticalMaterials($snapshot),
            'nonsp_karung' => $this->buildKarungInventory($snapshot),
            'nonsp_sentralisasi' => $this->buildSentralisasi($snapshot),
            'rec_sla' => $this->buildReceivingSla($snapshot),
            'rec_vendor' => $this->buildVendorManagement($snapshot),
            'rec_grs' => $this->buildReceivingGrs($month, $year),
            'rec_nonstock' => $this->buildNonStockConcern($snapshot),
            'wh_pelayanan' => $this->buildPelayananMaterial($snapshot),
            'wh_inventory' => $this->buildInventoryAbc($snapshot),
            'wh_aging' => $this->buildAgingMovement($snapshot),
            'wh_6sloc' => $this->buildSixSlocSummary(),
            'dept_bod' => $this->buildBodInstructions($snapshot),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildBalansitas(?SpPlanRamonSnapshot $s): array
    {
        $actual = (float) ($s?->balance_actual_billion ?? 0);
        $target = (float) ($s?->balance_target_billion ?? 917);
        $d1 = (float) ($s?->balance_d1_target_billion ?? 800);
        $decrease = (float) ($s?->balance_decrease_billion ?? 0);
        $increase = (float) ($s?->balance_increase_billion ?? 0);

        return [
            'actual' => $actual,
            'target' => $target,
            'd1_target' => $d1,
            'realization_pct' => (float) ($s?->balance_realization_pct ?? 0),
            'decrease' => $decrease,
            'increase' => $increase,
            'chart_data' => [
                'labels' => ['Target D1', 'Target Bulanan', 'Capaian Aktual', 'Penurunan', 'Penambahan'],
                'datasets' => [[
                    'label' => 'Nilai (Rp Miliar)',
                    'data' => [$d1, $target, $actual, $decrease, $increase],
                    'backgroundColor' => ['rgba(148,163,184,0.65)', 'rgba(0,84,166,0.75)', 'rgba(244,121,32,0.9)', 'rgba(16,185,129,0.8)', 'rgba(245,158,11,0.8)'],
                    'borderRadius' => 8,
                ]],
            ],
            'chart_options' => $this->barOptions('Rp Miliar'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSlaPr(?SpPlanRamonSnapshot $s): array
    {
        $series = is_array($s?->sla_pr_series) ? $s->sla_pr_series : [];
        $labels = $series['labels'] ?? ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov'];
        $targetDays = (float) ($series['target_days'] ?? ($s?->pr_sla_target_days ?? 7));
        $avgDays = (float) ($series['avg_days'] ?? ($s?->pr_lead_time_avg_days ?? 0));
        $monthly = $series['monthly_days'] ?? array_fill(0, count($labels), $avgDays);
        $targetLine = array_fill(0, count($labels), $targetDays);

        return [
            'avg_days' => $avgDays,
            'target_days' => $targetDays,
            'within_sla' => $avgDays <= $targetDays,
            'notes' => $series['notes'] ?? "Rata-rata lead time penerbitan PR yaitu {$avgDays} hari dari target SLA {$targetDays} hari.",
            'chart_data' => [
                'labels' => $labels,
                'datasets' => [
                    [
                        'type' => 'bar',
                        'label' => 'Lead Time Bulanan (Hari)',
                        'data' => $monthly,
                        'backgroundColor' => 'rgba(0,84,166,0.78)',
                        'borderRadius' => 6,
                    ],
                    [
                        'type' => 'line',
                        'label' => 'Target SLA ('.$targetDays.' Hari)',
                        'data' => $targetLine,
                        'borderColor' => '#F47920',
                        'backgroundColor' => '#F47920',
                        'borderDash' => [6, 4],
                        'pointRadius' => 0,
                        'fill' => false,
                    ],
                ],
            ],
            'chart_options' => $this->barOptions('Hari'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildInvestasi(int $year): array
    {
        if (! Schema::hasTable('sp_plan_investment_items')) {
            return [
                'total_items' => 0, 'carryover' => 0, 'baru' => 0, 'pi' => 0, 'pkt' => 0,
                'total_rkap_b' => 0.0, 'total_real_b' => 0.0, 'total_prog_b' => 0.0, 'total_po_b' => 0.0,
                'real_pct' => 0.0, 'prog_pct' => 0.0, 'stages' => [], 'ukpas' => [],
                'chart_data' => ['labels' => [], 'datasets' => []],
                'chart_options' => $this->barOptions('Rp Miliar'),
            ];
        }

        $items = SpPlanInvestmentItem::query()->where('fiscal_year', $year)->get();
        $totalRkap = (float) $items->sum('rkap_amount');
        $totalReal = (float) $items->sum('total_realization_year');
        $totalProg = (float) $items->sum('total_prognosa_year');
        $totalPo = (float) $items->sum('total_po_value');

        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $tArr = array_fill(1, 12, 0.0);
        $rArr = array_fill(1, 12, 0.0);

        foreach ($items as $item) {
            $tm = $item->target_rkap_monthly ?? [];
            $rm = $item->realization_monthly ?? [];
            for ($m = 1; $m <= 12; $m++) {
                $tArr[$m] += (float) ($tm[$m] ?? ($tm[(string) $m] ?? 0));
                $rArr[$m] += (float) ($rm[$m] ?? ($rm[(string) $m] ?? 0));
            }
        }

        $cumT = 0.0;
        $cumR = 0.0;
        $tSeries = [];
        $rSeries = [];
        for ($m = 1; $m <= 12; $m++) {
            $cumT += $tArr[$m];
            $cumR += $rArr[$m];
            $tSeries[] = round($cumT / 1_000_000_000, 1);
            $rSeries[] = round($cumR / 1_000_000_000, 1);
        }

        $stages = [];
        foreach (array_keys(SpPlanInvestmentItem::STATUS_INTERNAL_OPTIONS) as $stage) {
            $subset = $items->where('status_internal', $stage);
            $rkap = (float) $subset->sum('rkap_amount');
            $stages[] = [
                'label' => $stage,
                'count' => $subset->count(),
                'rkap_b' => round($rkap / 1_000_000_000, 2),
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
                    'rkap_b' => round((float) $group->sum('rkap_amount') / 1_000_000_000, 2),
                    'pct' => $total > 0 ? round(($done / $total) * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        return [
            'total_items' => $items->count(),
            'carryover' => $items->where('origin_type', 'Carryover')->count(),
            'baru' => $items->where('origin_type', 'Baru')->count(),
            'pi' => $items->where('procurement_channel', 'PI')->count(),
            'pkt' => $items->where('procurement_channel', 'PKT')->count(),
            'total_rkap_b' => round($totalRkap / 1_000_000_000, 2),
            'total_real_b' => round($totalReal / 1_000_000_000, 2),
            'total_prog_b' => round($totalProg / 1_000_000_000, 2),
            'total_po_b' => round($totalPo / 1_000_000_000, 2),
            'real_pct' => $totalRkap > 0 ? round(($totalReal / $totalRkap) * 100, 1) : 0.0,
            'prog_pct' => $totalRkap > 0 ? round(($totalProg / $totalRkap) * 100, 1) : 0.0,
            'stages' => $stages,
            'ukpas' => $ukpas,
            'chart_data' => [
                'labels' => $months,
                'datasets' => [
                    [
                        'type' => 'line',
                        'label' => 'Target RKAP Kumulatif (Rp M)',
                        'data' => $tSeries,
                        'borderColor' => '#0054A6',
                        'backgroundColor' => 'rgba(0,84,166,0.12)',
                        'tension' => 0.35,
                        'fill' => true,
                    ],
                    [
                        'type' => 'bar',
                        'label' => 'Realisasi Kumulatif (Rp M)',
                        'data' => $rSeries,
                        'backgroundColor' => 'rgba(244,121,32,0.88)',
                        'borderRadius' => 6,
                    ],
                ],
            ],
            'chart_options' => $this->barOptions('Rp Miliar'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildRolPic(): array
    {
        $period = Schema::hasTable('sp_plan_rol_periods')
            ? (SpPlanRolPeriod::query()->where('is_active', true)->first()
                ?? SpPlanRolPeriod::query()->orderByDesc('snapshot_date')->first())
            : null;

        $totalRol = 0;
        $critical = 0;
        $ta = 0;
        $rutin = 0;
        $createdPr = 0;
        $mmmUrgent = 0;
        $mmmTotal = 0;
        $rotorTotal = 0;
        $assetUnused = 0;

        if ($period !== null && Schema::hasTable('sp_plan_rol_items')) {
            $q = SpPlanRolItem::query()->where('period_id', $period->id);
            $totalRol = (clone $q)->count();
            $critical = (clone $q)->where('is_critical', true)->count();
            $ta = (clone $q)->where('mvt_type', 'TA')->count();
            $rutin = (clone $q)->where('mvt_type', 'RUTIN')->count();
            $createdPr = (clone $q)->whereNotNull('created_pr_number')->where('created_pr_number', '!=', '')->count();
        }
        if ($period !== null && Schema::hasTable('sp_plan_mmm_requests')) {
            $mmm = SpPlanMmmRequest::query()->where('period_id', $period->id);
            $mmmTotal = (clone $mmm)->count();
            $mmmUrgent = (clone $mmm)->where('priority', 'URGENT')->count();
        }
        if (Schema::hasTable('sp_plan_rotor_evaluations')) {
            $rotorTotal = SpPlanRotorEvaluation::query()->count();
        }
        if (Schema::hasTable('sp_plan_asset_numbers')) {
            $assetUnused = SpPlanAssetNumber::query()->where('is_used', false)->count();
        }

        $picLabels = [];
        $picReal = [];
        $picTarget = [];
        $latestLabel = '-';
        $sisaRol = 0;

        if (Schema::hasTable('sp_plan_pic_progresses')) {
            $latest = SpPlanPicProgress::query()->where('total_realisasi', '>', 0)->orderByDesc('period_date')->value('period_label')
                ?? SpPlanPicProgress::query()->orderByDesc('period_date')->value('period_label');
            if ($latest !== null) {
                $latestLabel = $latest;
                $rows = SpPlanPicProgress::query()->where('period_label', $latest)->orderBy('pic_name')->get();
                $sisaRol = (int) $rows->max('sisa_rol');
                foreach ($rows as $row) {
                    $picLabels[] = $row->pic_name;
                    $picReal[] = (int) $row->total_realisasi;
                    $picTarget[] = (int) $row->target_akumulasi;
                }
            }
        }

        return [
            'period_name' => $period?->name ?? '-',
            'latest_pic_label' => $latestLabel,
            'total_rol' => $totalRol,
            'critical' => $critical,
            'ta' => $ta,
            'rutin' => $rutin,
            'created_pr' => $createdPr,
            'mmm_urgent' => $mmmUrgent,
            'mmm_total' => $mmmTotal,
            'rotor_total' => $rotorTotal,
            'asset_unused' => $assetUnused,
            'sisa_rol' => $sisaRol,
            'chart_data' => [
                'labels' => $picLabels,
                'datasets' => [
                    [
                        'label' => 'Realisasi',
                        'data' => $picReal,
                        'backgroundColor' => 'rgba(16,185,129,0.85)',
                        'borderRadius' => 6,
                    ],
                    [
                        'label' => 'Target Akumulasi',
                        'data' => $picTarget,
                        'backgroundColor' => 'rgba(0,84,166,0.45)',
                        'borderRadius' => 6,
                    ],
                ],
            ],
            'chart_options' => $this->barOptions('Item', horizontal: true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildShp(?SpPlanRamonSnapshot $s): array
    {
        return [
            'shp_evaluated' => (int) ($s?->shp_evaluated_items ?? 0),
            'shp_total' => (int) ($s?->shp_total_items ?? 0),
            'shp_pct' => $s ? $s->shpProgressPercentage() : 0.0,
            'v1_to_pd_count' => (int) ($s?->shp_v1_to_pd_count ?? 0),
            'v1_to_pd_saving_b' => (float) ($s?->shp_v1_to_pd_saving_billion ?? 0),
            'pd_to_v1_count' => (int) ($s?->shp_pd_to_v1_count ?? 0),
            'pd_to_v1_value_b' => (float) ($s?->shp_pd_to_v1_value_billion ?? 0),
            'obsolete_count' => (int) ($s?->shp_to_obsolete_count ?? 0),
            'obsolete_value_b' => (float) ($s?->shp_to_obsolete_value_billion ?? 0),
            'catalog_pct' => $s ? $s->catalogProgressPercentage() : 0.0,
            'catalog_final' => (int) ($s?->catalog_final_items ?? 0),
            'catalog_diff' => (int) ($s?->catalog_diff_items ?? 0),
            'dup_reviewed' => (int) ($s?->duplication_reviewed_items ?? 0),
            'dup_total' => (int) ($s?->duplication_total_items ?? 0),
            'dup_pct' => $s ? $s->duplicationProgressPercentage() : 0.0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildNpkProjection(?SpPlanRamonSnapshot $s): array
    {
        $npk = is_array($s?->npk_raw_materials) ? $s->npk_raw_materials : [];
        $materials = $npk['materials'] ?? [];
        $vessels = $npk['vessels'] ?? [];

        return [
            'as_of' => $npk['as_of'] ?? '-',
            'materials' => $materials,
            'vessels' => array_slice($vessels, 0, 10),
            'chart_data' => [
                'labels' => array_column($materials, 'name'),
                'datasets' => [
                    [
                        'label' => 'BOH Saat Ini (Ton)',
                        'data' => array_column($materials, 'boh'),
                        'backgroundColor' => 'rgba(0,84,166,0.85)',
                        'borderRadius' => 6,
                    ],
                    [
                        'label' => 'Safety Stock (Ton)',
                        'data' => array_column($materials, 'safety_stock'),
                        'backgroundColor' => 'rgba(239,68,68,0.75)',
                        'borderRadius' => 6,
                    ],
                    [
                        'label' => 'Proyeksi Akhir Bln (Ton)',
                        'data' => array_column($materials, 'projection'),
                        'backgroundColor' => 'rgba(244,121,32,0.85)',
                        'borderRadius' => 6,
                    ],
                ],
            ],
            'chart_options' => $this->barOptions('Ton'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCriticalMaterials(?SpPlanRamonSnapshot $s): array
    {
        $data = is_array($s?->critical_materials) ? $s->critical_materials : [];
        $liveBelowRop = [];

        if (Schema::hasTable('planning_materials')
            && Schema::hasColumn('planning_materials', 'boh')
            && Schema::hasColumn('planning_materials', 'rop')
        ) {
            $liveBelowRop = PlanningMaterial::query()
                ->whereRaw('COALESCE(boh, 0) < COALESCE(rop, 0)')
                ->where('rop', '>', 0)
                ->limit(6)
                ->get(['material_code', 'name', 'boh', 'rop', 'uom'])
                ->map(static fn (PlanningMaterial $m): array => [
                    'code' => $m->material_code,
                    'name' => $m->name,
                    'boh' => (float) $m->boh,
                    'rop' => (float) $m->rop,
                    'uom' => $m->uom,
                ])
                ->all();
        }

        return [
            'as_of' => $data['as_of'] ?? '-',
            'notes' => $data['notes'] ?? null,
            'items' => $data['items'] ?? [],
            'live_below_rop' => $liveBelowRop,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildKarungInventory(?SpPlanRamonSnapshot $s): array
    {
        $data = is_array($s?->sack_inventory) ? $s->sack_inventory : [];
        $urea = $data['urea'] ?? ['capacity' => 13500000, 'total_stock' => 0, 'value_billion' => 0, 'subsidi_total' => 0, 'non_subsidi_total' => 0];
        $npk = $data['npk'] ?? ['capacity' => 5400000, 'total_stock' => 0, 'value_billion' => 0, 'subsidi_total' => 0, 'non_subsidi_total' => 0];

        return [
            'as_of' => $data['as_of'] ?? '-',
            'urea' => $urea,
            'npk' => $npk,
            'top_down' => array_slice($data['top_down'] ?? [], 0, 8),
            'chart_data' => [
                'labels' => ['Karung Urea (Juta Lbr)', 'Karung NPK (Juta Lbr)'],
                'datasets' => [
                    [
                        'label' => 'Kapasitas Gudang',
                        'data' => [round($urea['capacity'] / 1_000_000, 2), round($npk['capacity'] / 1_000_000, 2)],
                        'backgroundColor' => 'rgba(148,163,184,0.55)',
                        'borderRadius' => 6,
                    ],
                    [
                        'label' => 'Subsidi',
                        'data' => [round($urea['subsidi_total'] / 1_000_000, 2), round($npk['subsidi_total'] / 1_000_000, 2)],
                        'backgroundColor' => 'rgba(0,84,166,0.85)',
                        'borderRadius' => 6,
                    ],
                    [
                        'label' => 'Non Subsidi',
                        'data' => [round($urea['non_subsidi_total'] / 1_000_000, 2), round($npk['non_subsidi_total'] / 1_000_000, 2)],
                        'backgroundColor' => 'rgba(244,121,32,0.88)',
                        'borderRadius' => 6,
                    ],
                ],
            ],
            'chart_options' => $this->barOptions('Juta Lembar'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSentralisasi(?SpPlanRamonSnapshot $s): array
    {
        $data = is_array($s?->procurement_centralization) ? $s->procurement_centralization : [];
        $cats = $data['categories'] ?? [];

        return [
            'as_of' => $data['as_of'] ?? '-',
            'categories' => $cats,
            'chart_data' => [
                'labels' => array_column($cats, 'label'),
                'datasets' => [
                    [
                        'label' => '2021–2025 (Rp Miliar)',
                        'data' => array_column($cats, 'period_2021_2025_b'),
                        'backgroundColor' => 'rgba(0,84,166,0.72)',
                        'borderRadius' => 6,
                    ],
                    [
                        'label' => '2026 s.d. Mei (Rp Miliar)',
                        'data' => array_column($cats, 'period_2026_b'),
                        'backgroundColor' => 'rgba(244,121,32,0.88)',
                        'borderRadius' => 6,
                    ],
                ],
            ],
            'chart_options' => $this->barOptions('Rp Miliar'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReceivingSla(?SpPlanRamonSnapshot $s): array
    {
        $data = is_array($s?->receiving_sla_series) ? $s->receiving_sla_series : [];
        $labels = $data['labels'] ?? ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov'];
        $target = (float) ($data['target_pct'] ?? 95.0);

        return [
            'as_of' => $data['as_of'] ?? '-',
            'target_pct' => $target,
            'latest_barang' => (float) (collect($data['barang_pct'] ?? [])->last() ?? 0),
            'latest_jasa' => (float) (collect($data['jasa_pct'] ?? [])->last() ?? 0),
            'chart_data' => [
                'labels' => $labels,
                'datasets' => [
                    [
                        'label' => 'SLA Barang (%)',
                        'data' => $data['barang_pct'] ?? [],
                        'borderColor' => '#0054A6',
                        'backgroundColor' => 'rgba(0,84,166,0.12)',
                        'tension' => 0.35,
                        'fill' => false,
                    ],
                    [
                        'label' => 'SLA Jasa (%)',
                        'data' => $data['jasa_pct'] ?? [],
                        'borderColor' => '#F47920',
                        'backgroundColor' => 'rgba(244,121,32,0.12)',
                        'tension' => 0.35,
                        'fill' => false,
                    ],
                    [
                        'label' => 'Target ('.$target.'%)',
                        'data' => array_fill(0, count($labels), $target),
                        'borderColor' => '#10B981',
                        'borderDash' => [5, 5],
                        'pointRadius' => 0,
                        'fill' => false,
                    ],
                ],
            ],
            'chart_options' => $this->lineOptions('%', 85, 100),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildVendorManagement(?SpPlanRamonSnapshot $s): array
    {
        $vm = is_array($s?->vendor_management) ? $s->vendor_management : [];
        $status = $vm['status'] ?? [];
        $vpr = $vm['vpr'] ?? [];

        return [
            'as_of' => $vm['as_of'] ?? '-',
            'total' => (int) ($vm['total'] ?? 0),
            'status' => $status,
            'vpr_period' => $vm['vpr_period'] ?? '-',
            'vpr_total' => (int) ($vm['vpr_total'] ?? 0),
            'vpr' => $vpr,
            'history' => $vm['suspend_blacklist_history'] ?? [],
            'chart_data' => [
                'labels' => array_column($status, 'label'),
                'datasets' => [[
                    'data' => array_column($status, 'count'),
                    'backgroundColor' => array_column($status, 'color'),
                    'borderWidth' => 2,
                    'borderRadius' => 6,
                    'hoverOffset' => 14,
                ]],
            ],
            'chart_options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'plugins' => [
                    'legend' => [
                        'position' => 'bottom',
                        'labels' => ['usePointStyle' => true, 'padding' => 14],
                    ],
                ],
                'cutout' => '62%',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReceivingGrs(int $month, int $year): array
    {
        $mrpTypes = ['V1', 'PD', 'NONSTOCK', 'INVESTASI'];
        $rows = [];

        if (Schema::hasTable('delivery_order_receipt_details') && Schema::hasTable('purchase_order_issueds') && Schema::hasTable('grs_rdtvs')) {
            foreach ($mrpTypes as $mrp) {
                $base = DeliveryOrderReceiptDetail::query()
                    ->join('purchase_order_issueds', 'delivery_order_receipt_details.purchase_order_issued_id', '=', 'purchase_order_issueds.id')
                    ->where('purchase_order_issueds.mrp_type', $mrp)
                    ->whereHas('deliveryOrderReceipt.grsRdtvItems.grsRdtv', function ($query) use ($month, $year): void {
                        $query->whereMonth('transaction_date', $month)
                            ->whereYear('transaction_date', $year)
                            ->where('category', 'GRS');
                    });

                $rows[] = [
                    'mrp' => $mrp,
                    'value' => (float) (clone $base)->sum('delivery_order_receipt_details.total_amount_snapshot'),
                    'items' => (int) (clone $base)->count(DB::raw('DISTINCT delivery_order_receipt_details.purchase_order_issued_id')),
                ];
            }
        } else {
            foreach ($mrpTypes as $mrp) {
                $rows[] = ['mrp' => $mrp, 'value' => 0.0, 'items' => 0];
            }
        }

        return [
            'month' => $month,
            'year' => $year,
            'rows' => $rows,
            'chart_data' => [
                'labels' => array_column($rows, 'mrp'),
                'datasets' => [[
                    'label' => 'Nilai GRS (Rp Juta)',
                    'data' => array_map(static fn (array $r): float => round($r['value'] / 1_000_000, 1), $rows),
                    'backgroundColor' => ['rgba(244,121,32,0.88)', 'rgba(16,185,129,0.82)', 'rgba(245,158,11,0.82)', 'rgba(0,84,166,0.82)'],
                    'borderRadius' => 8,
                ]],
            ],
            'chart_options' => $this->barOptions('Rp Juta'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildNonStockConcern(?SpPlanRamonSnapshot $s): array
    {
        return [
            'non_stock_b' => (float) ($s?->non_stock_decrease_billion ?? 0),
            'nd_b' => (float) ($s?->nd_decrease_billion ?? 0),
            'chart_data' => [
                'labels' => ['Penurunan Non-Stock', 'Penurunan ND'],
                'datasets' => [[
                    'label' => 'Rp Miliar',
                    'data' => [(float) ($s?->non_stock_decrease_billion ?? 0), (float) ($s?->nd_decrease_billion ?? 0)],
                    'backgroundColor' => ['rgba(16,185,129,0.85)', 'rgba(0,84,166,0.85)'],
                    'borderRadius' => 8,
                ]],
            ],
            'chart_options' => $this->barOptions('Rp Miliar'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPelayananMaterial(?SpPlanRamonSnapshot $s): array
    {
        $series = is_array($s?->material_service_series) ? $s->material_service_series : [];
        $labels = $series['labels'] ?? ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov'];
        $target = (float) ($series['target_pct'] ?? ($s?->material_service_target_pct ?? 90));
        $monthlyPct = (float) ($s?->material_service_monthly_pct ?? 0);

        $openMir = 0;
        if (Schema::hasTable('sparepart_issues')) {
            $openMir = SparepartIssue::query()
                ->whereNotIn('status', [SparepartIssue::STATUS_ISSUED, SparepartIssue::STATUS_CANCELLED])
                ->count();
        }

        return [
            'as_of' => $series['as_of'] ?? '-',
            'monthly_pct' => $monthlyPct,
            'ytd_pct' => (float) ($s?->material_service_ytd_pct ?? 0),
            'target_pct' => $target,
            'open_mir' => $openMir,
            'notes' => $series['notes'] ?? null,
            'chart_data' => [
                'labels' => $labels,
                'datasets' => [
                    [
                        'type' => 'bar',
                        'label' => 'Bulanan (%)',
                        'data' => $series['monthly_pct'] ?? array_fill(0, count($labels), $monthlyPct),
                        'backgroundColor' => 'rgba(0,84,166,0.8)',
                        'borderRadius' => 6,
                    ],
                    [
                        'type' => 'line',
                        'label' => 'Target ('.$target.'%)',
                        'data' => array_fill(0, count($labels), $target),
                        'borderColor' => '#F47920',
                        'borderDash' => [6, 4],
                        'pointRadius' => 0,
                        'fill' => false,
                    ],
                ],
            ],
            'chart_options' => $this->lineOptions('%', 70, 100),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildInventoryAbc(?SpPlanRamonSnapshot $s): array
    {
        $hist = is_array($s?->historical_usage_matrix) ? $s->historical_usage_matrix : [];
        $columns = $hist['columns'] ?? [];
        $rows = $hist['rows'] ?? [];
        $totalRow = collect($rows)->firstWhere('label', 'TOTAL')['values'] ?? [];

        $liveV1 = [];
        $livePd = [];
        $abcLabels = ['A', 'B', 'C', 'D', 'E', 'X'];
        $grandValue = 0.0;
        $grandItems = 0;

        if (Schema::hasTable('sparepart_stocks')) {
            $agg = DB::table('sparepart_stocks')
                ->selectRaw("UPPER(COALESCE(NULLIF(mrp_type, ''), 'OTHER')) as mrp, UPPER(COALESCE(NULLIF(abc_indicator, ''), '-')) as abc, COUNT(*) as items, SUM(COALESCE(value_inventory, 0)) as val")
                ->groupBy('mrp', 'abc')
                ->get();

            $grandValue = (float) $agg->sum('val');
            $grandItems = (int) $agg->sum('items');

            foreach ($abcLabels as $abc) {
                $liveV1[] = round((float) ($agg->where('mrp', 'V1')->firstWhere('abc', $abc)->val ?? 0) / 1_000_000_000, 1);
                $livePd[] = round((float) ($agg->where('mrp', 'PD')->firstWhere('abc', $abc)->val ?? 0) / 1_000_000_000, 1);
            }
        }

        return [
            'grand_value_b' => round($grandValue / 1_000_000_000, 1),
            'grand_items' => $grandItems,
            'hist_columns' => $columns,
            'hist_rows' => $rows,
            'hist_totals' => $totalRow,
            'chart_data' => [
                'labels' => $abcLabels,
                'datasets' => [
                    [
                        'label' => 'V1 (Rp M)',
                        'data' => $liveV1,
                        'backgroundColor' => 'rgba(0,84,166,0.85)',
                        'borderRadius' => 6,
                    ],
                    [
                        'label' => 'PD (Rp M)',
                        'data' => $livePd,
                        'backgroundColor' => 'rgba(244,121,32,0.85)',
                        'borderRadius' => 6,
                    ],
                ],
            ],
            'chart_options' => $this->barOptions('Rp Miliar'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAgingMovement(?SpPlanRamonSnapshot $s): array
    {
        $aging = is_array($s?->aging_reference_matrix) ? $s->aging_reference_matrix : [];
        $slow = $aging['slow_moving'] ?? [];
        $non = $aging['non_moving'] ?? [];
        $ins = $aging['insurance'] ?? [];
        $red = $aging['movement_reductions'] ?? [];

        return [
            'as_of' => $aging['as_of'] ?? '-',
            'slow' => $slow,
            'non' => $non,
            'insurance' => $ins,
            'reductions' => $red,
            'chart_data' => [
                'labels' => array_merge(
                    array_map(static fn (array $r): string => 'B '.$r['bucket'], $slow),
                    array_map(static fn (array $r): string => 'C '.$r['bucket'], $non),
                ),
                'datasets' => [[
                    'label' => 'Nilai (Rp Miliar)',
                    'data' => array_merge(
                        array_column($slow, 'value_billion'),
                        array_column($non, 'value_billion'),
                    ),
                    'backgroundColor' => array_merge(
                        array_fill(0, count($slow), 'rgba(245,158,11,0.82)'),
                        array_fill(0, count($non), 'rgba(239,68,68,0.78)'),
                    ),
                    'borderRadius' => 6,
                ]],
            ],
            'chart_options' => $this->barOptions('Rp Miliar'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSixSlocSummary(): array
    {
        $cards = [];
        if (Schema::hasTable('sparepart_warehouses')) {
            $stockAgg = Schema::hasTable('sparepart_stocks')
                ? DB::table('sparepart_stocks')
                    ->selectRaw('sparepart_warehouse_id, COUNT(*) as sku, SUM(COALESCE(value_inventory, 0)) as val, SUM(CASE WHEN qty_boh < 0 THEN 1 ELSE 0 END) as neg')
                    ->groupBy('sparepart_warehouse_id')
                    ->get()
                    ->keyBy('sparepart_warehouse_id')
                : collect();

            foreach (SparepartWarehouse::query()->where('is_active', true)->orderBy('storage_location')->get() as $wh) {
                $a = $stockAgg->get($wh->id);
                $cards[] = [
                    'sloc' => $wh->storage_location,
                    'name' => $wh->name,
                    'group_code' => $wh->group_code,
                    'sku' => (int) ($a->sku ?? 0),
                    'value_b' => round((float) ($a->val ?? 0) / 1_000_000_000, 1),
                    'neg' => (int) ($a->neg ?? 0),
                ];
            }
        }

        return [
            'cards' => $cards,
            'total_sku' => array_sum(array_column($cards, 'sku')),
            'total_neg' => array_sum(array_column($cards, 'neg')),
            'total_value_b' => round(array_sum(array_column($cards, 'value_b')), 1),
        ];
    }

    /**
     * @return list<array{period: string, instruction: string, action_plan: string, status: string}>
     */
    private function buildBodInstructions(?SpPlanRamonSnapshot $s): array
    {
        return is_array($s?->bod_instructions) ? $s->bod_instructions : [];
    }

    /**
     * @return array<string, mixed>
     */
    private function barOptions(string $unitLabel, bool $horizontal = false): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'indexAxis' => $horizontal ? 'y' : 'x',
            'interaction' => [
                'mode' => 'index',
                'axis' => $horizontal ? 'y' : 'x',
                'intersect' => false,
            ],
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => ['usePointStyle' => true, 'padding' => 14],
                ],
            ],
            'scales' => [
                'x' => [
                    'beginAtZero' => $horizontal,
                    'grid' => ['display' => $horizontal],
                    'title' => ['display' => $horizontal, 'text' => $unitLabel],
                ],
                'y' => [
                    'beginAtZero' => ! $horizontal,
                    'title' => ['display' => ! $horizontal, 'text' => $unitLabel],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function lineOptions(string $unitLabel, ?float $min = null, ?float $max = null): array
    {
        $yScale = ['beginAtZero' => $min === null, 'title' => ['display' => true, 'text' => $unitLabel]];
        if ($min !== null) {
            $yScale['min'] = $min;
        }
        if ($max !== null) {
            $yScale['max'] = $max;
        }

        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => ['usePointStyle' => true, 'padding' => 14],
                ],
            ],
            'scales' => [
                'x' => ['grid' => ['display' => false]],
                'y' => $yScale,
            ],
        ];
    }
}
