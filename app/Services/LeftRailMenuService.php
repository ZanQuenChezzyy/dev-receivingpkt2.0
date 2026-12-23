<?php

namespace App\Services;

use App\Filament\Pages\AntreanPengirimanGudang;
use App\Filament\Pages\CombinedGrsVerificationUpload;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\EmailGrsSettings;
use App\Filament\Pages\LaporanBulananReceiving;
use App\Filament\Pages\LaporanMaterialDiambil;
use App\Filament\Pages\MonitoringMaterial;
use App\Filament\Pages\NonStockAgingMonitoring;
use App\Filament\Pages\ScanWarehouseTransmittal;
use App\Filament\PlanningNonSp\Pages\ChemicalPrCenter;
use App\Filament\PlanningNonSp\Pages\PlanningDashboard;
use App\Filament\PlanningNonSp\Resources\PlanningClarifications\PlanningClarificationResource;
use App\Filament\PlanningNonSp\Resources\PlanningMaterials\PlanningMaterialResource;
use App\Filament\PlanningNonSp\Resources\PlanningMrSrRequests\PlanningMrSrRequestResource;
use App\Filament\PlanningNonSp\Resources\PlanningPoReferences\PlanningPoReferenceResource;
use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\PlanningPurchaseRequisitionResource;
use App\Filament\PlanningNonSp\Resources\PlanningUnitPemintas\PlanningUnitPemintaResource;
use App\Filament\PlanningNonSp\Resources\PlanningVendors\PlanningVendorResource;
use App\Filament\PlanningSparepart\Pages\InvestmentRecapPage;
use App\Filament\PlanningSparepart\Pages\PicProgressPage;
use App\Filament\PlanningSparepart\Pages\PlanningSparepartDashboard;
use App\Filament\PlanningSparepart\Pages\SparepartInventoryOverviewPage;
use App\Filament\PlanningSparepart\Resources\AssetNumbers\AssetNumberResource;
use App\Filament\PlanningSparepart\Resources\InvestmentItems\InvestmentItemResource;
use App\Filament\PlanningSparepart\Resources\MmmRequests\MmmRequestResource;
use App\Filament\PlanningSparepart\Resources\RamonSnapshots\RamonSnapshotResource;
use App\Filament\PlanningSparepart\Resources\RolItems\RolItemResource;
use App\Filament\PlanningSparepart\Resources\RolPeriods\RolPeriodResource;
use App\Filament\PlanningSparepart\Resources\RotorEvaluations\RotorEvaluationResource;
use App\Filament\PlanningSparepart\Resources\ScpFunds\ScpFundResource;
use App\Filament\Resources\CalendarNotes\CalendarNoteResource;
use App\Filament\Resources\CashierTransmittals\CashierTransmittalResource;
use App\Filament\Resources\DeliveryOrderReceiptDetails\DeliveryOrderReceiptDetailResource;
use App\Filament\Resources\DeliveryOrderReceipts\DeliveryOrderReceiptResource;
use App\Filament\Resources\GrsRdtvs\GrsRdtvResource;
use App\Filament\Resources\InvoicingReceipts\InvoicingReceiptResource;
use App\Filament\Resources\LocationReceivings\LocationReceivingResource;
use App\Filament\Resources\MaterialIssues\MaterialIssueResource;
use App\Filament\Resources\MonitoringChemicals\MonitoringChemicalResource;
use App\Filament\Resources\MonitoringKarungs\MonitoringKarungResource;
use App\Filament\Resources\MonitoringNpks\MonitoringNpkResource;
use App\Filament\Resources\PicMaterialAssignments\PicMaterialAssignmentResource;
use App\Filament\Resources\PurchaseOrderIssueds\PurchaseOrderIssuedResource;
use App\Filament\Resources\RequestingUnits\RequestingUnitResource;
use App\Filament\Resources\Transmittals\TransmittalResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Vendors\VendorResource;
use App\Filament\Resources\WarehouseDeliveryBatches\WarehouseDeliveryBatchResource;
use App\Filament\Resources\WarehouseDestinations\WarehouseDestinationResource;
use App\Filament\Resources\WarehouseTransmittals\WarehouseTransmittalResource;
use App\Filament\SparepartWarehouse\Pages\ScanReceiveTransmittal;
use App\Filament\SparepartWarehouse\Pages\SparepartDashboard;
use App\Filament\SparepartWarehouse\Resources\ReceivingMaterialIssues\ReceivingMaterialIssueResource;
use App\Filament\SparepartWarehouse\Resources\SparepartIssuedHistories\SparepartIssuedHistoryResource;
use App\Filament\SparepartWarehouse\Resources\SparepartLoanReceipts\SparepartLoanReceiptResource;
use App\Filament\SparepartWarehouse\Resources\SparepartReceipts\SparepartReceiptResource;
use App\Filament\SparepartWarehouse\Resources\SparepartRoutineIssues\SparepartRoutineIssueResource;
use App\Filament\SparepartWarehouse\Resources\SparepartStockCards\SparepartStockCardResource;
use App\Filament\SparepartWarehouse\Resources\SparepartStocks\SparepartStockResource;
use App\Filament\SparepartWarehouse\Resources\SparepartTaIssues\SparepartTaIssueResource;
use App\Filament\SparepartWarehouse\Resources\SparepartWarehouses\SparepartWarehouseResource;
use App\Models\User;
use Filament\Facades\Filament;

