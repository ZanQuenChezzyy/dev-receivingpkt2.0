<?php

namespace App\Services;

use App\Filament\Pages\NonStockAgingMonitoring;
use App\Filament\PlanningNonSp\Resources\PlanningClarifications\PlanningClarificationResource;
use App\Filament\PlanningNonSp\Resources\PlanningMaterials\PlanningMaterialResource;
use App\Filament\PlanningNonSp\Resources\PlanningMrSrRequests\PlanningMrSrRequestResource;
use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\PlanningPurchaseRequisitionResource;
use App\Filament\Resources\CashierTransmittals\CashierTransmittalResource;
use App\Filament\Resources\DeliveryOrderReceipts\DeliveryOrderReceiptResource;
use App\Filament\Resources\GrsRdtvs\GrsRdtvResource;
use App\Filament\Resources\InvoicingReceipts\InvoicingReceiptResource;
use App\Filament\Resources\MaterialIssues\MaterialIssueResource;
use App\Filament\Resources\MonitoringChemicals\MonitoringChemicalResource;
use App\Filament\Resources\MonitoringKarungs\MonitoringKarungResource;
use App\Filament\Resources\MonitoringNpks\MonitoringNpkResource;
use App\Filament\Resources\Transmittals\TransmittalResource;
use App\Filament\Resources\WarehouseDeliveryBatches\WarehouseDeliveryBatchResource;
use App\Filament\Resources\WarehouseTransmittals\WarehouseTransmittalResource;
use App\Models\CashierTransmittal;
use App\Models\DeliveryOrderReceipt;
use App\Models\DeliveryOrderReceiptDelayLog;
use App\Models\GrsRdtv;
use App\Models\InvoicingEmailLog;
use App\Models\InvoicingReceipt;
use App\Models\MaterialIssue;
use App\Models\MonitoringChemical;
use App\Models\MonitoringKarung;
use App\Models\MonitoringNpk;
use App\Models\NonStockAgingLog;
use App\Models\PlanningClarification;
use App\Models\PlanningMaterial;
use App\Models\PlanningMrSrRequest;
use App\Models\PlanningPrHistory;
use App\Models\PlanningPurchaseRequisition;
use App\Models\QcHistory;
use App\Models\RdtvCompliance;
use App\Models\Transmittal;
use App\Models\User;
use App\Models\WarehouseDeliveryBatch;
use App\Models\WarehouseTransmittal;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class UserActivityLogService
{
    public const CATEGORY_ALL = 'all';

    public const CATEGORY_RECEIVING = 'receiving';

    public const CATEGORY_GRS_RDTV = 'grs_rdtv';

    public const CATEGORY_INVOICING = 'invoicing';

    public const CATEGORY_WAREHOUSE = 'warehouse';

    public const CATEGORY_MATERIAL_ISSUE = 'material_issue';

    public const CATEGORY_MONITORING = 'monitoring';

    public const CATEGORY_PLANNING_PR = 'planning_pr';

    public const CATEGORY_PLANNING_MR_SR = 'planning_mr_sr';

    public const CATEGORY_PLANNING_CLARIFICATION = 'planning_clarification';

    public const CATEGORY_PLANNING_STOCK = 'planning_stock';

    /**
     * Cache keberadaan tabel per instance untuk keamanan pada pengujian skema parsial.
     *
     * @var array<string, bool>
     */
    private array $tableExistsCache = [];

    /**
     * Cache per-request ringkasan aktivitas per user+scope untuk mencegah query berulang dalam satu render.
     *
     * @var array<string, array<string, mixed>>
     */
    private static array $summaryMemo = [];

    public static function flushSummaryCache(?int $userId = null): void
    {
        if ($userId !== null) {
            foreach (['receiving', 'planning_non_sp', 'all'] as $sc) {
                unset(self::$summaryMemo["{$userId}:{$sc}"]);
                Cache::forget("pkt_user_activity_summary_v2_{$userId}_{$sc}");
            }

            return;
        }

        self::$summaryMemo = [];
    }

    /**
     * Daftar tab filter kategori aktivitas pengguna (default Receiving untuk kompatibilitas).
     *
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return self::categoriesForScope('receiving');
    }

    /**
     * Daftar tab filter kategori aktivitas pengguna sesuai unit kerja (Receiving vs Perencanaan Non-SP).
     *
     * @return array<string, string>
     */
    public static function categoriesForScope(string $scope): array
    {
        if ($scope === 'planning_non_sp') {
            return [
                self::CATEGORY_ALL => 'Semua',
                self::CATEGORY_PLANNING_PR => 'Pusat PR & Persetujuan',
                self::CATEGORY_PLANNING_MR_SR => 'MR / SR & PR ke PI',
                self::CATEGORY_PLANNING_CLARIFICATION => 'Klarifikasi User',
                self::CATEGORY_PLANNING_STOCK => 'Stok Komoditas & OE',
            ];
        }

        return [
            self::CATEGORY_ALL => 'Semua',
            self::CATEGORY_RECEIVING => 'Penerimaan DO',
            self::CATEGORY_GRS_RDTV => 'GRS & RDTV',
            self::CATEGORY_INVOICING => 'Invoice & Kasir',
            self::CATEGORY_WAREHOUSE => 'Pengiriman Gudang',
            self::CATEGORY_MATERIAL_ISSUE => 'Pengeluaran Material',
            self::CATEGORY_MONITORING => 'Monitoring & QC',
        ];
    }

    /**
     * Menghitung ringkasan jumlah aktivitas pengguna sesuai unit kerjanya (Receiving vs Perencanaan Non-SP).
     *
     * @return array{
     *     scope: string,
     *     total: int,
     *     receiving_grs: int,
     *     warehouse_mir: int,
     *     invoice_monitoring: int,
     *     planning_pr: int,
     *     planning_mr_sr: int,
     *     planning_clarification_stock: int
     * }
     */
    public function getSummaryCounts(User $user, ?string $scope = null): array
    {
        $resolvedScope = $scope ?? app(PortalAccessService::class)->resolveUserActivityScope($user);
        $userId = (int) $user->getKey();
        if ($userId <= 0) {
            return [
                'scope' => $resolvedScope,
                'total' => 0,
                'receiving_grs' => 0,
                'warehouse_mir' => 0,
                'invoice_monitoring' => 0,
                'planning_pr' => 0,
                'planning_mr_sr' => 0,
                'planning_clarification_stock' => 0,
            ];
        }

        $memoKey = "{$userId}:{$resolvedScope}";
        $useCache = ! app()->runningUnitTests();

        if ($useCache && array_key_exists($memoKey, self::$summaryMemo)) {
            return self::$summaryMemo[$memoKey];
        }

        $compute = function () use ($userId, $resolvedScope): array {
            if ($resolvedScope === 'planning_non_sp') {
                $prHistoryCount = $this->safeCount('planning_pr_histories', fn (): int => PlanningPrHistory::query()
                    ->where('actor_id', $userId)
                    ->count());
                $prDraftCount = $this->safeCount('planning_purchase_requisitions', fn (): int => PlanningPurchaseRequisition::query()
                    ->where('pic_user_id', $userId)
                    ->whereDoesntHave('histories', fn ($q) => $q->where('actor_id', $userId))
                    ->count());
                $mrSrCount = $this->safeCount('planning_mr_sr_requests', fn (): int => PlanningMrSrRequest::query()
                    ->where(fn ($q) => $q->where('registered_by', $userId)->orWhere('pic_user_id', $userId))
                    ->count());
                $clarifCount = $this->safeCount('planning_clarifications', fn (): int => PlanningClarification::query()
                    ->where(fn ($q) => $q
                        ->where('responded_by', $userId)
                        ->orWhere('reviewed_by', $userId)
                        ->orWhere('sap_processed_by', $userId)
                        ->orWhere('sap_checked_by', $userId)
                        ->orWhere('avp_signed_by', $userId)
                        ->orWhere('avp_initialed_by', $userId))
                    ->count());
                $stockCount = $this->safeCount('planning_materials', fn (): int => PlanningMaterial::query()
                    ->where('pic_user_id', $userId)
                    ->count());

                $planningPr = $prHistoryCount + $prDraftCount;
                $planningClarifStock = $clarifCount + $stockCount;

                return [
                    'scope' => 'planning_non_sp',
                    'total' => $planningPr + $mrSrCount + $planningClarifStock,
                    'receiving_grs' => 0,
                    'warehouse_mir' => 0,
                    'invoice_monitoring' => 0,
                    'planning_pr' => $planningPr,
                    'planning_mr_sr' => $mrSrCount,
                    'planning_clarification_stock' => $planningClarifStock,
                ];
            }

            $doCount = $this->safeCount('delivery_order_receipts', fn (): int => DeliveryOrderReceipt::query()
                ->where(fn ($q) => $q->where('created_by', $userId)->orWhere('received_by', $userId))
                ->count());

            $grsCount = $this->safeCount('grs_rdtvs', fn (): int => GrsRdtv::query()->where('created_by', $userId)->count());
            $qcCount = $this->safeCount('qc_histories', fn (): int => QcHistory::query()->where('created_by', $userId)->count());
            $delayCount = $this->safeCount('delivery_order_receipt_delay_logs', fn (): int => DeliveryOrderReceiptDelayLog::query()->where('created_by', $userId)->count());
            $rdtvCompCount = $this->safeCount('rdtv_compliances', fn (): int => RdtvCompliance::query()->where('reviewed_by', $userId)->count());

            $whTransCount = $this->safeCount('warehouse_transmittals', fn (): int => WarehouseTransmittal::query()->where('created_by', $userId)->count());
            $mb51Count = $this->safeCount('warehouse_delivery_batches', fn (): int => WarehouseDeliveryBatch::query()->where('uploaded_by', $userId)->count());
            $transCount = $this->safeCount('transmittals', fn (): int => Transmittal::query()->where('created_by', $userId)->count());
            $mirCount = $this->safeCount('material_issues', fn (): int => MaterialIssue::query()->where('created_by', $userId)->count());

            $invPicCount = $this->safeCount('invoicing_receipts', fn (): int => InvoicingReceipt::query()->where('pic_id', $userId)->count());
            $emailLogCount = $this->safeCount('invoicing_email_logs', fn (): int => InvoicingEmailLog::query()->where('sent_by', $userId)->count());
            $cashierCount = $this->safeCount('cashier_transmittals', fn (): int => CashierTransmittal::query()->where('created_by', $userId)->count());
            $karungCount = $this->safeCount('monitoring_karungs', fn (): int => MonitoringKarung::query()
                ->where(fn ($q) => $q->where('created_by', $userId)->orWhere('updated_by', $userId))
                ->count());
            $chemCount = $this->safeCount('monitoring_chemicals', fn (): int => MonitoringChemical::query()
                ->where(fn ($q) => $q->where('created_by', $userId)->orWhere('received_by', $userId))
                ->count());
            $npkCount = $this->safeCount('monitoring_npks', fn (): int => MonitoringNpk::query()->where('created_by', $userId)->count());
            $agingLogCount = $this->safeCount('nonstock_aging_logs', fn (): int => NonStockAgingLog::query()->where('created_by', $userId)->count());

            $receivingGrs = $doCount + $grsCount + $qcCount + $delayCount + $rdtvCompCount;
            $warehouseMir = $whTransCount + $mb51Count + $transCount + $mirCount;
            $invoiceMonitoring = $invPicCount + $emailLogCount + $cashierCount + $karungCount + $chemCount + $npkCount + $agingLogCount;

            return [
                'scope' => 'receiving',
                'total' => $receivingGrs + $warehouseMir + $invoiceMonitoring,
                'receiving_grs' => $receivingGrs,
                'warehouse_mir' => $warehouseMir,
                'invoice_monitoring' => $invoiceMonitoring,
                'planning_pr' => 0,
                'planning_mr_sr' => 0,
                'planning_clarification_stock' => 0,
            ];
        };

        if (! $useCache) {
            return $compute();
        }

        return self::$summaryMemo[$memoKey] = Cache::remember(
            "pkt_user_activity_summary_v2_{$userId}_{$resolvedScope}",
            60,
            $compute,
        );
    }

    /**
     * Menyusun 4 kartu ringkasan KPI untuk halaman Profil Pengguna sesuai ruang lingkup kerjanya.
     *
     * @return list<array{label: string, value: int, subtitle: string, label_class: string}>
     */
    public function summaryCardsForUser(User $user, ?string $scope = null): array
    {
        $summary = $this->getSummaryCounts($user, $scope);

        if ($summary['scope'] === 'planning_non_sp') {
            return [
                [
                    'label' => 'Total Aktivitas',
                    'value' => (int) $summary['total'],
                    'subtitle' => 'Tercatat di Perencanaan Non-SP',
                    'label_class' => 'text-slate-400 dark:text-slate-500',
                ],
                [
                    'label' => 'Pusat PR & Approval',
                    'value' => (int) $summary['planning_pr'],
                    'subtitle' => 'Draft OE, Review, AVP, & VP',
                    'label_class' => 'text-[#F47920]',
                ],
                [
                    'label' => 'MR / SR & PR ke PI',
                    'value' => (int) $summary['planning_mr_sr'],
                    'subtitle' => 'Registrasi PPBJ & PR-U',
                    'label_class' => 'text-[#0054A6] dark:text-[#83A2DB]',
                ],
                [
                    'label' => 'Klarifikasi & Stok',
                    'value' => (int) $summary['planning_clarification_stock'],
                    'subtitle' => 'Klarifikasi User & 6 Komoditas',
                    'label_class' => 'text-emerald-600 dark:text-emerald-400',
                ],
            ];
        }

        return [
            [
                'label' => 'Total Aktivitas',
                'value' => (int) $summary['total'],
                'subtitle' => 'Tercatat di modul Receiving',
                'label_class' => 'text-slate-400 dark:text-slate-500',
            ],
            [
                'label' => 'Penerimaan & GRS',
                'value' => (int) $summary['receiving_grs'],
                'subtitle' => 'DO, GRS/RDTV, & QC',
                'label_class' => 'text-[#F47920]',
            ],
            [
                'label' => 'Gudang & MIR',
                'value' => (int) $summary['warehouse_mir'],
                'subtitle' => 'Transmittal, MB51, & MIR',
                'label_class' => 'text-[#0054A6] dark:text-[#83A2DB]',
            ],
            [
                'label' => 'Invoice & Monitoring',
                'value' => (int) $summary['invoice_monitoring'],
                'subtitle' => 'Invoice, Kasir, & Monitoring',
                'label_class' => 'text-emerald-600 dark:text-emerald-400',
            ],
        ];
    }

    /**
     * Mengambil lini masa aktivitas terbaru milik pengguna sesuai unit kerjanya.
     *
     * @return array{
     *     items: list<array{
     *         id: string,
     *         category: string,
     *         category_label: string,
     *         accent: string,
     *         icon: string,
     *         title: string,
     *         subtitle: string,
     *         meta: list<string>,
     *         timestamp: Carbon,
     *         url: ?string
     *     }>,
     *     has_more: bool,
     *     total_fetched: int
     * }
     */
    public function getActivities(
        User $user,
        string $category = self::CATEGORY_ALL,
        string $search = '',
        int $limit = 25,
        ?string $scope = null,
    ): array {
        $resolvedScope = $scope ?? app(PortalAccessService::class)->resolveUserActivityScope($user);
        $userId = (int) $user->getKey();
        $cleanSearch = Str::lower(trim($search));

        if (! app()->runningUnitTests() && $category === self::CATEGORY_ALL && $cleanSearch === '' && $limit === 25) {
            $viewerId = (int) (Auth::id() ?? 0);
            $cacheKey = "pkt_user_activity_feed_v3_{$userId}_{$resolvedScope}_v{$viewerId}";

            $cached = Cache::remember(
                $cacheKey,
                30,
                fn (): array => $this->dehydrateFeedForCache($this->buildActivities($userId, $category, '', $limit, $resolvedScope)),
            );

            return $this->rehydrateFeedFromCache($cached);
        }

        return $this->buildActivities($userId, $category, $cleanSearch, $limit, $resolvedScope);
    }

    /**
     * Mengonversi objek Carbon di feed aktivitas menjadi string ISO-8601 agar aman di-cache
     * saat konfigurasi Laravel `cache.serializable_classes` bernilai false.
     *
     * @param  array{items: list<array<string, mixed>>, has_more: bool, total_fetched: int}  $feed
     * @return array{items: list<array<string, mixed>>, has_more: bool, total_fetched: int}
     */
    public function dehydrateFeedForCache(array $feed): array
    {
        $feed['items'] = array_map(static function (array $item): array {
            $ts = $item['timestamp'] ?? null;
            if ($ts instanceof \DateTimeInterface) {
                $item['timestamp'] = Carbon::instance($ts)->toIso8601String();
            } elseif (! is_string($ts) && ! is_int($ts)) {
                $item['timestamp'] = now()->toIso8601String();
            }

            if (isset($item['meta']) && is_array($item['meta'])) {
                $item['meta'] = array_values(array_map(static fn (mixed $v): string => (string) $v, $item['meta']));
            }

            return $item;
        }, $feed['items'] ?? []);

        return $feed;
    }

    /**
     * Mengembalikan string timestamp hasil cache menjadi objek Carbon siap pakai.
     *
     * @param  array{items: list<array<string, mixed>>, has_more: bool, total_fetched: int}  $feed
     * @return array{items: list<array<string, mixed>>, has_more: bool, total_fetched: int}
     */
    public function rehydrateFeedFromCache(array $feed): array
    {
        $feed['items'] = array_map(static function (array $item): array {
            $ts = $item['timestamp'] ?? null;

            if ($ts instanceof Carbon) {
                return $item;
            }

            if ($ts instanceof \DateTimeInterface) {
                $item['timestamp'] = Carbon::instance($ts);
            } elseif (is_string($ts) && $ts !== '') {
                try {
                    $item['timestamp'] = Carbon::parse($ts);
                } catch (\Throwable) {
                    $item['timestamp'] = now();
                }
            } elseif (is_int($ts)) {
                $item['timestamp'] = Carbon::createFromTimestamp($ts);
            } else {
                $item['timestamp'] = now();
            }

            return $item;
        }, $feed['items'] ?? []);

        return $feed;
    }

    /**
     * @return array{
     *     items: list<array<string, mixed>>,
     *     has_more: bool,
     *     total_fetched: int
     * }
     */
    private function buildActivities(
        int $userId,
        string $category,
        string $cleanSearch,
        int $limit,
        string $scope = 'receiving',
    ): array {
        $perSourceLimit = min(max($limit + 15, 40), 150);
        $entries = [];

        $include = fn (string $cat): bool => $category === self::CATEGORY_ALL || $category === $cat;

        if ($scope === 'planning_non_sp') {
            if ($include(self::CATEGORY_PLANNING_PR)) {
                $entries = array_merge($entries, $this->fetchPlanningPrHistoryActivities($userId, $perSourceLimit));
                $entries = array_merge($entries, $this->fetchPlanningPrPicActivities($userId, $perSourceLimit));
            }

            if ($include(self::CATEGORY_PLANNING_MR_SR)) {
                $entries = array_merge($entries, $this->fetchPlanningMrSrActivities($userId, $perSourceLimit));
            }

            if ($include(self::CATEGORY_PLANNING_CLARIFICATION)) {
                $entries = array_merge($entries, $this->fetchPlanningClarificationActivities($userId, $perSourceLimit));
            }

            if ($include(self::CATEGORY_PLANNING_STOCK)) {
                $entries = array_merge($entries, $this->fetchPlanningMaterialActivities($userId, $perSourceLimit));
            }
        } else {
            if ($include(self::CATEGORY_RECEIVING)) {
                $entries = array_merge($entries, $this->fetchDeliveryOrderActivities($userId, $perSourceLimit));
                $entries = array_merge($entries, $this->fetchDelayLogActivities($userId, $perSourceLimit));
            }

            if ($include(self::CATEGORY_GRS_RDTV)) {
                $entries = array_merge($entries, $this->fetchGrsRdtvActivities($userId, $perSourceLimit));
                $entries = array_merge($entries, $this->fetchRdtvComplianceActivities($userId, $perSourceLimit));
            }

            if ($include(self::CATEGORY_INVOICING)) {
                $entries = array_merge($entries, $this->fetchInvoicingEmailActivities($userId, $perSourceLimit));
                $entries = array_merge($entries, $this->fetchCashierTransmittalActivities($userId, $perSourceLimit));
                $entries = array_merge($entries, $this->fetchInvoicingPicActivities($userId, $perSourceLimit));
            }

            if ($include(self::CATEGORY_WAREHOUSE)) {
                $entries = array_merge($entries, $this->fetchWarehouseTransmittalActivities($userId, $perSourceLimit));
                $entries = array_merge($entries, $this->fetchWarehouseBatchActivities($userId, $perSourceLimit));
                $entries = array_merge($entries, $this->fetchTransmittalActivities($userId, $perSourceLimit));
            }

            if ($include(self::CATEGORY_MATERIAL_ISSUE)) {
                $entries = array_merge($entries, $this->fetchMaterialIssueActivities($userId, $perSourceLimit));
            }

            if ($include(self::CATEGORY_MONITORING)) {
                $entries = array_merge($entries, $this->fetchQcHistoryActivities($userId, $perSourceLimit));
                $entries = array_merge($entries, $this->fetchMonitoringKarungActivities($userId, $perSourceLimit));
                $entries = array_merge($entries, $this->fetchMonitoringChemicalActivities($userId, $perSourceLimit));
                $entries = array_merge($entries, $this->fetchMonitoringNpkActivities($userId, $perSourceLimit));
                $entries = array_merge($entries, $this->fetchNonStockAgingLogActivities($userId, $perSourceLimit));
            }
        }

        if ($cleanSearch !== '') {
            $terms = array_values(array_filter(explode(' ', preg_replace('/\s+/u', ' ', $cleanSearch) ?? $cleanSearch)));
            $entries = array_values(array_filter($entries, function (array $entry) use ($terms): bool {
                $haystack = Str::lower(implode(' ', [
                    $entry['title'],
                    $entry['subtitle'],
                    $entry['category_label'],
                    implode(' ', $entry['meta']),
                ]));

                foreach ($terms as $term) {
                    if (! str_contains($haystack, $term)) {
                        return false;
                    }
                }

                return true;
            }));
        }

        usort($entries, fn (array $a, array $b): int => $b['timestamp']->getTimestamp() <=> $a['timestamp']->getTimestamp());

        $totalFetched = count($entries);
        $hasMore = $totalFetched > $limit;

        return [
            'items' => array_slice($entries, 0, $limit),
            'has_more' => $hasMore,
            'total_fetched' => $totalFetched,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchDeliveryOrderActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('delivery_order_receipts')) {
            return [];
        }

        try {
            return DeliveryOrderReceipt::query()
                ->where(fn ($q) => $q->where('created_by', $userId)->orWhere('received_by', $userId))
                ->latest('created_at')
                ->limit($limit)
                ->get()
                ->map(function (DeliveryOrderReceipt $r) use ($userId): array {
                    $verb = ((int) $r->created_by === $userId) ? 'Mencatat penerimaan DO' : 'Menerima fisik DO';
                    $doNo = filled($r->delivery_order_no) ? $r->delivery_order_no : "#{$r->id}";

                    return [
                        'id' => "do-{$r->id}",
                        'category' => self::CATEGORY_RECEIVING,
                        'category_label' => 'Penerimaan DO',
                        'accent' => 'orange',
                        'icon' => 'heroicon-o-truck',
                        'title' => "{$verb} {$doNo}",
                        'subtitle' => $r->description ? Str::limit(trim((string) $r->description), 90) : 'Dokumen penerimaan barang di Receiving.',
                        'meta' => array_values(array_filter([
                            filled($r->status) ? "Status: {$r->status}" : null,
                            filled($r->stage) ? "Tahap: {$r->stage}" : null,
                            filled($r->source_type) ? $r->source_type : null,
                        ])),
                        'timestamp' => $r->created_at ?? now(),
                        'url' => $this->resolveResourceUrl(DeliveryOrderReceiptResource::class, $r),
                    ];
                })
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchDelayLogActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('delivery_order_receipt_delay_logs')) {
            return [];
        }

        try {
            return DeliveryOrderReceiptDelayLog::query()
                ->with('deliveryOrderReceipt:id,delivery_order_no')
                ->where('created_by', $userId)
                ->latest('created_at')
                ->limit($limit)
                ->get()
                ->map(function (DeliveryOrderReceiptDelayLog $log): array {
                    $doNo = $log->deliveryOrderReceipt?->delivery_order_no ?: "#{$log->delivery_order_receipt_id}";

                    return [
                        'id' => "delay-{$log->id}",
                        'category' => self::CATEGORY_RECEIVING,
                        'category_label' => 'Catatan Penundaan DO',
                        'accent' => 'amber',
                        'icon' => 'heroicon-o-clock',
                        'title' => "Memperbarui status penundaan DO {$doNo}",
                        'subtitle' => Str::limit(trim((string) ($log->delay_notes ?: $log->delay_reason)), 110),
                        'meta' => array_values(array_filter([
                            filled($log->delay_reason) ? $log->delay_reason : null,
                        ])),
                        'timestamp' => $log->created_at ?? now(),
                        'url' => $log->deliveryOrderReceipt
                            ? $this->resolveResourceUrl(DeliveryOrderReceiptResource::class, $log->deliveryOrderReceipt)
                            : null,
                    ];
                })
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchGrsRdtvActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('grs_rdtvs')) {
            return [];
        }

        try {
            return GrsRdtv::query()
                ->with('grsRdtvItems:id,grs_rdtv_id,document_code')
                ->where('created_by', $userId)
                ->latest('created_at')
                ->limit($limit)
                ->get()
                ->map(function (GrsRdtv $r): array {
                    $cat = strtoupper((string) ($r->category ?: 'GRS/RDTV'));
                    $codes = $r->grsRdtvItems->pluck('document_code')->filter()->unique()->take(3)->implode(', ');

                    return [
                        'id' => "grs-{$r->id}",
                        'category' => self::CATEGORY_GRS_RDTV,
                        'category_label' => 'GRS & RDTV',
                        'accent' => 'blue',
                        'icon' => 'heroicon-o-document-check',
                        'title' => "Mencatat dokumen {$cat}".($codes !== '' ? " ({$codes})" : " #{$r->id}"),
                        'subtitle' => 'Transaksi GRS/RDTV tercatat di sistem.',
                        'meta' => array_values(array_filter([
                            "Kategori: {$cat}",
                            $r->grsRdtvItems->count() > 0 ? "{$r->grsRdtvItems->count()} item dokumen" : null,
                        ])),
                        'timestamp' => $r->created_at ?? now(),
                        'url' => $this->resolveResourceUrl(GrsRdtvResource::class, $r),
                    ];
                })
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchRdtvComplianceActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('rdtv_compliances')) {
            return [];
        }

        try {
            return RdtvCompliance::query()
                ->with('deliveryOrderReceipt:id,delivery_order_no')
                ->where('reviewed_by', $userId)
                ->latest('reviewed_at')
                ->limit($limit)
                ->get()
                ->map(function (RdtvCompliance $r): array {
                    $doNo = $r->deliveryOrderReceipt?->delivery_order_no ?: "#{$r->delivery_order_receipt_id}";

                    return [
                        'id' => "rdtv-comp-{$r->id}",
                        'category' => self::CATEGORY_GRS_RDTV,
                        'category_label' => 'Review RDTV',
                        'accent' => 'blue',
                        'icon' => 'heroicon-o-shield-check',
                        'title' => "Meninjau dokumen compliance RDTV untuk DO {$doNo}",
                        'subtitle' => Str::limit(trim((string) ($r->review_notes ?: $r->original_filename ?: 'Dokumen compliance vendor')), 100),
                        'meta' => array_values(array_filter([
                            filled($r->document_type) ? $r->document_type : null,
                            filled($r->status) ? "Status: {$r->status}" : null,
                        ])),
                        'timestamp' => $r->reviewed_at ?? $r->updated_at ?? now(),
                        'url' => $r->deliveryOrderReceipt
                            ? $this->resolveResourceUrl(DeliveryOrderReceiptResource::class, $r->deliveryOrderReceipt)
                            : null,
                    ];
                })
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchInvoicingEmailActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('invoicing_email_logs')) {
            return [];
        }

        try {
            return InvoicingEmailLog::query()
                ->with('invoicingReceipt:id,no_po,no_grs,no_invoice,vendor_name')
                ->where('sent_by', $userId)
                ->latest('created_at')
                ->limit($limit)
                ->get()
                ->map(function (InvoicingEmailLog $log): array {
                    $inv = $log->invoicingReceipt;

                    return [
                        'id' => "email-log-{$log->id}",
                        'category' => self::CATEGORY_INVOICING,
                        'category_label' => 'Email Info GRS/Invoice',
                        'accent' => 'emerald',
                        'icon' => 'heroicon-o-envelope',
                        'title' => 'Mengirim email '.($log->jenis ?: 'Info GRS').($inv?->no_po ? " untuk PO {$inv->no_po}" : ''),
                        'subtitle' => Str::limit(trim((string) ($log->subject ?: 'Notifikasi email ke vendor')), 100),
                        'meta' => array_values(array_filter([
                            $inv?->vendor_name ? Str::limit($inv->vendor_name, 35) : null,
                            filled($log->status) ? "Status: {$log->status}" : null,
                        ])),
                        'timestamp' => $log->sent_at ?? $log->created_at ?? now(),
                        'url' => $inv ? $this->resolveResourceUrl(InvoicingReceiptResource::class, $inv) : null,
                    ];
                })
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchCashierTransmittalActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('cashier_transmittals')) {
            return [];
        }

        try {
            return CashierTransmittal::query()
                ->where('created_by', $userId)
                ->latest('created_at')
                ->limit($limit)
                ->get()
                ->map(fn (CashierTransmittal $r): array => [
                    'id' => "cashier-{$r->id}",
                    'category' => self::CATEGORY_INVOICING,
                    'category_label' => 'Transmittal Kasir',
                    'accent' => 'emerald',
                    'icon' => 'heroicon-o-banknotes',
                    'title' => "Membuat Transmittal Kasir {$r->transmittal_no}",
                    'subtitle' => $r->destination ?: 'Pengiriman dokumen invoice ke kasir/akuntansi.',
                    'meta' => array_values(array_filter([
                        filled($r->status) ? "Status: {$r->status}" : null,
                    ])),
                    'timestamp' => $r->created_at ?? now(),
                    'url' => $this->resolveResourceUrl(CashierTransmittalResource::class, $r),
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchInvoicingPicActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('invoicing_receipts')) {
            return [];
        }

        try {
            return InvoicingReceipt::query()
                ->where('pic_id', $userId)
                ->latest('updated_at')
                ->limit($limit)
                ->get()
                ->map(function (InvoicingReceipt $r): array {
                    $ref = InvoicingReceipt::isMeaningfulText($r->no_invoice)
                        ? "Invoice {$r->no_invoice}"
                        : (InvoicingReceipt::isMeaningfulText($r->no_grs) ? "GRS {$r->no_grs}" : "PO {$r->no_po}");

                    return [
                        'id' => "inv-pic-{$r->id}",
                        'category' => self::CATEGORY_INVOICING,
                        'category_label' => 'PIC Invoice',
                        'accent' => 'emerald',
                        'icon' => 'heroicon-o-receipt-percent',
                        'title' => "Menangani {$ref} sebagai PIC",
                        'subtitle' => Str::limit(trim((string) ($r->vendor_name ?: $r->nama_barang ?: 'Penagihan barang')), 95),
                        'meta' => array_values(array_filter([
                            filled($r->no_po) ? "PO: {$r->no_po}" : null,
                            filled($r->jenis) ? $r->jenis : null,
                            filled($r->status) ? "Status: {$r->status}" : null,
                        ])),
                        'timestamp' => $r->updated_at ?? $r->created_at ?? now(),
                        'url' => $this->resolveResourceUrl(InvoicingReceiptResource::class, $r),
                    ];
                })
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchWarehouseTransmittalActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('warehouse_transmittals')) {
            return [];
        }

        try {
            return WarehouseTransmittal::query()
                ->with('destination:id,name')
                ->withCount('items')
                ->where('created_by', $userId)
                ->latest('created_at')
                ->limit($limit)
                ->get()
                ->map(fn (WarehouseTransmittal $r): array => [
                    'id' => "wh-trans-{$r->id}",
                    'category' => self::CATEGORY_WAREHOUSE,
                    'category_label' => 'Transmittal Gudang',
                    'accent' => 'blue',
                    'icon' => 'heroicon-o-qr-code',
                    'title' => "Membuat Transmittal Gudang {$r->transmittal_no}",
                    'subtitle' => $r->destination?->name ? "Tujuan: {$r->destination->name}" : 'Pengiriman material ke gudang tujuan.',
                    'meta' => array_values(array_filter([
                        "{$r->items_count} item material",
                        $r->tanggal ? $r->tanggal->format('d/m/Y') : null,
                    ])),
                    'timestamp' => $r->created_at ?? now(),
                    'url' => $this->resolveResourceUrl(WarehouseTransmittalResource::class, $r),
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchWarehouseBatchActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('warehouse_delivery_batches')) {
            return [];
        }

        try {
            return WarehouseDeliveryBatch::query()
                ->where('uploaded_by', $userId)
                ->latest('created_at')
                ->limit($limit)
                ->get()
                ->map(fn (WarehouseDeliveryBatch $r): array => [
                    'id' => "mb51-{$r->id}",
                    'category' => self::CATEGORY_WAREHOUSE,
                    'category_label' => 'Master MB51',
                    'accent' => 'blue',
                    'icon' => 'heroicon-o-arrow-up-tray',
                    'title' => "Mengunggah Master MB51: {$r->batch_title}",
                    'subtitle' => $r->file_name ? "Berkas: {$r->file_name}" : 'Impor data SAP MB51.',
                    'meta' => array_values(array_filter([
                        $r->total_items !== null ? "{$r->total_items} item" : null,
                        filled($r->status) ? "Status: {$r->status}" : null,
                    ])),
                    'timestamp' => $r->created_at ?? now(),
                    'url' => WarehouseDeliveryBatchResource::canAccess()
                        ? WarehouseDeliveryBatchResource::getUrl('index', ['search' => $r->batch_title])
                        : null,
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchTransmittalActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('transmittals')) {
            return [];
        }

        try {
            return Transmittal::query()
                ->where('created_by', $userId)
                ->latest('created_at')
                ->limit($limit)
                ->get()
                ->map(fn (Transmittal $r): array => [
                    'id' => "trans-{$r->id}",
                    'category' => self::CATEGORY_WAREHOUSE,
                    'category_label' => 'Transmittal QC',
                    'accent' => 'blue',
                    'icon' => 'heroicon-o-paper-airplane',
                    'title' => "Membuat Transmittal {$r->transmittal_no}",
                    'subtitle' => trim(implode(' — ', array_filter([$r->type, $r->destination]))) ?: 'Pengiriman dokumen transmittal.',
                    'meta' => array_values(array_filter([
                        filled($r->type) ? "Tipe: {$r->type}" : null,
                        filled($r->destination) ? "Tujuan: {$r->destination}" : null,
                    ])),
                    'timestamp' => $r->created_at ?? now(),
                    'url' => $this->resolveResourceUrl(TransmittalResource::class, $r),
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchMaterialIssueActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('material_issues')) {
            return [];
        }

        try {
            return MaterialIssue::query()
                ->where('created_by', $userId)
                ->latest('created_at')
                ->limit($limit)
                ->get()
                ->map(fn (MaterialIssue $r): array => [
                    'id' => "mir-{$r->id}",
                    'category' => self::CATEGORY_MATERIAL_ISSUE,
                    'category_label' => 'Pengeluaran Material (MIR)',
                    'accent' => 'orange',
                    'icon' => 'heroicon-o-cube',
                    'title' => 'Mencatat pengeluaran material '.($r->mir_number ? "MIR {$r->mir_number}" : "#{$r->id}"),
                    'subtitle' => trim(implode(' • ', array_filter([$r->departemen, $r->diminta_oleh]))) ?: 'Pengeluaran material receiving.',
                    'meta' => array_values(array_filter([
                        filled($r->po_number) ? "PO: {$r->po_number}" : null,
                        filled($r->no_reservasi) ? "Reservasi: {$r->no_reservasi}" : null,
                    ])),
                    'timestamp' => $r->created_at ?? now(),
                    'url' => $this->resolveResourceUrl(MaterialIssueResource::class, $r),
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchQcHistoryActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('qc_histories')) {
            return [];
        }

        try {
            return QcHistory::query()
                ->with('deliveryOrderReceipt:id,delivery_order_no')
                ->where('created_by', $userId)
                ->latest('created_at')
                ->limit($limit)
                ->get()
                ->map(function (QcHistory $r): array {
                    $doNo = $r->deliveryOrderReceipt?->delivery_order_no ?: "#{$r->delivery_order_receipt_id}";

                    return [
                        'id' => "qc-{$r->id}",
                        'category' => self::CATEGORY_MONITORING,
                        'category_label' => 'Riwayat QC',
                        'accent' => 'violet',
                        'icon' => 'heroicon-o-beaker',
                        'title' => "Memperbarui QC ({$r->status}) pada DO {$doNo}",
                        'subtitle' => Str::limit(trim((string) ($r->notes ?: 'Pembaruan proses inspeksi/QC.')), 100),
                        'meta' => array_values(array_filter([
                            filled($r->status) ? "Status QC: {$r->status}" : null,
                        ])),
                        'timestamp' => $r->created_at ?? now(),
                        'url' => $r->deliveryOrderReceipt
                            ? $this->resolveResourceUrl(DeliveryOrderReceiptResource::class, $r->deliveryOrderReceipt)
                            : null,
                    ];
                })
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchMonitoringKarungActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('monitoring_karungs')) {
            return [];
        }

        try {
            return MonitoringKarung::query()
                ->where(fn ($q) => $q->where('created_by', $userId)->orWhere('updated_by', $userId))
                ->latest('updated_at')
                ->limit($limit)
                ->get()
                ->map(fn (MonitoringKarung $r): array => [
                    'id' => "karung-{$r->id}",
                    'category' => self::CATEGORY_MONITORING,
                    'category_label' => 'Monitoring Karung',
                    'accent' => 'violet',
                    'icon' => 'heroicon-o-archive-box',
                    'title' => "Mengelola Monitoring Karung PO {$r->no_po}",
                    'subtitle' => trim(implode(' • ', array_filter([$r->vendor_name, $r->kategori_karung]))) ?: 'Monitoring penerimaan karung.',
                    'meta' => array_values(array_filter([
                        filled($r->lokasi_pabrik) ? $r->lokasi_pabrik : null,
                        filled($r->status) ? "Status: {$r->status}" : null,
                    ])),
                    'timestamp' => $r->updated_at ?? $r->created_at ?? now(),
                    'url' => $this->resolveResourceUrl(MonitoringKarungResource::class, $r),
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchMonitoringChemicalActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('monitoring_chemicals')) {
            return [];
        }

        try {
            return MonitoringChemical::query()
                ->where(fn ($q) => $q->where('created_by', $userId)->orWhere('received_by', $userId))
                ->latest('created_at')
                ->limit($limit)
                ->get()
                ->map(fn (MonitoringChemical $r): array => [
                    'id' => "chem-{$r->id}",
                    'category' => self::CATEGORY_MONITORING,
                    'category_label' => 'Monitoring Chemical',
                    'accent' => 'violet',
                    'icon' => 'heroicon-o-beaker',
                    'title' => 'Mencatat Monitoring Chemical'.($r->do_number ? " DO {$r->do_number}" : " #{$r->id}"),
                    'subtitle' => $r->material_category ? "Kategori: {$r->material_category}" : 'Monitoring penerimaan chemical.',
                    'meta' => array_values(array_filter([
                        filled($r->doc_status) ? "Status: {$r->doc_status}" : null,
                    ])),
                    'timestamp' => $r->created_at ?? now(),
                    'url' => $this->resolveResourceUrl(MonitoringChemicalResource::class, $r),
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchMonitoringNpkActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('monitoring_npks')) {
            return [];
        }

        try {
            return MonitoringNpk::query()
                ->where('created_by', $userId)
                ->latest('created_at')
                ->limit($limit)
                ->get()
                ->map(fn (MonitoringNpk $r): array => [
                    'id' => "npk-{$r->id}",
                    'category' => self::CATEGORY_MONITORING,
                    'category_label' => 'Monitoring NPK',
                    'accent' => 'violet',
                    'icon' => 'heroicon-o-sparkles',
                    'title' => 'Mencatat Monitoring NPK'.($r->delivery_oder_number ? " DO {$r->delivery_oder_number}" : " #{$r->id}"),
                    'subtitle' => $r->stage ? "Tahap: {$r->stage}" : 'Monitoring penerimaan bahan baku NPK.',
                    'meta' => array_values(array_filter([
                        filled($r->doc_status) ? "Status: {$r->doc_status}" : null,
                    ])),
                    'timestamp' => $r->created_at ?? now(),
                    'url' => $this->resolveResourceUrl(MonitoringNpkResource::class, $r),
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchNonStockAgingLogActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('nonstock_aging_logs')) {
            return [];
        }

        try {
            return NonStockAgingLog::query()
                ->where('created_by', $userId)
                ->latest('created_at')
                ->limit($limit)
                ->get()
                ->map(fn (NonStockAgingLog $log): array => [
                    'id' => "aging-log-{$log->id}",
                    'category' => self::CATEGORY_MONITORING,
                    'category_label' => 'Aging Non-Stock',
                    'accent' => 'amber',
                    'icon' => 'heroicon-o-bell-alert',
                    'title' => "Tindak lanjut aging: {$log->action_type}",
                    'subtitle' => Str::limit(trim((string) ($log->notes ?: $log->recipient_name ?: 'Pembaruan kontrol aging non-stock.')), 100),
                    'meta' => array_values(array_filter([
                        filled($log->channel) ? "Kanal: {$log->channel}" : null,
                        filled($log->aging_zone_snapshot) ? "Zona: {$log->aging_zone_snapshot}" : null,
                    ])),
                    'timestamp' => $log->created_at ?? now(),
                    'url' => NonStockAgingMonitoring::canAccess() ? NonStockAgingMonitoring::getUrl() : null,
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchPlanningPrHistoryActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('planning_pr_histories')) {
            return [];
        }

        try {
            return PlanningPrHistory::query()
                ->with('purchaseRequisition:id,pr_number,title,procurement_channel,status')
                ->where('actor_id', $userId)
                ->latest('created_at')
                ->limit($limit)
                ->get()
                ->map(function (PlanningPrHistory $h): array {
                    $pr = $h->purchaseRequisition;
                    $prRef = filled($pr?->pr_number) ? "PR {$pr->pr_number}" : ('Draft PR #'.$h->planning_purchase_requisition_id);
                    $actionLabel = match ($h->action) {
                        'assist_update_draft' => 'Memperbarui draft',
                        'submit_review' => 'Mengajukan ke Reviewer',
                        'approve_review' => 'Menyetujui Review',
                        'approve_avp' => 'Menyetujui tahap AVP',
                        'release_vp' => 'Merilis PR (VP PP&P)',
                        'hold' => 'Menahan (Hold)',
                        'resume_hold' => 'Membuka Hold',
                        'return_to_drafter' => 'Mengembalikan ke Drafter',
                        default => Str::headline($h->action),
                    };

                    return [
                        'id' => "plan-pr-hist-{$h->id}",
                        'category' => self::CATEGORY_PLANNING_PR,
                        'category_label' => 'Pusat PR & Persetujuan',
                        'accent' => 'orange',
                        'icon' => 'heroicon-o-clipboard-document-list',
                        'title' => "{$actionLabel} {$prRef}",
                        'subtitle' => Str::limit(trim((string) ($h->notes ?: $pr?->title ?: 'Aktivitas alur kerja Pusat PR.')), 110),
                        'meta' => array_values(array_filter([
                            $pr?->procurement_channel ? "Jalur: {$pr->procurement_channel}" : null,
                            $h->to_stage ? "Tahap {$h->to_stage}" : null,
                            $pr?->status ? "Status: {$pr->status}" : null,
                        ])),
                        'timestamp' => $h->created_at ?? now(),
                        'url' => $pr ? $this->resolveResourceUrl(PlanningPurchaseRequisitionResource::class, $pr, PortalAccessService::PANEL_PLANNING_NON_SP) : null,
                    ];
                })
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchPlanningPrPicActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('planning_purchase_requisitions')) {
            return [];
        }

        try {
            return PlanningPurchaseRequisition::query()
                ->where('pic_user_id', $userId)
                ->whereDoesntHave('histories', fn ($q) => $q->where('actor_id', $userId))
                ->latest('updated_at')
                ->limit($limit)
                ->get()
                ->map(function (PlanningPurchaseRequisition $pr): array {
                    $prRef = filled($pr->pr_number) ? "PR {$pr->pr_number}" : "Draft PR #{$pr->id}";

                    return [
                        'id' => "plan-pr-pic-{$pr->id}",
                        'category' => self::CATEGORY_PLANNING_PR,
                        'category_label' => 'Draft PR & OE',
                        'accent' => 'orange',
                        'icon' => 'heroicon-o-document-plus',
                        'title' => "Menyusun {$prRef}",
                        'subtitle' => Str::limit(trim((string) $pr->title), 100),
                        'meta' => array_values(array_filter([
                            "Jalur: {$pr->procurement_channel}",
                            $pr->stageLabel(),
                            "Status: {$pr->status}",
                        ])),
                        'timestamp' => $pr->updated_at ?? $pr->created_at ?? now(),
                        'url' => $this->resolveResourceUrl(PlanningPurchaseRequisitionResource::class, $pr, PortalAccessService::PANEL_PLANNING_NON_SP),
                    ];
                })
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchPlanningMrSrActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('planning_mr_sr_requests')) {
            return [];
        }

        try {
            return PlanningMrSrRequest::query()
                ->where(fn ($q) => $q->where('registered_by', $userId)->orWhere('pic_user_id', $userId))
                ->latest('updated_at')
                ->limit($limit)
                ->get()
                ->map(function (PlanningMrSrRequest $r) use ($userId): array {
                    $verb = ((int) $r->registered_by === $userId) ? 'Meregistrasi' : 'Menangani';

                    return [
                        'id' => "plan-mrsr-{$r->id}",
                        'category' => self::CATEGORY_PLANNING_MR_SR,
                        'category_label' => 'MR / SR & PR ke PI',
                        'accent' => 'blue',
                        'icon' => 'heroicon-o-inbox-stack',
                        'title' => "{$verb} {$r->request_type} {$r->no_mr_sr}",
                        'subtitle' => Str::limit(trim((string) $r->title), 100),
                        'meta' => array_values(array_filter([
                            $r->is_pi_centralized ? 'Sentralisasi PI' : 'Internal PKT',
                            $r->is_routine_service ? 'SR Jasa Rutin' : null,
                            "Status: {$r->status}",
                        ])),
                        'timestamp' => $r->updated_at ?? $r->created_at ?? now(),
                        'url' => $this->resolveResourceUrl(PlanningMrSrRequestResource::class, $r, PortalAccessService::PANEL_PLANNING_NON_SP),
                    ];
                })
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchPlanningClarificationActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('planning_clarifications')) {
            return [];
        }

        try {
            return PlanningClarification::query()
                ->where(fn ($q) => $q
                    ->where('responded_by', $userId)
                    ->orWhere('reviewed_by', $userId)
                    ->orWhere('sap_processed_by', $userId)
                    ->orWhere('sap_checked_by', $userId)
                    ->orWhere('avp_signed_by', $userId)
                    ->orWhere('avp_initialed_by', $userId))
                ->latest('updated_at')
                ->limit($limit)
                ->get()
                ->map(function (PlanningClarification $c) use ($userId): array {
                    $ref = $c->reference_no ?: "KL-{$c->id}";
                    $roleAct = match (true) {
                        (int) $c->avp_initialed_by === $userId => 'Memaraf akhir klarifikasi',
                        (int) $c->avp_signed_by === $userId => 'Menandatangani klarifikasi',
                        (int) $c->sap_checked_by === $userId => 'Memverifikasi perubahan PR SAP',
                        (int) $c->sap_processed_by === $userId => 'Memproses klarifikasi di SAP',
                        (int) $c->reviewed_by === $userId => 'Menyusun kesimpulan klarifikasi',
                        default => 'Menjawab klarifikasi',
                    };

                    return [
                        'id' => "plan-clarif-{$c->id}",
                        'category' => self::CATEGORY_PLANNING_CLARIFICATION,
                        'category_label' => 'Klarifikasi User',
                        'accent' => 'emerald',
                        'icon' => 'heroicon-o-envelope-open',
                        'title' => "{$roleAct} {$ref}",
                        'subtitle' => Str::limit(trim((string) $c->subject), 100),
                        'meta' => array_values(array_filter([
                            filled($c->pr_number) ? "PR: {$c->pr_number}" : null,
                            "Langkah {$c->current_step}/9",
                            "Status: {$c->status}",
                        ])),
                        'timestamp' => $c->updated_at ?? $c->created_at ?? now(),
                        'url' => $this->resolveResourceUrl(PlanningClarificationResource::class, $c, PortalAccessService::PANEL_PLANNING_NON_SP),
                    ];
                })
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchPlanningMaterialActivities(int $userId, int $limit): array
    {
        if (! $this->tableExists('planning_materials')) {
            return [];
        }

        try {
            return PlanningMaterial::query()
                ->where('pic_user_id', $userId)
                ->latest('updated_at')
                ->limit($limit)
                ->get()
                ->map(fn (PlanningMaterial $m): array => [
                    'id' => "plan-mat-{$m->id}",
                    'category' => self::CATEGORY_PLANNING_STOCK,
                    'category_label' => 'Stok Komoditas & ROP',
                    'accent' => 'violet',
                    'icon' => 'heroicon-o-beaker',
                    'title' => "Mengelola evaluasi stok {$m->material_code} · {$m->name}",
                    'subtitle' => 'BOH '.number_format((float) $m->boh, 0, ',', '.').' · BOO '.number_format((float) $m->boo, 0, ',', '.')." {$m->uom}",
                    'meta' => array_values(array_filter([
                        $m->stockLevelLabel(),
                        'ROP: '.number_format((float) $m->rop, 0, ',', '.')." {$m->uom}",
                    ])),
                    'timestamp' => $m->updated_at ?? $m->created_at ?? now(),
                    'url' => $this->resolveResourceUrl(PlanningMaterialResource::class, $m, PortalAccessService::PANEL_PLANNING_NON_SP),
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @param  class-string<resource>  $resource
     */
    private function resolveResourceUrl(
        string $resource,
        Model $record,
        string $panelId = PortalAccessService::PANEL_RECEIVING,
    ): ?string {
        try {
            $viewer = Auth::user();
            if ($viewer instanceof User && ! app(PortalAccessService::class)->canAccessPanel($viewer, $panelId)) {
                return null;
            }

            if (! $resource::canAccess()) {
                return null;
            }

            if ($resource::hasPage('view') && $resource::canView($record)) {
                return $resource::getUrl('view', ['record' => $record], panel: $panelId);
            }

            if ($resource::hasPage('edit') && $resource::canEdit($record)) {
                return $resource::getUrl('edit', ['record' => $record], panel: $panelId);
            }

            return null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  callable(): int  $callback
     */
    private function safeCount(string $table, callable $callback): int
    {
        if (! $this->tableExists($table)) {
            return 0;
        }

        try {
            return $callback();
        } catch (\Throwable) {
            return 0;
        }
    }

    private function tableExists(string $table): bool
    {
        if (! array_key_exists($table, $this->tableExistsCache)) {
            try {
                $this->tableExistsCache[$table] = Schema::hasTable($table);
            } catch (\Throwable) {
                $this->tableExistsCache[$table] = false;
            }
        }

        return $this->tableExistsCache[$table];
    }
}
