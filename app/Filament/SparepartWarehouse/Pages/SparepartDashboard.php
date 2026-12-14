<?php

namespace App\Filament\SparepartWarehouse\Pages;

use App\Filament\SparepartWarehouse\Resources\SparepartLoanReceipts\SparepartLoanReceiptResource;
use App\Filament\SparepartWarehouse\Resources\SparepartRoutineIssues\SparepartRoutineIssueResource;
use App\Filament\SparepartWarehouse\Resources\SparepartStocks\SparepartStockResource;
use App\Filament\SparepartWarehouse\Resources\SparepartTaIssues\SparepartTaIssueResource;
use App\Models\SparepartIssue;
use App\Models\SparepartLoanReceipt;
use App\Models\SparepartStock;
use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Models\WarehouseTransmittal;
use App\Services\SparepartWarehouseAccessService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use UnitEnum;

class SparepartDashboard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Ringkasan';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = '/';

    protected string $view = 'filament.sparepart-warehouse.pages.dashboard';

    public static function getNavigationLabel(): string
    {
        return __('Dashboard Pergudangan');
    }

    public function getTitle(): string
    {
        return __('Dashboard Pergudangan Sparepart');
    }

    protected function resolveGreeting(): string
    {
        $hour = now()->timezone(config('app.timezone', 'Asia/Makassar'))->hour;

        return match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat Pagi',
            $hour >= 11 && $hour < 15 => 'Selamat Siang',
            $hour >= 15 && $hour < 18 => 'Selamat Sore',
            default => 'Selamat Malam',
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        $currentUser = $user instanceof User ? $user : null;
        $accessService = app(SparepartWarehouseAccessService::class);
        $defaultGroup = $currentUser ? $accessService->defaultWarehouseGroup($currentUser) : null;

        $totalSku = Schema::hasTable('sparepart_stocks') ? SparepartStock::query()->count() : 0;
        $negativeBohCount = Schema::hasTable('sparepart_stocks') ? SparepartStock::query()->where('qty_boh', '<', 0)->count() : 0;

        $pendingTransmittals = 0;
        $discrepancyTransmittals = 0;
        if (Schema::hasTable('warehouse_transmittals') && Schema::hasColumn('warehouse_transmittals', 'handover_status')) {
            $pendingTransmittals = WarehouseTransmittal::query()->whereIn('handover_status', ['sent', 'partially_received'])->count();
            $discrepancyTransmittals = WarehouseTransmittal::query()->where('handover_status', 'discrepancy')->count();
        }

        $pendingRutinMir = 0;
        $pendingTaMir = 0;
        if (Schema::hasTable('sparepart_issues')) {
            $pendingRutinMir = SparepartIssue::query()
                ->where('issue_type', SparepartIssue::TYPE_RUTIN)
                ->whereNotIn('status', [SparepartIssue::STATUS_ISSUED, SparepartIssue::STATUS_CANCELLED])
                ->count();
            $pendingTaMir = SparepartIssue::query()
                ->where('issue_type', SparepartIssue::TYPE_TA)
                ->whereNotIn('status', [SparepartIssue::STATUS_ISSUED, SparepartIssue::STATUS_CANCELLED])
                ->count();
        }

        $waitingLoans = Schema::hasTable('sparepart_loan_receipts')
            ? SparepartLoanReceipt::query()->where('status', SparepartLoanReceipt::STATUS_WAITING)->count()
            : 0;

        $warehouseCards = [];
        if (Schema::hasTable('sparepart_warehouses')) {
            $stockAgg = Schema::hasTable('sparepart_stocks')
                ? DB::table('sparepart_stocks')
                    ->selectRaw('sparepart_warehouse_id, COUNT(*) as sku_count, SUM(CASE WHEN qty_boh < 0 THEN 1 ELSE 0 END) as neg_count')
                    ->groupBy('sparepart_warehouse_id')
                    ->get()
                    ->keyBy('sparepart_warehouse_id')
                : collect();

            $issueAgg = Schema::hasTable('sparepart_issues')
                ? DB::table('sparepart_issues')
                    ->selectRaw('sparepart_warehouse_id, COUNT(*) as open_mir')
                    ->whereNotIn('status', [SparepartIssue::STATUS_ISSUED, SparepartIssue::STATUS_CANCELLED])
                    ->groupBy('sparepart_warehouse_id')
                    ->get()
                    ->keyBy('sparepart_warehouse_id')
                : collect();

            foreach (SparepartWarehouse::query()->where('is_active', true)->orderBy('group_code')->orderBy('storage_location')->get() as $wh) {
                $agg = $stockAgg->get($wh->id);
                $iAgg = $issueAgg->get($wh->id);
                $warehouseCards[] = [
                    'id' => $wh->id,
                    'sloc' => $wh->storage_location,
                    'name' => $wh->name,
                    'group_code' => $wh->group_code,
                    'group_name' => $wh->group_name,
                    'sku_count' => (int) ($agg->sku_count ?? 0),
                    'neg_count' => (int) ($agg->neg_count ?? 0),
                    'open_mir' => (int) ($iAgg->open_mir ?? 0),
                    'can_manage' => $currentUser ? $accessService->canManageWarehouse($currentUser, $wh) : false,
                ];
            }
        }

        return [
            'greeting' => $this->resolveGreeting(),
            'currentUser' => $currentUser,
            'roleSummary' => $currentUser?->getRoleNames()->implode(', ') ?: '-',
            'canManageAll' => $currentUser ? $accessService->canManageAllWarehouses($currentUser) : false,
            'assignedGroupLabel' => $accessService->groupLabel($defaultGroup),
            'kpis' => [
                'total_sku' => $totalSku,
                'negative_boh' => $negativeBohCount,
                'pending_transmittals' => $pendingTransmittals,
                'discrepancy_transmittals' => $discrepancyTransmittals,
                'pending_rutin_mir' => $pendingRutinMir,
                'pending_ta_mir' => $pendingTaMir,
                'waiting_loans' => $waitingLoans,
            ],
            'warehouseCards' => $warehouseCards,
            'links' => [
                'scan_receive' => ScanReceiveTransmittal::canAccess() ? ScanReceiveTransmittal::getUrl() : null,
                'stocks' => SparepartStockResource::getUrl('index'),
                'rutin_mir' => SparepartRoutineIssueResource::getUrl('index'),
                'ta_mir' => SparepartTaIssueResource::getUrl('index'),
                'loans' => SparepartLoanReceiptResource::getUrl('index'),
            ],
        ];
    }
}