class LeftRailMenuService
{
    public const string DASHBOARD_KEY = 'dashboard';

    public const int MAX_CUSTOM_SHORTCUTS = 8;

    /**
     * Daftar kunci shortcut bawaan (di luar Dashboard yang selalu terkunci di urutan pertama).
     *
     * @return list<string>
     */
    public function defaultShortcutKeys(): array
    {
        if ($this->isPlanningNonSpPanel()) {
            return [
                'planning_prs',
                'chemical_pr_center',
                'planning_materials',
                'planning_mr_srs',
                'planning_clarifications',
                'planning_users',
            ];
        }

        if ($this->isPlanningSparepartPanel()) {
            return [
                'sp_plan_rol_items',
                'sp_plan_mmm_requests',
                'sp_plan_pic_progress',
                'sp_plan_investments',
                'sp_plan_investment_recap',
                'sp_plan_ramon_snapshots',
                'sp_plan_users',
            ];
        }

        if ($this->isPlanningSparepartPanel()) {
            $url = (string) (Filament::getHomeUrl() ?: url('/perencanaan-sparepart'));
            try {
                if (class_exists(PlanningSparepartDashboard::class)) {
                    $url = (string) PlanningSparepartDashboard::getUrl();
                }
            } catch (\Throwable) {
                // Fallback ke Filament::getHomeUrl()
            }

            return [
                'key' => self::DASHBOARD_KEY,
                'label' => __('Dashboard'),
                'url' => $url,
                'icon' => 'heroicon-o-home',
            ];
        }

        if ($this->isSparepartWarehousePanel()) {
            return [
                'sparepart_scan_receive',
                'sparepart_stocks',
                'sparepart_stock_cards',
                'sparepart_routine_issues',
                'sparepart_ta_issues',
                'sparepart_loans',
                'sparepart_users',
            ];
        }

        return [
            'delivery_order_receipts',
            'grs_rdtvs',
            'combined_grs_upload',
            'invoicing_receipts',
            'scan_warehouse_transmittal',
            'non_stock_aging',
            'users',
        ];
    }

