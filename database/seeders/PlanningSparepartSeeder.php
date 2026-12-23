<?php

namespace Database\Seeders;

use App\Models\SpPlanRamonSnapshot;
use App\Models\SpPlanScpFund;
use App\Services\PortalAccessService;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PlanningSparepartSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            PortalAccessService::PERM_ACCESS_PLANNING_SPAREPART,
            'Manage Planning Sparepart',
            'Import Planning Sparepart',
            'Manage Ramon Snapshot',
            'Create Planning Sparepart Pr',
            'Update Planning Sparepart Investment',
        ];

        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        // 1. Developer — penuh seluruh izin sistem
        $developer = Role::firstOrCreate(['name' => PortalAccessService::ROLE_DEVELOPER, 'guard_name' => 'web']);
        $developer->givePermissionTo($permissions);

        // 2. VP PP&P — akses pantau lintas portal + lihat snapshot Ramon D3
        $vp = Role::firstOrCreate(['name' => PortalAccessService::ROLE_VP_PPP, 'guard_name' => 'web']);
        $vp->givePermissionTo([PortalAccessService::PERM_ACCESS_PLANNING_SPAREPART]);

        // 3. AVP Perencanaan Sparepart — akses penuh unit
        $avp = Role::firstOrCreate(['name' => PortalAccessService::ROLE_AVP_PERENCANAAN_SP, 'guard_name' => 'web']);
        $avp->syncPermissions($permissions);

        // 4. Admin Perencanaan Sparepart — kelola impor, master & snapshot Ramon D3
        $admin = Role::firstOrCreate(['name' => PortalAccessService::ROLE_ADMIN_PERENCANAAN_SP, 'guard_name' => 'web']);
        $admin->syncPermissions($permissions);

        // 5. Planner Perencanaan Sparepart — operasional ROL, MMM, Investasi Rutin & Progress PIC
        $planner = Role::firstOrCreate(['name' => PortalAccessService::ROLE_PLANNER_PERENCANAAN_SP, 'guard_name' => 'web']);
        $planner->syncPermissions([
            PortalAccessService::PERM_ACCESS_PLANNING_SPAREPART,
            'Create Planning Sparepart Pr',
            'Update Planning Sparepart Investment',
        ]);

        // 6. Drafter Perencanaan Sparepart — penyusunan draft PR & pembaruan operasional ROL/MMM/Investasi
        $drafter = Role::firstOrCreate(['name' => PortalAccessService::ROLE_DRAFTER_PERENCANAAN_SP, 'guard_name' => 'web']);
        $drafter->syncPermissions([
            PortalAccessService::PERM_ACCESS_PLANNING_SPAREPART,
            'Create Planning Sparepart Pr',
            'Update Planning Sparepart Investment',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Seed 6 Master Nomor Fund SCP dari sheet D NO. ASSET
        $funds = [
            ['plant_label' => 'SCP PABRIK K-2', 'fund_number' => 'D000B01805'],
            ['plant_label' => 'SCP PABRIK K-3', 'fund_number' => 'D000B01809'],
            ['plant_label' => 'SCP PABRIK POPKA', 'fund_number' => 'D000B01813'],
            ['plant_label' => 'SCP PABRIK K-4', 'fund_number' => 'D000B01817'],
            ['plant_label' => 'SCP PABRIK K-5', 'fund_number' => 'D000B01820'],
            ['plant_label' => 'ALL AREA D601', 'fund_number' => 'D000B01825'],
        ];

        foreach ($funds as $fund) {
            SpPlanScpFund::query()->updateOrCreate(
                ['plant_label' => $fund['plant_label']],
                ['fund_number' => $fund['fund_number'], 'is_active' => true],
            );
        }

        // Seed baseline Ramon D3 Desember 2026 (bersumber dari Copy of Ramon D3 Dept. PP&P, 14 Des 2026)
        SpPlanRamonSnapshot::query()->updateOrCreate(
            ['period_year' => 2026, 'period_month' => 12],
            [
                'as_of_date' => '2026-12-11',
                'label' => 'Desember 2026 (Ramon D3 14 Des 2026)',
                'is_active' => true,

                // Slide 3: SLA Penerbitan PR
                'pr_lead_time_avg_days' => 6.00,
                'pr_sla_target_days' => 7.00,
                'pr_issued_monthly' => 0,
                'pr_issued_ytd' => 0,
                'pr_within_sla_pct' => 100.00,

                // Slide 4: Pelayanan Material
                'material_service_monthly_pct' => 88.89,
                'material_service_ytd_pct' => 88.89,
                'material_service_target_pct' => 90.00,

                // Slide 5-6: Balansitas Sparepart
                'balance_actual_billion' => 939.00,
                'balance_target_billion' => 917.00,
                'balance_d1_target_billion' => 800.00,
                'balance_realization_pct' => 98.00,
                'balance_decrease_billion' => 672.00,
                'balance_increase_billion' => 636.00,

                // Slide 17: Item Concern Non-Stock & ND
                'non_stock_decrease_billion' => 50.00,
                'nd_decrease_billion' => 2.50,

                // Slide 37+: Stock Holding Policy (SHP)
                'shp_evaluated_items' => 41275,
                'shp_total_items' => 44164,
                'shp_v1_to_pd_count' => 8052,
                'shp_v1_to_pd_saving_billion' => 134.00,
                'shp_pd_to_v1_count' => 2181,
                'shp_pd_to_v1_value_billion' => 64.50,
                'shp_to_obsolete_count' => 573,
                'shp_to_obsolete_value_billion' => 3.40,

                // Slide 37+: Kataloging & Duplikasi Material
                'catalog_reviewed_items' => 48636,
                'catalog_total_items' => 48636,
                'catalog_final_items' => 46765,
                'catalog_diff_items' => 108,
                'duplication_reviewed_items' => 857,
                'duplication_total_items' => 1856,

                // Slide 24: Nilai Inventory Spareparts (Rp Miliar) Laju Pakai 2022 - Mei 2026
                'historical_usage_matrix' => [
                    'columns' => ['2022', '2023', '2024', '2025', 'Apr-26', 'Mei-26'],
                    'rows' => [
                        ['label' => 'Fast Moving', 'values' => [121, 116, 131, 161, 178, 174]],
                        ['label' => 'Slow Moving', 'values' => [235, 274, 273, 284, 269, 304]],
                        ['label' => 'Non Moving', 'values' => [313, 273, 239, 262, 218, 238]],
                        ['label' => 'New Item', 'values' => [58, 43, 32, 57, 43, 59]],
                        ['label' => 'Insurance', 'values' => [46, 17, 14, 0, 5, 4]],
                        ['label' => 'Obsolete', 'values' => [13, 0, 1, 7, 9, 9]],
                        ['label' => 'PD', 'values' => [118, 152, 186, 204, 174, 131]],
                        ['label' => 'TOTAL', 'values' => [904, 875, 879, 975, 896, 919]],
                    ],
                ],

                // Slides 36-37: Aging Slow Moving (B), Non Moving (C), Insurance (D) per 30 Nov 2026
                'aging_reference_matrix' => [
                    'as_of' => '30 November 2026',
                    'slow_moving' => [
                        ['bucket' => '<2 Tahun', 'items' => 3119, 'value_billion' => 112.44],
                        ['bucket' => '2 Tahun', 'items' => 2899, 'value_billion' => 105.42],
                        ['bucket' => '3 Tahun', 'items' => 2394, 'value_billion' => 71.32],
                        ['bucket' => '4 Tahun', 'items' => 1052, 'value_billion' => 36.16],
                        ['bucket' => '5 Tahun', 'items' => 1145, 'value_billion' => 33.87],
                    ],
                    'non_moving' => [
                        ['bucket' => '6 - 10 Tahun', 'items' => 2808, 'value_billion' => 68.48],
                        ['bucket' => '11 - 20 Tahun', 'items' => 5669, 'value_billion' => 63.27],
                        ['bucket' => '> 20 Tahun', 'items' => 7866, 'value_billion' => 73.68],
                    ],
                    'insurance' => [
                        ['bucket' => '< 1 Tahun', 'items' => 93, 'value_billion' => 3.40],
                        ['bucket' => '1 - 2 Tahun', 'items' => 122, 'value_billion' => 5.59],
                        ['bucket' => '3 Tahun', 'items' => 229, 'value_billion' => 2.87],
                    ],
                    'movement_reductions' => [
                        ['year' => '2023', 'value_billion' => -77.13],
                        ['year' => '2024', 'value_billion' => -72.38],
                        ['year' => '2025', 'value_billion' => -154.23],
                        ['year' => 'Nov 2026', 'value_billion' => -129.06],
                    ],
                ],

                'notes' => 'Data baseline dari presentasi Copy of Ramon D3 Dept. PP&P (14 Desember 2026). Perbarui secara berkala melalui menu Snapshot Bulanan Ramon D3.',
            ],
        );
    }
}
