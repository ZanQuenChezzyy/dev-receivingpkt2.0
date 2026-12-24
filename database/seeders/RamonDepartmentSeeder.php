<?php

namespace Database\Seeders;

use App\Models\SpPlanRamonSnapshot;
use App\Services\PortalAccessService;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RamonDepartmentSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::firstOrCreate([
            'name' => PortalAccessService::PERM_ACCESS_EXECUTIVE,
            'guard_name' => 'web',
        ]);

        // Role Executive PP&P — eksklusif dashboard eksekutif (read-only)
        $executiveRole = Role::firstOrCreate([
            'name' => PortalAccessService::ROLE_EXECUTIVE_PPP,
            'guard_name' => 'web',
        ]);
        $executiveRole->syncPermissions([
            PortalAccessService::PERM_ACCESS_EXECUTIVE,
        ]);

        // VP PP&P & Developer otomatis mendapat akses Executive Dashboard PP&P
        $vp = Role::firstOrCreate(['name' => PortalAccessService::ROLE_VP_PPP, 'guard_name' => 'web']);
        $vp->givePermissionTo(PortalAccessService::PERM_ACCESS_EXECUTIVE);

        $developer = Role::firstOrCreate(['name' => PortalAccessService::ROLE_DEVELOPER, 'guard_name' => 'web']);
        $developer->givePermissionTo(PortalAccessService::PERM_ACCESS_EXECUTIVE);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Perbarui/buat Snapshot Ramon D3 Desember 2026 dengan seluruh data slide lintas 4 unit + BOD
        SpPlanRamonSnapshot::query()->updateOrCreate(
            ['period_year' => 2026, 'period_month' => 12],
            [
                'as_of_date' => '2026-12-11',
                'label' => 'Desember 2026 (Ramon D3 14 Des 2026)',
                'is_active' => true,

                'pr_lead_time_avg_days' => 6.00,
                'pr_sla_target_days' => 7.00,
                'pr_issued_monthly' => 0,
                'pr_issued_ytd' => 0,
                'pr_within_sla_pct' => 100.00,

                'material_service_monthly_pct' => 88.89,
                'material_service_ytd_pct' => 88.89,
                'material_service_target_pct' => 90.00,

                'balance_actual_billion' => 939.00,
                'balance_target_billion' => 917.00,
                'balance_d1_target_billion' => 800.00,
                'balance_realization_pct' => 98.00,
                'balance_decrease_billion' => 672.00,
                'balance_increase_billion' => 636.00,

                'non_stock_decrease_billion' => 50.00,
                'nd_decrease_billion' => 2.50,

                'shp_evaluated_items' => 41275,
                'shp_total_items' => 44164,
                'shp_v1_to_pd_count' => 8052,
                'shp_v1_to_pd_saving_billion' => 134.00,
                'shp_pd_to_v1_count' => 2181,
                'shp_pd_to_v1_value_billion' => 64.50,
                'shp_to_obsolete_count' => 573,
                'shp_to_obsolete_value_billion' => 3.40,

                'catalog_reviewed_items' => 48636,
                'catalog_total_items' => 48636,
                'catalog_final_items' => 46765,
                'catalog_diff_items' => 108,
                'duplication_reviewed_items' => 857,
                'duplication_total_items' => 1856,

                // Slide 3: SLA Penerbitan PR
                'sla_pr_series' => [
                    'as_of' => 'November 2026',
                    'target_days' => 7,
                    'avg_days' => 6,
                    'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov'],
                    'monthly_days' => [6.2, 6.0, 5.8, 6.4, 6.1, 5.9, 6.0, 5.7, 6.3, 5.8, 6.0],
                    'accumulated_days' => [6.2, 6.1, 6.0, 6.1, 6.1, 6.1, 6.1, 6.0, 6.0, 6.0, 6.0],
                    'notes' => 'Rata-rata lead time penerbitan PR PKT yaitu 6 hari dari target SLA 7 hari.',
                ],

                // Slide 4 & 52: Pelayanan Material
                'material_service_series' => [
                    'as_of' => 'November 2026',
                    'target_pct' => 90.0,
                    'monthly_nov_pct' => 88.89,
                    'monthly_mei_pct' => 83.15,
                    'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov'],
                    'monthly_pct' => [87.4, 88.1, 86.9, 85.6, 83.15, 86.4, 88.0, 89.2, 87.8, 88.5, 88.89],
                    'accumulated_pct' => [87.4, 87.8, 87.5, 87.0, 86.2, 86.3, 86.5, 86.9, 87.0, 87.1, 87.3],
                    'notes' => 'Pelayanan material November 2026 sebesar 88,89% dari target 90% (Mei 2026: 83,15%).',
                ],

                // Slides 7-12 & 28: Bahan Baku NPK & Jadwal Kedatangan Kapal
                'npk_raw_materials' => [
                    'as_of' => '10 Desember 2026',
                    'materials' => [
                        [
                            'name' => 'DAP',
                            'boh' => 17340,
                            'safety_stock' => 7500,
                            'daily_usage' => 235,
                            'projection' => 21121,
                            'incoming_note' => '10.000 T (20 Jan 27) • MV Yangze 32',
                            'stockout_est' => '13 Feb 2027',
                        ],
                        [
                            'name' => 'CIRP',
                            'boh' => 7340,
                            'safety_stock' => 2000,
                            'daily_usage' => 0,
                            'projection' => 7340,
                            'incoming_note' => '-',
                            'stockout_est' => 'Aman',
                        ],
                        [
                            'name' => 'KCL Powder',
                            'boh' => 10197,
                            'safety_stock' => 7000,
                            'daily_usage' => 155,
                            'projection' => 15594,
                            'incoming_note' => '20.000* T (W2 Jan 27) • MV Emerald Bay',
                            'stockout_est' => '6 Feb 2027',
                        ],
                        [
                            'name' => 'KCL Flake',
                            'boh' => 6347,
                            'safety_stock' => 3000,
                            'daily_usage' => 62,
                            'projection' => 3393,
                            'incoming_note' => '8.000 T (27 Jan 27) • MV Flat',
                            'stockout_est' => '1 Feb 2027',
                        ],
                        [
                            'name' => 'ZA',
                            'boh' => 16841,
                            'safety_stock' => 3500,
                            'daily_usage' => 118,
                            'projection' => 14142,
                            'incoming_note' => '10.000 T (W4 Feb 27)',
                            'stockout_est' => 'Aman',
                        ],
                    ],
                    'vessels' => [
                        ['material' => 'DAP', 'qty_ton' => 10000, 'price_usd' => 920, 'seller' => 'Aditya Birla', 'origin' => 'Morocco', 'vessel' => 'MV Yangze 32', 'eta' => '20 Jan 27'],
                        ['material' => 'DAP', 'qty_ton' => 15000, 'price_usd' => null, 'seller' => '-', 'origin' => '-', 'vessel' => '-', 'eta' => 'W4 Feb 27'],
                        ['material' => 'DAP', 'qty_ton' => 10000, 'price_usd' => null, 'seller' => '-', 'origin' => '-', 'vessel' => '-', 'eta' => 'W3 Apr 27'],
                        ['material' => 'DAP', 'qty_ton' => 10000, 'price_usd' => null, 'seller' => '-', 'origin' => '-', 'vessel' => '-', 'eta' => 'W1 Jun 27'],
                        ['material' => 'DAP', 'qty_ton' => 10000, 'price_usd' => null, 'seller' => '-', 'origin' => '-', 'vessel' => '-', 'eta' => 'W4 Jul 27'],
                        ['material' => 'KCL Powder', 'qty_ton' => 20000, 'price_usd' => 416, 'seller' => 'Food Security Solution', 'origin' => 'Rusia', 'vessel' => 'MV Emerald Bay', 'eta' => 'W2 Jan 27'],
                        ['material' => 'KCL Powder', 'qty_ton' => 10000, 'price_usd' => null, 'seller' => '-', 'origin' => '-', 'vessel' => '-', 'eta' => 'W4 Apr 27'],
                        ['material' => 'KCL Powder', 'qty_ton' => 20000, 'price_usd' => null, 'seller' => '-', 'origin' => '-', 'vessel' => '-', 'eta' => 'W2 Jul 27'],
                        ['material' => 'KCL Flake', 'qty_ton' => 8000, 'price_usd' => 419.5, 'seller' => 'Redstone Resources', 'origin' => 'Rusia', 'vessel' => 'MV Flat', 'eta' => '27 Jan 27'],
                        ['material' => 'KCL Flake', 'qty_ton' => 8800, 'price_usd' => null, 'seller' => '-', 'origin' => '-', 'vessel' => '-', 'eta' => 'W1 Apr 27'],
                        ['material' => 'KCL Flake', 'qty_ton' => 8000, 'price_usd' => null, 'seller' => '-', 'origin' => '-', 'vessel' => '-', 'eta' => 'W4 Jul 27'],
                        ['material' => 'KCL Flake', 'qty_ton' => 8000, 'price_usd' => null, 'seller' => '-', 'origin' => '-', 'vessel' => '-', 'eta' => 'W3 Okt 27'],
                        ['material' => 'ZA', 'qty_ton' => 10000, 'price_usd' => null, 'seller' => '-', 'origin' => '-', 'vessel' => '-', 'eta' => 'W4 Feb 27'],
                        ['material' => 'ZA', 'qty_ton' => 10000, 'price_usd' => null, 'seller' => '-', 'origin' => '-', 'vessel' => '-', 'eta' => 'W2 Mei 27'],
                        ['material' => 'ZA', 'qty_ton' => 10000, 'price_usd' => null, 'seller' => '-', 'origin' => '-', 'vessel' => '-', 'eta' => 'W2 Jul 27'],
                        ['material' => 'ZA', 'qty_ton' => 10000, 'price_usd' => null, 'seller' => '-', 'origin' => '-', 'vessel' => '-', 'eta' => 'W3 Sep 27'],
                        ['material' => 'ZA', 'qty_ton' => 10000, 'price_usd' => null, 'seller' => '-', 'origin' => '-', 'vessel' => '-', 'eta' => 'W3 Des 27'],
                    ],
                ],

                // Slides 18-19: Item Concern Material Kritis
                'critical_materials' => [
                    'as_of' => '10 Desember 2026',
                    'notes' => 'H2SO4 konsumsi bulanan: 99.000 Kg/bln (safety stock 2 bln). Solar konsumsi bulanan: 60.000 L/bln (safety stock 2 bln).',
                    'items' => [
                        ['no' => 1, 'category' => 'Kimia', 'name' => 'Benfield Activator ACT-1', 'safety_stock' => '30 Drum', 'boh' => '0', 'qc' => '0', 'pr_po' => '2400042078 (50 Drum)', 'note' => 'Draft PO (PI)', 'user' => 'P2, P3', 'severity' => 'critical'],
                        ['no' => 2, 'category' => 'Kimia', 'name' => 'Potasium Vanadate (KVO3)', 'safety_stock' => '5.500 Kg', 'boh' => '0', 'qc' => '0', 'pr_po' => '5300067332 (2.500 Kg)', 'note' => 'ETA 02 Maret 2027', 'user' => 'P2, P3', 'severity' => 'critical'],
                        ['no' => 3, 'category' => 'Kimia', 'name' => 'Asam Sulfat (H2SO4)', 'safety_stock' => '200 Ton', 'boh' => '120 Ton', 'qc' => '0', 'pr_po' => '2400042615 (1.188 Ton)', 'note' => 'Review evaluasi teknis PP&P', 'user' => 'P1A–P6', 'severity' => 'warning'],
                        ['no' => 4, 'category' => 'Kimia', 'name' => 'Oxygen Scavanger', 'safety_stock' => '4.700 Kg', 'boh' => '864 Kg', 'qc' => '0', 'pr_po' => '2400042625 (6.650 Kg)', 'note' => 'Proses Tender', 'user' => 'P1A–P4', 'severity' => 'critical'],
                        ['no' => 5, 'category' => 'NPK', 'name' => 'DAP', 'safety_stock' => '7.500 Ton', 'boh' => '17.340 Ton', 'qc' => '-', 'pr_po' => '2400042994 (10.000 Ton)', 'note' => 'PR Realisasi • ETA 20 Jan 2027 • Est. Habis 13 Feb 2027', 'user' => 'P7', 'severity' => 'watch'],
                        ['no' => 6, 'category' => 'NPK', 'name' => 'KCL Powder', 'safety_stock' => '7.000 Ton', 'boh' => '10.197 Ton', 'qc' => '-', 'pr_po' => '2400042982 (10.000+10.000 Ton)', 'note' => 'PR Realisasi • ETA 30 Jan 2027 • Est. Habis 6 Feb 2027', 'user' => 'P7', 'severity' => 'warning'],
                        ['no' => 7, 'category' => 'NPK', 'name' => 'KCL Flake', 'safety_stock' => '3.000 Ton', 'boh' => '6.347 Ton', 'qc' => '-', 'pr_po' => '2400042981 (8.000 Ton)', 'note' => 'PR Realisasi • ETA 27 Jan 2027 • Est. Habis 1 Feb 2027', 'user' => 'P7', 'severity' => 'warning'],
                    ],
                ],

                // Slides 25-27: Stok Karung Urea & NPK + Top-Down 17 Jenis
                'sack_inventory' => [
                    'as_of' => '30 November 2026',
                    'urea' => [
                        'capacity' => 13500000,
                        'total_stock' => 12425730,
                        'value_billion' => 58.6,
                        'subsidi_total' => 6338664,
                        'non_subsidi_total' => 6087066,
                        'breakdown' => [
                            ['group' => 'Subsidi', 'label' => 'PIHC Granul', 'qty' => 5941469],
                            ['group' => 'Subsidi', 'label' => 'PIHC Prill', 'qty' => 397195],
                            ['group' => 'Non Subsidi', 'label' => 'Nitrea Prill Manual', 'qty' => 1998198],
                            ['group' => 'Non Subsidi', 'label' => 'Nitrea Granul Manual', 'qty' => 1277992],
                            ['group' => 'Non Subsidi', 'label' => 'Nitrea Prill Autobagging', 'qty' => 729600],
                            ['group' => 'Non Subsidi', 'label' => 'All DBNS Prill', 'qty' => 1679564],
                            ['group' => 'Non Subsidi', 'label' => 'All DBNS Granul', 'qty' => 401712],
                        ],
                    ],
                    'npk' => [
                        'capacity' => 5400000,
                        'total_stock' => 8199040,
                        'value_billion' => 31.0,
                        'subsidi_total' => 2653786,
                        'non_subsidi_total' => 5545254,
                        'breakdown' => [
                            ['group' => 'Subsidi', 'label' => 'NPK Phonska', 'qty' => 2108471],
                            ['group' => 'Subsidi', 'label' => 'NPK Kakao', 'qty' => 545315],
                            ['group' => 'Non Subsidi', 'label' => 'NPK Pelangi All Formula', 'qty' => 5545254],
                        ],
                    ],
                    'top_down' => [
                        ['jenis' => 'Subsidi', 'merk' => 'PIHC Granul', 'kemasan_kg' => '50', 'boh' => 5941469],
                        ['jenis' => 'Non Subsidi', 'merk' => 'NPK Pelangi All Formula', 'kemasan_kg' => '10-50', 'boh' => 5545254],
                        ['jenis' => 'Subsidi', 'merk' => 'NPK Phonska 15-10-12', 'kemasan_kg' => '50', 'boh' => 2108471],
                        ['jenis' => 'Non Subsidi', 'merk' => 'Nitrea Prill', 'kemasan_kg' => '50', 'boh' => 1998198],
                        ['jenis' => 'Non Subsidi', 'merk' => 'DBNS Prill', 'kemasan_kg' => '2', 'boh' => 1366848],
                        ['jenis' => 'Non Subsidi', 'merk' => 'Nitrea Granul', 'kemasan_kg' => '50', 'boh' => 1277992],
                        ['jenis' => 'Non Subsidi', 'merk' => 'Nitrea Prill (Auto Bagging)', 'kemasan_kg' => '50', 'boh' => 729600],
                        ['jenis' => 'Subsidi', 'merk' => 'NPK Kakao 14-12-16-4', 'kemasan_kg' => '50', 'boh' => 545315],
                        ['jenis' => 'Subsidi', 'merk' => 'PIHC Prill', 'kemasan_kg' => '50', 'boh' => 397195],
                        ['jenis' => 'Non Subsidi', 'merk' => 'DBNS Granul', 'kemasan_kg' => '5', 'boh' => 180578],
                        ['jenis' => 'Non Subsidi', 'merk' => 'DBNS Prill', 'kemasan_kg' => '5', 'boh' => 174434],
                        ['jenis' => 'Non Subsidi', 'merk' => 'DBNS Prill', 'kemasan_kg' => '10', 'boh' => 138182],
                        ['jenis' => 'Non Subsidi', 'merk' => 'DBNS Granul', 'kemasan_kg' => '2', 'boh' => 109350],
                        ['jenis' => 'Non Subsidi', 'merk' => 'DBNS Granul', 'kemasan_kg' => '20', 'boh' => 78880],
                        ['jenis' => 'Non Subsidi', 'merk' => 'DBNS Granul', 'kemasan_kg' => '10', 'boh' => 32624],
                        ['jenis' => 'Non Subsidi', 'merk' => 'DBNS Granul Plus Mikroba', 'kemasan_kg' => '20', 'boh' => 280],
                        ['jenis' => 'Non Subsidi', 'merk' => 'DBNS Prill', 'kemasan_kg' => '20', 'boh' => 100],
                    ],
                ],

                // Slides 20, 30 & 37+: Vendor Management & VPR
                'vendor_management' => [
                    'as_of' => '1 Desember 2026',
                    'total' => 6472,
                    'status' => [
                        ['label' => 'Active', 'count' => 3829, 'pct' => 59.16, 'color' => '#10B981'],
                        ['label' => 'Inactive', 'count' => 2351, 'pct' => 36.33, 'color' => '#94A3B8'],
                        ['label' => 'Suspend', 'count' => 60, 'pct' => 0.93, 'color' => '#F59E0B'],
                        ['label' => 'Blacklist', 'count' => 13, 'pct' => 0.20, 'color' => '#EF4444'],
                        ['label' => 'Deleted', 'count' => 219, 'pct' => 3.38, 'color' => '#475569'],
                    ],
                    'vpr_period' => '1 Januari – 31 Mei 2026',
                    'vpr_total' => 502,
                    'vpr' => [
                        ['label' => 'Biru (x ≥ 80)', 'count' => 164, 'pct' => 32.67, 'color' => '#0054A6'],
                        ['label' => 'Hijau (40 ≤ x < 80)', 'count' => 203, 'pct' => 40.44, 'color' => '#10B981'],
                        ['label' => 'Kuning (1 ≤ x < 40)', 'count' => 135, 'pct' => 26.89, 'color' => '#F59E0B'],
                    ],
                    'suspend_blacklist_history' => [
                        ['period' => '31 Des 2024', 'suspend' => 61, 'blacklist' => 2],
                        ['period' => '31 Des 2025', 'suspend' => 59, 'blacklist' => 7],
                        ['period' => '1 Des 2026', 'suspend' => 60, 'blacklist' => 13],
                    ],
                ],

                // Slide 35: SLA Penerimaan Barang & Jasa (Receiving)
                'receiving_sla_series' => [
                    'as_of' => 'November 2026',
                    'target_pct' => 95.0,
                    'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov'],
                    'barang_pct' => [96.2, 95.8, 97.1, 96.5, 95.9, 96.8, 97.4, 96.9, 97.0, 97.2, 97.5],
                    'jasa_pct' => [94.8, 95.2, 95.5, 94.9, 96.0, 95.8, 96.2, 96.4, 96.1, 96.5, 96.8],
                ],

                // Slide 32: Sentralisasi Pengadaan s.d. Mei 2026
                'procurement_centralization' => [
                    'as_of' => 's.d. Mei 2026',
                    'categories' => [
                        ['label' => 'PR Stock', 'period_2021_2025_b' => 18.70, 'period_2026_b' => 805.79],
                        ['label' => 'PR Non Stock', 'period_2021_2025_b' => 232.33, 'period_2026_b' => 46.65],
                        ['label' => 'PR Investasi (Brg & Jasa)', 'period_2021_2025_b' => 227.62, 'period_2026_b' => 167.12],
                        ['label' => 'PR Jasa', 'period_2021_2025_b' => 26.86, 'period_2026_b' => 217.16],
                    ],
                ],

                // Slides 22, 29, 31: BOD Instructions
                'bod_instructions' => [
                    [
                        'period' => 'Desember 2026',
                        'instruction' => 'Terkait pengadaan TA, agar dipastikan dan dimonitor proses pengadaannya dari awal hingga kedatangan barang serta dikoordinasikan dengan unit kerja terkait agar tidak terjadi double pengadaan.',
                        'action_plan' => 'Monitoring material TA dilakukan secara terintegrasi dengan beberapa departemen terkait dengan mempertimbangkan status masing-masing material.',
                        'status' => 'Closed',
                    ],
                    [
                        'period' => 'Oktober 2026',
                        'instruction' => 'Memastikan perencanaan investasi rutin disiapkan oleh unit kerja terkait pada tahun sebelumnya sehingga proses pengadaan hingga penerimaan barang selesai pada tahun berjalan.',
                        'action_plan' => 'MR/SR IR yang disubmit user pada tahun sebelumnya paralel diterbitkan PR U (dummy) sembari menunggu nomor aset dari Dep. Anggaran & Dep. Akuntansi.',
                        'status' => 'Closed',
                    ],
                    [
                        'period' => 'Februari 2026',
                        'instruction' => 'Target nilai persediaan D1 akhir tahun 2026 sebesar Rp 800 Miliar. Terus monitor penurunan nilai persediaan dan buat balansitas sparepart (awal, akhir, input, output).',
                        'action_plan' => 'Koordinasi bersama tim pemeliharaan untuk memonitor issued TA, issued rutin, dan pergerakan indikator ke insurance sesuai target.',
                        'status' => 'In Progress',
                    ],
                    [
                        'period' => 'Februari 2026',
                        'instruction' => 'Kategori VPR Kurang Baik (KB) terdapat 317 vendor. Tindak lanjuti dan laporkan progress bulanan vendor kategori Kurang Baik.',
                        'action_plan' => 'Dijadwalkan rapat dengan VM PI untuk membahas kembali parameter penilaian RFQ.',
                        'status' => 'In Progress',
                    ],
                ],
            ],
        );
    }
}