    /**
     * Katalog lengkap menu Admin Panel yang dapat dipilih oleh user untuk Navigasi Kiri.
     *
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     group: string,
     *     class: class-string,
     *     icon: string,
     *     exact: bool,
     *     locked: bool
     * }>
     */
    public function catalog(): array
    {
        if ($this->isPlanningNonSpPanel()) {
            return $this->planningNonSpCatalog();
        }

        if ($this->isPlanningSparepartPanel()) {
            return $this->planningSparepartCatalog();
        }

        if ($this->isPlanningSparepartPanel()) {
            $url = (string) (Filament::getHomeUrl() ?: url('/perencanaan-sparepart'));
            try {
                if (class_exists(PlanningSparepartDashboard::class)) {
                    $url = (string) PlanningSparepartDashboard::getUrl();
                }
            } catch (\Throwable) {
                // Fallback ke Filament::getHomeUrl()
            }

            return [
                'key' => self::DASHBOARD_KEY,
                'label' => __('Dashboard'),
                'url' => $url,
                'icon' => 'heroicon-o-home',
            ];
        }

        if ($this->isSparepartWarehousePanel()) {
            return $this->sparepartWarehouseCatalog();
        }

        $items = [
            [
                'key' => self::DASHBOARD_KEY,
                'label' => __('Dashboard'),
                'group' => __('Utama'),
                'class' => Dashboard::class,
                'icon' => 'heroicon-o-home',
                'exact' => true,
                'locked' => true,
            ],
            // Penerimaan & QC
            [
                'key' => 'delivery_order_receipts',
                'label' => __('Penerimaan DO'),
                'group' => __('Penerimaan & QC'),
                'class' => DeliveryOrderReceiptResource::class,
                'icon' => 'heroicon-o-truck',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'delivery_order_receipt_details',
                'label' => __('Detail Penerimaan DO'),
                'group' => __('Penerimaan & QC'),
                'class' => DeliveryOrderReceiptDetailResource::class,
                'icon' => 'heroicon-o-list-bullet',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'monitoring_material',
                'label' => __('Monitoring Material'),
                'group' => __('Penerimaan & QC'),
                'class' => MonitoringMaterial::class,
                'icon' => 'heroicon-o-cube',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'monitoring_chemical',
                'label' => __('Monitoring Chemical'),
                'group' => __('Penerimaan & QC'),
                'class' => MonitoringChemicalResource::class,
                'icon' => 'heroicon-o-beaker',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'monitoring_npk',
                'label' => __('Monitoring NPK'),
                'group' => __('Penerimaan & QC'),
                'class' => MonitoringNpkResource::class,
                'icon' => 'heroicon-o-circle-stack',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'grs_rdtvs',
                'label' => __('GRS & RDTV'),
                'group' => __('Penerimaan & QC'),
                'class' => GrsRdtvResource::class,
                'icon' => 'heroicon-o-document-check',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'transmittals',
                'label' => __('Pengajuan QC'),
                'group' => __('Penerimaan & QC'),
                'class' => TransmittalResource::class,
                'icon' => 'heroicon-o-paper-airplane',
                'exact' => false,
                'locked' => false,
            ],
            // Invoice & Verifikasi
            [
                'key' => 'invoicing_receipts',
                'label' => __('Invoice Barang'),
                'group' => __('Invoice'),
                'class' => InvoicingReceiptResource::class,
                'icon' => 'heroicon-o-receipt-percent',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'combined_grs_upload',
                'label' => __('Upload Gabungan GRS/RDTV'),
                'group' => __('Invoice'),
                'class' => CombinedGrsVerificationUpload::class,
                'icon' => 'heroicon-o-arrow-up-tray',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'cashier_transmittals',
                'label' => __('Transmittal Kasir'),
                'group' => __('Invoice'),
                'class' => CashierTransmittalResource::class,
                'icon' => 'heroicon-o-banknotes',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'monitoring_karung',
                'label' => __('Monitoring Karung'),
                'group' => __('Invoice'),
                'class' => MonitoringKarungResource::class,
                'icon' => 'heroicon-o-archive-box',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'email_grs_settings',
                'label' => __('Template Email GRS/RDTV'),
                'group' => __('Invoice'),
                'class' => EmailGrsSettings::class,
                'icon' => 'heroicon-o-envelope',
                'exact' => false,
                'locked' => false,
            ],
            // Gudang & Monitoring
            [
                'key' => 'scan_warehouse_transmittal',
                'label' => __('Scan Transmittal Gudang'),
                'group' => __('Gudang & Monitoring'),
                'class' => ScanWarehouseTransmittal::class,
                'icon' => 'heroicon-o-qr-code',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'warehouse_transmittals',
                'label' => __('Transmittal Gudang'),
                'group' => __('Gudang & Monitoring'),
                'class' => WarehouseTransmittalResource::class,
                'icon' => 'heroicon-o-document-text',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'warehouse_delivery_batches',
                'label' => __('Master MB51'),
                'group' => __('Gudang & Monitoring'),
                'class' => WarehouseDeliveryBatchResource::class,
                'icon' => 'heroicon-o-table-cells',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'antrean_pengiriman',
                'label' => __('Antrean Pengiriman'),
                'group' => __('Gudang & Monitoring'),
                'class' => AntreanPengirimanGudang::class,
                'icon' => 'heroicon-o-queue-list',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'material_issues',
                'label' => __('Material Issue (MIR)'),
                'group' => __('Gudang & Monitoring'),
                'class' => MaterialIssueResource::class,
                'icon' => 'heroicon-o-arrow-right-start-on-rectangle',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'non_stock_aging',
                'label' => __('Aging Material Non-Stock & PD'),
                'group' => __('Gudang & Monitoring'),
                'class' => NonStockAgingMonitoring::class,
                'icon' => 'heroicon-o-clock',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'requesting_units',
                'label' => __('Unit Peminta & PIC'),
                'group' => __('Gudang & Monitoring'),
                'class' => RequestingUnitResource::class,
                'icon' => 'heroicon-o-user-group',
                'exact' => false,
                'locked' => false,
            ],
            // Laporan
            [
                'key' => 'laporan_bulanan',
                'label' => __('Laporan Bulanan'),
                'group' => __('Laporan'),
                'class' => LaporanBulananReceiving::class,
                'icon' => 'heroicon-o-chart-bar',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'laporan_material_diambil',
                'label' => __('Laporan Material Diambil'),
                'group' => __('Laporan'),
                'class' => LaporanMaterialDiambil::class,
                'icon' => 'heroicon-o-clipboard-document-list',
                'exact' => false,
                'locked' => false,
            ],
            // Master & Sistem
            [
                'key' => 'purchase_order_issueds',
                'label' => __('Purchase Order Terbit'),
                'group' => __('Data Master & Sistem'),
                'class' => PurchaseOrderIssuedResource::class,
                'icon' => 'heroicon-o-document-duplicate',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'vendors',
                'label' => __('Data Vendor'),
                'group' => __('Data Master & Sistem'),
                'class' => VendorResource::class,
                'icon' => 'heroicon-o-building-office',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'warehouse_destinations',
                'label' => __('Gudang Tujuan'),
                'group' => __('Data Master & Sistem'),
                'class' => WarehouseDestinationResource::class,
                'icon' => 'heroicon-o-map-pin',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'location_receivings',
                'label' => __('Lokasi Receiving'),
                'group' => __('Data Master & Sistem'),
                'class' => LocationReceivingResource::class,
                'icon' => 'heroicon-o-building-office-2',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'calendar_notes',
                'label' => __('Catatan Kalender'),
                'group' => __('Data Master & Sistem'),
                'class' => CalendarNoteResource::class,
                'icon' => 'heroicon-o-calendar-days',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'pic_material_assignments',
                'label' => __('Aturan PIC Material'),
                'group' => __('Data Master & Sistem'),
                'class' => PicMaterialAssignmentResource::class,
                'icon' => 'heroicon-o-identification',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'users',
                'label' => __('Daftar Pengguna'),
                'group' => __('Data Master & Sistem'),
                'class' => UserResource::class,
                'icon' => 'heroicon-o-user-group',
                'exact' => false,
                'locked' => false,
            ],
        ];

        $indexed = [];
        foreach ($items as $item) {
            $indexed[$item['key']] = $item;
        }

        return $indexed;
    }

    /**
     * Mengembalikan seluruh menu kustomisasi yang boleh diakses user saat ini (tanpa Dashboard yang terkunci).
     *
     * @return array<string, array{key: string, label: string, group: string, url: string, icon: string, exact: bool, locked: bool}>
     */
    public function availableCustomizableItems(): array
    {
        $catalog = $this->catalog();
        $accessible = [];

        foreach ($catalog as $key => $item) {
            if ($item['locked']) {
                continue;
            }

            $resolved = $this->resolveCatalogItem($item);
            if ($resolved !== null) {
                $accessible[$key] = $resolved;
            }
        }

        return $accessible;
    }

    /**
     * Mengelompokkan menu yang dapat dikustomisasi berdasarkan kategori untuk modal pengaturan.
     *
     * @return array<string, list<array{key: string, label: string, group: string, url: string, icon: string, exact: bool, locked: bool}>>
     */
    public function availableGroupedByCategory(): array
    {
        $grouped = [];
        foreach ($this->availableCustomizableItems() as $item) {
            $grouped[$item['group']][] = $item;
        }

        return $grouped;
    }

    /**
     * Mengembalikan daftar kunci shortcut aktif (non-dashboard) milik user,
     * memakai pilihan tersimpan (bila ada) atau daftar bawaan.
     *
     * @return list<string>
     */
    public function getSelectedCustomKeys(?User $user): array
    {
        $available = $this->availableCustomizableItems();
        $saved = $user?->left_rail_shortcuts;

        if (is_array($saved)) {
            $sanitizedSaved = $this->sanitizeShortcutKeys($saved, array_keys($available));
            if ($sanitizedSaved !== [] || (! $this->isPlanningNonSpPanel() && ! $this->isSparepartWarehousePanel())) {
                return $sanitizedSaved;
            }
        }

        return $this->sanitizeShortcutKeys($this->defaultShortcutKeys(), array_keys($available));
    }

    /**
     * Membersihkan daftar kunci pilihan user: menghapus 'dashboard' (karena selalu terkunci),
     * menghapus duplikat/menu tanpa akses, dan membatasi hingga MAX_CUSTOM_SHORTCUTS.
     *
     * @param  array<int, mixed>  $keys
     * @param  list<string>|null  $allowedKeys
     * @return list<string>
     */
    public function sanitizeShortcutKeys(array $keys, ?array $allowedKeys = null): array
    {
        $allowedLookup = array_flip($allowedKeys ?? array_keys($this->availableCustomizableItems()));
        $clean = [];
        $seen = [];

        foreach ($keys as $rawKey) {
            if (! is_string($rawKey)) {
                continue;
            }

            $key = trim($rawKey);
            if ($key === '' || $key === self::DASHBOARD_KEY) {
                continue;
            }

            if (! isset($allowedLookup[$key]) || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $clean[] = $key;

            if (count($clean) >= self::MAX_CUSTOM_SHORTCUTS) {
                break;
            }
        }

        return $clean;
    }

    /**
     * Menyusun daftar akhir tombol Rail Kiri: Dashboard SELALU terkunci di posisi pertama,
     * diikuti shortcut pilihan user sesuai urutan dan hak akses.
     *
     * @return list<array{key: string, label: string, url: string, icon: string, active: bool, locked: bool}>
     */
    public function resolveRailLinks(?User $user, ?string $currentUrl = null): array
    {
        $normCurrent = rtrim($currentUrl ?? url()->current(), '/');
        $links = [];

        // 1. Dashboard wajib di posisi pertama dan selalu terkunci
        $dashboardItem = $this->resolveDashboardItem();
        $dashNorm = rtrim($dashboardItem['url'], '/');
        $links[] = [
            'key' => self::DASHBOARD_KEY,
            'label' => $dashboardItem['label'],
            'short_label' => __('Dashboard'),
            'url' => $dashboardItem['url'],
            'icon' => $dashboardItem['icon'],
            'active' => $normCurrent === $dashNorm,
            'locked' => true,
        ];

        // 2. Shortcut kustomisasi milik user
        $available = $this->availableCustomizableItems();
        $selectedKeys = $this->getSelectedCustomKeys($user);

        foreach ($selectedKeys as $key) {
            if (! isset($available[$key])) {
                continue;
            }

            $item = $available[$key];
            $itemNorm = rtrim($item['url'], '/');
            $isActive = $item['exact']
                ? $normCurrent === $itemNorm
                : ($normCurrent === $itemNorm || str_starts_with($normCurrent, $itemNorm.'/'));

            $links[] = [
                'key' => $item['key'],
                'label' => $item['label'],
                'short_label' => $this->shortLabelFor($item['key'], $item['label']),
                'url' => $item['url'],
                'icon' => $item['icon'],
                'active' => $isActive,
                'locked' => false,
            ];
        }

        return $links;
    }

    /**
     * Mengembalikan label ringkas untuk slot bottom navigation mobile agar tidak terpotong di layar sempit.
     */
    public function shortLabelFor(string $key, string $fallbackLabel): string
    {
        return match ($key) {
            self::DASHBOARD_KEY => __('Dashboard'),
            'delivery_order_receipts' => __('DO'),
            'delivery_order_receipt_details' => __('Detail DO'),
            'monitoring_material' => __('Material'),
            'monitoring_chemical' => __('Chemical'),
            'monitoring_npk' => __('NPK'),
            'grs_rdtvs' => __('GRS'),
            'transmittals' => __('QC'),
            'invoicing_receipts' => __('Invoice'),
            'combined_grs_upload' => __('Upload'),
            'cashier_transmittals' => __('Kasir'),
            'monitoring_karung' => __('Karung'),
            'email_grs_settings' => __('Email'),
            'scan_warehouse_transmittal' => __('Scan'),
            'warehouse_transmittals' => __('Transmittal'),
            'warehouse_delivery_batches' => __('MB51'),
            'antrean_pengiriman' => __('Antrean'),
            'material_issues' => __('MIR'),
            'non_stock_aging' => __('Aging'),
            'requesting_units' => __('Unit'),
            'laporan_bulanan' => __('Bulanan'),
            'laporan_material_diambil' => __('Diambil'),
            'purchase_order_issueds' => __('PO'),
            'vendors' => __('Vendor'),
            'warehouse_destinations' => __('Gudang'),
            'location_receivings' => __('Lokasi'),
            'calendar_notes' => __('Kalender'),
            'pic_material_assignments' => __('PIC'),
            'users' => __('Pengguna'),
            'planning_prs' => __('Pusat PR'),
            'chemical_pr_center' => __('Kimia'),
            'planning_materials' => __('Stok ROP'),
            'planning_mr_srs' => __('MR / SR'),
            'planning_clarifications' => __('Klarifikasi'),
            'planning_units' => __('Unit Kerja'),
            'planning_vendors' => __('Rekanan'),
            'planning_po_refs' => __('Ref. PO'),
            'planning_users' => __('Pengguna'),
            'sparepart_scan_receive' => __('Scan'),
            'sparepart_stocks' => __('Stok'),
            'sparepart_stock_cards' => __('Kartu'),
            'sparepart_receipts' => __('Terima'),
            'sparepart_loans' => __('Pinjam'),
            'sparepart_routine_issues' => __('Rutin'),
            'sparepart_ta_issues' => __('TA'),
            'sparepart_histories' => __('Issued'),
            'sparepart_receiving_mir' => __('MIR Recv'),
            'sparepart_warehouses' => __('Gudang'),
            'sparepart_calendar_notes' => __('Kalender'),
            'planning_calendar_notes' => __('Kalender'),
            'sp_plan_rol_items' => __('ROL'),
            'sp_plan_mmm_requests' => __('MMM'),
            'sp_plan_pic_progress' => __('PIC'),
            'sp_plan_rotor' => __('Rotor'),
            'sp_plan_assets' => __('Asset'),
            'sp_plan_investments' => __('Invest'),
            'sp_plan_investment_recap' => __('Rekap'),
            'sp_plan_ramon_snapshots' => __('Ramon'),
            'sp_plan_periods' => __('Periode'),
            'sp_plan_funds' => __('Fund'),
            'sp_plan_inventory' => __('Stok'),
            'sp_plan_calendar_notes' => __('Kalender'),
            'sp_plan_users' => __('Pengguna'),
            'sparepart_users' => __('Pengguna'),
            default => str($fallbackLabel)->before(' ')->limit(10, '')->toString(),
        };
    }

    /**
     * @return array{key: string, label: string, url: string, icon: string}
     */
    public function resolveDashboardItem(): array
    {
        if ($this->isPlanningNonSpPanel()) {
            $url = (string) (Filament::getHomeUrl() ?: url('/perencanaan-non-sp'));
            try {
                if (class_exists(PlanningDashboard::class)) {
                    $url = (string) PlanningDashboard::getUrl();
                }
            } catch (\Throwable) {
                // Fallback ke Filament::getHomeUrl()
            }

            return [
                'key' => self::DASHBOARD_KEY,
                'label' => __('Dashboard'),
                'url' => $url,
                'icon' => 'heroicon-o-home',
            ];
        }

        if ($this->isPlanningSparepartPanel()) {
            $url = (string) (Filament::getHomeUrl() ?: url('/perencanaan-sparepart'));
            try {
                if (class_exists(PlanningSparepartDashboard::class)) {
                    $url = (string) PlanningSparepartDashboard::getUrl();
                }
            } catch (\Throwable) {
                // Fallback ke Filament::getHomeUrl()
            }

            return [
                'key' => self::DASHBOARD_KEY,
                'label' => __('Dashboard'),
                'url' => $url,
                'icon' => 'heroicon-o-home',
            ];
        }

        if ($this->isSparepartWarehousePanel()) {
            $url = (string) (Filament::getHomeUrl() ?: url('/pergudangan-sparepart'));
            try {
                if (class_exists(SparepartDashboard::class)) {
                    $url = (string) SparepartDashboard::getUrl();
                }
            } catch (\Throwable) {
                // Fallback ke Filament::getHomeUrl()
            }

            return [
                'key' => self::DASHBOARD_KEY,
                'label' => __('Dashboard'),
                'url' => $url,
                'icon' => 'heroicon-o-home',
            ];
        }

        $url = (string) (Filament::getHomeUrl() ?: url('/receiving'));
        try {
            if (class_exists(Dashboard::class)) {
                $url = (string) Dashboard::getUrl();
            }
        } catch (\Throwable) {
            // Fallback ke Filament::getHomeUrl()
        }

        return [
            'key' => self::DASHBOARD_KEY,
            'label' => __('Dashboard'),
            'url' => $url,
            'icon' => 'heroicon-o-home',
        ];
    }

    protected function isPlanningNonSpPanel(): bool
    {
        return Filament::getCurrentPanel()?->getId() === PortalAccessService::PANEL_PLANNING_NON_SP;
    }

    protected function isPlanningSparepartPanel(): bool
    {
        return Filament::getCurrentPanel()?->getId() === PortalAccessService::PANEL_PLANNING_SPAREPART;
    }

    protected function isSparepartWarehousePanel(): bool
    {
        return Filament::getCurrentPanel()?->getId() === PortalAccessService::PANEL_WAREHOUSE_SPAREPART;
    }

    /**
     * Katalog pintasan Navigasi Kiri khusus Portal Unit Pergudangan Sparepart.
     *
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     group: string,
     *     class: class-string,
     *     icon: string,
     *     exact: bool,
     *     locked: bool
     * }>
     */
    protected function sparepartWarehouseCatalog(): array
    {
        $items = [
            [
                'key' => self::DASHBOARD_KEY,
                'label' => __('Dashboard'),
                'group' => __('Ringkasan'),
                'class' => SparepartDashboard::class,
                'icon' => 'heroicon-o-home',
                'exact' => true,
                'locked' => true,
            ],
            [
                'key' => 'sparepart_scan_receive',
                'label' => __('Scan Terima Transmittal'),
                'group' => __('Penerimaan & Serah Terima'),
                'class' => ScanReceiveTransmittal::class,
                'icon' => 'heroicon-o-qr-code',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sparepart_receipts',
                'label' => __('Daftar Penerimaan Barang'),
                'group' => __('Penerimaan & Serah Terima'),
                'class' => SparepartReceiptResource::class,
                'icon' => 'heroicon-o-inbox-arrow-down',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sparepart_loans',
                'label' => __('Penerimaan Peminjaman User'),
                'group' => __('Penerimaan & Serah Terima'),
                'class' => SparepartLoanReceiptResource::class,
                'icon' => 'heroicon-o-arrows-right-left',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sparepart_stocks',
                'label' => __('Stok Barang per Gudang'),
                'group' => __('Stok & Inventaris'),
                'class' => SparepartStockResource::class,
                'icon' => 'heroicon-o-archive-box',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sparepart_stock_cards',
                'label' => __('Kartu Stok (Mutasi)'),
                'group' => __('Stok & Inventaris'),
                'class' => SparepartStockCardResource::class,
                'icon' => 'heroicon-o-clipboard-document-list',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sparepart_routine_issues',
                'label' => __('Pengambilan Rutin (Aktif)'),
                'group' => __('Pengeluaran (MIR)'),
                'class' => SparepartRoutineIssueResource::class,
                'icon' => 'heroicon-o-arrow-right-start-on-rectangle',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sparepart_ta_issues',
                'label' => __('Pengambilan TA (Aktif)'),
                'group' => __('Pengeluaran (MIR)'),
                'class' => SparepartTaIssueResource::class,
                'icon' => 'heroicon-o-wrench-screwdriver',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sparepart_histories',
                'label' => __('Riwayat Issued Rutin & TA'),
                'group' => __('Pengeluaran (MIR)'),
                'class' => SparepartIssuedHistoryResource::class,
                'icon' => 'heroicon-o-archive-box-arrow-down',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sparepart_receiving_mir',
                'label' => __('MIR Receiving'),
                'group' => __('Pengeluaran (MIR)'),
                'class' => ReceivingMaterialIssueResource::class,
                'icon' => 'heroicon-o-clipboard-document-list',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sparepart_warehouses',
                'label' => __('Master Gudang & SLoc'),
                'group' => __('Data Master'),
                'class' => SparepartWarehouseResource::class,
                'icon' => 'heroicon-o-building-storefront',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sparepart_calendar_notes',
                'label' => __('Catatan Kalender'),
                'group' => __('Data Master'),
                'class' => CalendarNoteResource::class,
                'icon' => 'heroicon-o-calendar-days',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sparepart_users',
                'label' => __('Daftar Pengguna'),
                'group' => __('Pengguna & Profil'),
                'class' => UserResource::class,
                'icon' => 'heroicon-o-user-group',
                'exact' => false,
                'locked' => false,
            ],
        ];

        $indexed = [];
        foreach ($items as $item) {
            $indexed[$item['key']] = $item;
        }

        return $indexed;
    }

    /**
     * Katalog pintasan Navigasi Kiri khusus Portal Unit Perencanaan Sparepart.
     *
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     group: string,
     *     class: class-string,
     *     icon: string,
     *     exact: bool,
     *     locked: bool
     * }>
     */
    protected function planningSparepartCatalog(): array
    {
        $items = [
            [
                'key' => self::DASHBOARD_KEY,
                'label' => __('Dashboard'),
                'group' => __('Ringkasan'),
                'class' => PlanningSparepartDashboard::class,
                'icon' => 'heroicon-o-home',
                'exact' => true,
                'locked' => true,
            ],
            [
                'key' => 'sp_plan_rol_items',
                'label' => __('ROL Sparepart'),
                'group' => __('Operasional Mingguan'),
                'class' => RolItemResource::class,
                'icon' => 'heroicon-o-wrench-screwdriver',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sp_plan_mmm_requests',
                'label' => __('Pengajuan MMM (WO)'),
                'group' => __('Operasional Mingguan'),
                'class' => MmmRequestResource::class,
                'icon' => 'heroicon-o-clipboard-document-check',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sp_plan_pic_progress',
                'label' => __('Laporan Progress PIC'),
                'group' => __('Operasional Mingguan'),
                'class' => PicProgressPage::class,
                'icon' => 'heroicon-o-chart-bar',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sp_plan_rotor',
                'label' => __('Evaluasi Tim Rotor'),
                'group' => __('Kontrol & Cross-Check'),
                'class' => RotorEvaluationResource::class,
                'icon' => 'heroicon-o-cog-6-tooth',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sp_plan_assets',
                'label' => __('Nomor Asset & Fund (ABC-D)'),
                'group' => __('Kontrol & Cross-Check'),
                'class' => AssetNumberResource::class,
                'icon' => 'heroicon-o-identification',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sp_plan_investments',
                'label' => __('Monitoring Investasi Rutin'),
                'group' => __('Investasi Rutin'),
                'class' => InvestmentItemResource::class,
                'icon' => 'heroicon-o-banknotes',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sp_plan_investment_recap',
                'label' => __('Rekap UKPA & Progress'),
                'group' => __('Investasi Rutin'),
                'class' => InvestmentRecapPage::class,
                'icon' => 'heroicon-o-table-cells',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sp_plan_ramon_snapshots',
                'label' => __('Snapshot Bulanan Ramon D3'),
                'group' => __('Ramon D3'),
                'class' => RamonSnapshotResource::class,
                'icon' => 'heroicon-o-presentation-chart-bar',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sp_plan_periods',
                'label' => __('Periode Snapshot ROL'),
                'group' => __('Data Master'),
                'class' => RolPeriodResource::class,
                'icon' => 'heroicon-o-clock',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sp_plan_funds',
                'label' => __('Master Fund SCP'),
                'group' => __('Data Master'),
                'class' => ScpFundResource::class,
                'icon' => 'heroicon-o-key',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sp_plan_inventory',
                'label' => __('Stok Gudang 6 SLoc (Read-Only)'),
                'group' => __('Data Master'),
                'class' => SparepartInventoryOverviewPage::class,
                'icon' => 'heroicon-o-archive-box',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sp_plan_calendar_notes',
                'label' => __('Catatan Kalender'),
                'group' => __('Data Master'),
                'class' => CalendarNoteResource::class,
                'icon' => 'heroicon-o-calendar-days',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'sp_plan_users',
                'label' => __('Daftar Pengguna'),
                'group' => __('Pengguna & Profil'),
                'class' => UserResource::class,
                'icon' => 'heroicon-o-user-group',
                'exact' => false,
                'locked' => false,
            ],
        ];

        $indexed = [];
        foreach ($items as $item) {
            $indexed[$item['key']] = $item;
        }

        return $indexed;
    }

    /**
     * Katalog pintasan Navigasi Kiri khusus Portal Perencanaan Non-Sparepart & Jasa.
     *
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     group: string,
     *     class: class-string,
     *     icon: string,
     *     exact: bool,
     *     locked: bool
     * }>
     */
    protected function planningNonSpCatalog(): array
    {
        $items = [
            [
                'key' => self::DASHBOARD_KEY,
                'label' => __('Dashboard'),
                'group' => __('Ringkasan'),
                'class' => PlanningDashboard::class,
                'icon' => 'heroicon-o-home',
                'exact' => true,
                'locked' => true,
            ],
            [
                'key' => 'planning_prs',
                'label' => __('Pusat PR'),
                'group' => __('Ringkasan'),
                'class' => PlanningPurchaseRequisitionResource::class,
                'icon' => 'heroicon-o-clipboard-document-list',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'chemical_pr_center',
                'label' => __('Pusat PR Bahan Kimia'),
                'group' => __('Operasional'),
                'class' => ChemicalPrCenter::class,
                'icon' => 'heroicon-o-beaker',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'planning_materials',
                'label' => __('Stok 6 Komoditas & ROP'),
                'group' => __('Operasional'),
                'class' => PlanningMaterialResource::class,
                'icon' => 'heroicon-o-beaker',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'planning_mr_srs',
                'label' => __('MR / SR & PR ke PI'),
                'group' => __('Operasional'),
                'class' => PlanningMrSrRequestResource::class,
                'icon' => 'heroicon-o-inbox-stack',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'planning_clarifications',
                'label' => __('Klarifikasi User'),
                'group' => __('Dokumen & Kontrol'),
                'class' => PlanningClarificationResource::class,
                'icon' => 'heroicon-o-envelope-open',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'planning_units',
                'label' => __('Unit Kerja Peminta & PIC'),
                'group' => __('Data Master'),
                'class' => PlanningUnitPemintaResource::class,
                'icon' => 'heroicon-o-building-office-2',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'planning_vendors',
                'label' => __('Data Rekanan / Vendor'),
                'group' => __('Data Master'),
                'class' => PlanningVendorResource::class,
                'icon' => 'heroicon-o-building-storefront',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'planning_po_refs',
                'label' => __('Referensi PO Terakhir (SAP)'),
                'group' => __('Data Master'),
                'class' => PlanningPoReferenceResource::class,
                'icon' => 'heroicon-o-document-duplicate',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'planning_calendar_notes',
                'label' => __('Catatan Kalender'),
                'group' => __('Data Master'),
                'class' => CalendarNoteResource::class,
                'icon' => 'heroicon-o-calendar-days',
                'exact' => false,
                'locked' => false,
            ],
            [
                'key' => 'planning_users',
                'label' => __('Daftar Pengguna'),
                'group' => __('Pengguna & Profil'),
                'class' => UserResource::class,
                'icon' => 'heroicon-o-user-group',
                'exact' => false,
                'locked' => false,
            ],
        ];

        $indexed = [];
        foreach ($items as $item) {
            $indexed[$item['key']] = $item;
        }

        return $indexed;
    }

    /**
     * @param  array{key: string, label: string, group: string, class: class-string, icon: string, exact: bool, locked: bool}  $item
     * @return ?array{key: string, label: string, group: string, url: string, icon: string, exact: bool, locked: bool}
     */
    protected function resolveCatalogItem(array $item): ?array
    {
        $class = $item['class'];
        if (! class_exists($class)) {
            return null;
        }

        try {
            if (! $class::canAccess()) {
                return null;
            }

            $url = (string) $class::getUrl();
            if ($url === '') {
                return null;
            }

            return [
                'key' => $item['key'],
                'label' => $item['label'],
                'group' => $item['group'],
                'url' => $url,
                'icon' => $item['icon'],
                'exact' => $item['exact'],
                'locked' => $item['locked'],
            ];
        } catch (\Throwable) {
            return null;
        }
    }
}
