<?php

namespace App\Filament\SparepartWarehouse\Pages;

use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Models\WarehouseTransmittal;
use App\Models\WarehouseTransmittalItem;
use App\Services\SparepartTransmittalHandoverService;
use App\Services\SparepartWarehouseAccessService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use UnitEnum;

class ScanReceiveTransmittal extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string|UnitEnum|null $navigationGroup = 'Penerimaan & Serah Terima';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'scan-terima-transmittal';

    protected string $view = 'filament.sparepart-warehouse.pages.scan-receive-transmittal';

    public string $scanCode = '';

    public string $activeMatDoc105 = '';

    /**
     * @var list<int>
     */
    public array $activeItemIds = [];

    public ?int $targetWarehouseId = null;

    public string $handoverNotes = '';

    /**
     * @var array<int, array{qty_received: string, bin_lokasi: string, notes: string}>
     */
    public array $itemInputs = [];

    /**
     * Riwayat scan Kode 105 yang baru dikonfirmasi pada sesi ini.
     *
     * @var list<array{mat_doc_105: string, transmittal_no: string, warehouse: string, warehouse_id: int, item_ids: list<int>, matched: int, discrepancies: int, time: string}>
     */
    public array $recentScannedHistory = [];

    public static function getNavigationLabel(): string
    {
        return __('Scan Terima Transmittal');
    }

    public function getTitle(): string
    {
        return __('Scan Terima Transmittal (Per Kode 105)');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('Scan Receive Transmittal');
    }

    public function submitManualScan(): void
    {
        $input = trim($this->scanCode);
        if ($input === '') {
            $this->dispatch('play-error-sound');
            Notification::make()
                ->title('Kode 105 Kosong')
                ->body('Pindai barcode Kode 105 lewat kamera HP atau ketik nomor Material Document 105 (10 atau 14 digit).')
                ->warning()
                ->send();

            return;
        }

        $this->processScan($input);
    }

    public function lookupTransmittal(?string $code = null): void
    {
        $this->processScan($code ?? $this->scanCode);
    }

    public function processScan(string $scannedInput): void
    {
        $queryCode = trim($scannedInput);
        if ($queryCode === '') {
            $this->dispatch('play-error-sound');
            Notification::make()
                ->title('Kode Scan Kosong')
                ->body('Arahkan kamera ke barcode Kode 105 pada lembar GRS atau ketik manual.')
                ->warning()
                ->send();

            return;
        }

        $service = app(SparepartTransmittalHandoverService::class);
        $lookup = $service->lookupItemsByMatDoc105($queryCode);
        $items = $lookup['items'];
        $normalized = $lookup['normalized_code'];

        if ($items->isEmpty()) {
            $this->dispatch('play-error-sound');
            Notification::make()
                ->title('Kode 105 Tidak Ditemukan')
                ->body("Kode 105 '{$normalized}' belum ditemukan pada daftar Transmittal Gudang dari Receiving.")
                ->danger()
                ->send();

            return;
        }

        $this->applyLoadedMatDocItems($normalized, $items, $lookup['default_warehouse']);
        $this->scanCode = '';

        $pendingCount = $items
            ->filter(fn (WarehouseTransmittalItem $it): bool => ! in_array($it->receive_status, ['matched', 'discrepancy'], true))
            ->count();

        $this->dispatch('play-success-sound');
        $this->dispatch('scroll-to-scanned-card');

        if ($pendingCount === 0) {
            Notification::make()
                ->title("Kode 105 {$normalized} Sudah Diterima")
                ->body('Seluruh material pada Kode 105 ini sudah pernah dikonfirmasi sebelumnya.')
                ->info()
                ->send();

            return;
        }

        $mirMap = $service->resolveMirInfoForItems($items);
        $mirItemCount = collect($mirMap)->filter(fn (array $m): bool => $m['has_mir'])->count();

        Notification::make()
            ->title("Kode 105 {$normalized} Ditemukan")
            ->body(
                "{$pendingCount} baris material siap dicocokkan jumlah fisiknya."
                .($mirItemCount > 0 ? " Perhatian: {$mirItemCount} material memiliki data MIR di Receiving." : '')
            )
            ->color($mirItemCount > 0 ? 'warning' : 'success')
            ->send();
    }

    public function loadByMatDoc105(string $matDoc105): void
    {
        $service = app(SparepartTransmittalHandoverService::class);
        $lookup = $service->lookupItemsByMatDoc105($matDoc105);

        if ($lookup['items']->isEmpty()) {
            Notification::make()
                ->title('Kode 105 Tidak Ditemukan')
                ->warning()
                ->send();

            return;
        }

        $this->applyLoadedMatDocItems($lookup['normalized_code'], $lookup['items'], $lookup['default_warehouse']);
        $this->dispatch('scroll-to-scanned-card');
    }

    public function adjustQty(int $itemId, float $delta): void
    {
        $item = WarehouseTransmittalItem::query()->with(['batchItem', 'detail'])->find($itemId);
        if (! $item instanceof WarehouseTransmittalItem) {
            return;
        }

        if (in_array($item->receive_status, ['matched', 'discrepancy'], true)) {
            return;
        }

        $qtySent = $this->resolveItemQtySent($item);
        $current = isset($this->itemInputs[$itemId]['qty_received']) && is_numeric($this->itemInputs[$itemId]['qty_received'])
            ? (float) $this->itemInputs[$itemId]['qty_received']
            : $qtySent;

        $next = round(max(0.0, min($qtySent, $current + $delta)), 4);
        $this->itemInputs[$itemId]['qty_received'] = $this->formatInputQty($next);
    }

    public function setFullQty(int $itemId): void
    {
        $item = WarehouseTransmittalItem::query()->with(['batchItem', 'detail'])->find($itemId);
        if (! $item instanceof WarehouseTransmittalItem) {
            return;
        }

        if (in_array($item->receive_status, ['matched', 'discrepancy'], true)) {
            return;
        }

        $this->itemInputs[$itemId]['qty_received'] = $this->formatInputQty($this->resolveItemQtySent($item));
    }

    public function applyMirShortageQty(int $itemId): void
    {
        $item = WarehouseTransmittalItem::query()->with(['batchItem', 'detail'])->find($itemId);
        if (! $item instanceof WarehouseTransmittalItem) {
            return;
        }

        if (in_array($item->receive_status, ['matched', 'discrepancy'], true)) {
            return;
        }

        $mirMap = app(SparepartTransmittalHandoverService::class)->resolveMirInfoForItems(collect([$item]));
        $mirInfo = $mirMap[$item->id] ?? null;
        $mirQty = (float) ($mirInfo['total_mir_qty'] ?? 0);

        if ($mirQty <= 0) {
            return;
        }

        $qtySent = $this->resolveItemQtySent($item);
        $adjusted = round(max(0.0, $qtySent - $mirQty), 4);
        $this->itemInputs[$itemId]['qty_received'] = $this->formatInputQty($adjusted);

        if (trim((string) ($this->itemInputs[$itemId]['notes'] ?? '')) === '') {
            $mirNumbers = collect($mirInfo['records'] ?? [])
                ->pluck('mir_number')
                ->filter()
                ->implode(', ');
            $this->itemInputs[$itemId]['notes'] = 'Selisih sesuai pengambilan MIR'.($mirNumbers !== '' ? " ({$mirNumbers})" : '');
        }
    }

    public function clearActiveScan(): void
    {
        $this->activeMatDoc105 = '';
        $this->activeItemIds = [];
        $this->itemInputs = [];
        $this->handoverNotes = '';
        $this->scanCode = '';
        $this->dispatch('focus-scanner-input');
    }

    public function confirmReceipt(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        if ($this->activeItemIds === []) {
            $this->dispatch('play-error-sound');
            Notification::make()
                ->title('Belum Ada Kode 105 yang Dipilih')
                ->body('Pindai barcode Kode 105 terlebih dahulu sebelum melakukan konfirmasi penerimaan.')
                ->warning()
                ->send();

            return;
        }

        $items = WarehouseTransmittalItem::query()
            ->with(['transmittal.destination', 'transmittal.createdBy', 'batchItem', 'detail.purchaseOrderIssued'])
            ->whereIn('id', $this->activeItemIds)
            ->orderBy('id')
            ->get();

        if ($items->isEmpty()) {
            $this->dispatch('play-error-sound');
            Notification::make()
                ->title('Data Item Tidak Ditemukan')
                ->danger()
                ->send();

            return;
        }

        $warehouse = $this->targetWarehouseId
            ? SparepartWarehouse::query()->find($this->targetWarehouseId)
            : null;

        if (! $warehouse instanceof SparepartWarehouse) {
            $this->dispatch('play-error-sound');
            Notification::make()
                ->title('Pilih Gudang / SLoc Penerima')
                ->body('Silakan pilih kode SLoc gudang tujuan sebelum menyimpan penerimaan.')
                ->warning()
                ->send();

            return;
        }

        // Validasi qty_received untuk setiap item yang masih pending: harus numerik, >= 0, dan <= qty_sent
        foreach ($items as $item) {
            if (in_array($item->receive_status, ['matched', 'discrepancy'], true)) {
                continue;
            }

            $qtySent = $this->resolveItemQtySent($item);
            $rawQty = $this->itemInputs[$item->id]['qty_received'] ?? '';

            if (trim((string) $rawQty) === '' || ! is_numeric($rawQty) || (float) $rawQty < 0) {
                $this->dispatch('play-error-sound');
                Notification::make()
                    ->title('Qty Terima Tidak Valid')
                    ->body('Pastikan angka Qty Diterima valid dan bernilai minimal 0.')
                    ->danger()
                    ->send();

                return;
            }

            if ((float) $rawQty > $qtySent + 0.0001) {
                $this->dispatch('play-error-sound');
                $matCode = $item->batchItem?->material_code ?: ($item->detail?->material_code ?: '-');
                Notification::make()
                    ->title('Qty Diterima Melebihi Qty Kirim')
                    ->body("Material {$matCode}: Qty diterima tidak boleh melebihi Qty kirim dari Receiving ({$this->formatInputQty($qtySent)}).")
                    ->danger()
                    ->send();

                return;
            }
        }

        try {
            $result = app(SparepartTransmittalHandoverService::class)->confirmItemsByMatDoc105(
                items: $items,
                targetWarehouse: $warehouse,
                itemsPayload: $this->itemInputs,
                receiver: $user,
                handoverNotes: trim($this->handoverNotes) !== '' ? trim($this->handoverNotes) : null,
            );
        } catch (AuthorizationException|InvalidArgumentException $e) {
            $this->dispatch('play-error-sound');
            Notification::make()
                ->title($e instanceof AuthorizationException ? 'Akses Ditolak' : 'Validasi Gagal')
                ->body($e->getMessage())
                ->danger()
                ->send();

            return;
        }

        $transmittalNo = (string) ($items->first()?->transmittal?->transmittal_no ?? '-');
        $matDocLabel = $this->activeMatDoc105;

        // Muat ulang status terbaru Kode 105
        $this->loadByMatDoc105($matDocLabel);

        if ($result['matched'] === 0 && $result['discrepancies'] === 0 && $result['skipped'] > 0) {
            Notification::make()
                ->title("Kode 105 {$matDocLabel} Sudah Diterima Sebelumnya")
                ->body("Seluruh item ({$result['skipped']}) pada Kode 105 ini sudah diproses sebelumnya. Saldo BOH tidak digandakan.")
                ->info()
                ->send();

            return;
        }

        array_unshift($this->recentScannedHistory, [
            'mat_doc_105' => $matDocLabel,
            'transmittal_no' => $transmittalNo,
            'warehouse' => $warehouse->storage_location,
            'warehouse_id' => $warehouse->id,
            'item_ids' => $items->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(),
            'matched' => $result['matched'],
            'discrepancies' => $result['discrepancies'],
            'time' => now()->format('H:i:s'),
        ]);
        $this->recentScannedHistory = array_slice($this->recentScannedHistory, 0, 10);

        $this->dispatch('play-success-sound');

        if ($result['discrepancies'] > 0) {
            Notification::make()
                ->title("Kode 105 {$matDocLabel} Tercatat dengan Kekurangan Qty")
                ->body("Sesuai: {$result['matched']} item · Kurang/Selisih: {$result['discrepancies']} item. Notifikasi kekurangan telah dikirim ke Receiving.")
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title("Kode 105 {$matDocLabel} Berhasil Diterima")
            ->body("{$result['matched']} item sesuai dan telah ditambahkan ke stok {$warehouse->storage_location} beserta Kartu Stok.")
            ->success()
            ->send();
    }

    /**
     * @param  Collection<int, WarehouseTransmittalItem>  $items
     */
    protected function applyLoadedMatDocItems(
        string $normalizedMatDoc105,
        Collection $items,
        ?SparepartWarehouse $defaultWarehouse,
    ): void {
        $this->activeMatDoc105 = $normalizedMatDoc105;
        $this->activeItemIds = $items->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
        $this->targetWarehouseId = $defaultWarehouse?->id;
        $this->handoverNotes = '';

        $inputs = [];
        foreach ($items as $item) {
            $qtySent = $this->resolveItemQtySent($item);
            $inputs[$item->id] = [
                'qty_received' => $item->qty_received !== null
                    ? $this->formatInputQty((float) $item->qty_received)
                    : $this->formatInputQty($qtySent),
                'bin_lokasi' => (string) ($item->assigned_bin_lokasi ?? ''),
                'notes' => (string) ($item->discrepancy_notes ?? ''),
            ];
        }

        $this->itemInputs = $inputs;
    }

    protected function resolveItemQtySent(WarehouseTransmittalItem $item): float
    {
        return $item->qty_sent !== null
            ? round((float) $item->qty_sent, 4)
            : round((float) ($item->batchItem?->quantity ?? $item->detail?->quantity ?? 0), 4);
    }

    protected function formatInputQty(float $value): string
    {
        $formatted = rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        $access = app(SparepartWarehouseAccessService::class);
        $allowedGroups = $user instanceof User ? $access->assignedGroupCodes($user) : [];

        $manageableWarehouses = $allowedGroups !== []
            ? SparepartWarehouse::query()
                ->where('is_active', true)
                ->whereIn('group_code', $allowedGroups)
                ->orderBy('storage_location')
                ->get()
            : collect();

        $allActiveWarehouses = SparepartWarehouse::query()
            ->where('is_active', true)
            ->orderBy('storage_location')
            ->get();

        /** @var Collection<int, WarehouseTransmittalItem> $activeItems */
        $activeItems = $this->activeItemIds !== []
            ? WarehouseTransmittalItem::query()
                ->with([
                    'transmittal.destination',
                    'transmittal.createdBy',
                    'transmittal.targetSparepartWarehouse',
                    'batchItem.deliveryOrderReceipt',
                    'detail.purchaseOrderIssued',
                    'receivedByUser',
                ])
                ->whereIn('id', $this->activeItemIds)
                ->orderBy('id')
                ->get()
            : collect();

        /** @var ?WarehouseTransmittal $activeTransmittal */
        $activeTransmittal = $activeItems->first()?->transmittal;

        $hasPendingActiveItems = $activeItems->contains(
            fn (WarehouseTransmittalItem $it): bool => ! in_array($it->receive_status, ['matched', 'discrepancy'], true)
        );

        $hasAnyShortageInput = $activeItems->contains(function (WarehouseTransmittalItem $it): bool {
            if (in_array($it->receive_status, ['matched', 'discrepancy'], true)) {
                return false;
            }
            $qtySent = $this->resolveItemQtySent($it);
            $raw = $this->itemInputs[$it->id]['qty_received'] ?? $qtySent;

            return is_numeric($raw) && ((float) $raw < $qtySent - 0.0001);
        });

        // Cek hak kelola terhadap gudang terpilih MAUPUN grup gudang tujuan transmittal
        $selectedWarehouse = $this->targetWarehouseId
            ? SparepartWarehouse::query()->find($this->targetWarehouseId)
            : null;

        $expectedGroup = null;
        if ($activeTransmittal instanceof WarehouseTransmittal) {
            $defaultWh = app(SparepartTransmittalHandoverService::class)
                ->resolveDefaultTargetWarehouseForItems($activeItems, $activeTransmittal);
            $expectedGroup = $defaultWh
                ? $access->resolveGroupCode($defaultWh)
                : $access->resolveGroupCode($activeTransmittal->destination?->name);
        }

        $canManageSelected = $user instanceof User
            && $selectedWarehouse instanceof SparepartWarehouse
            && $access->canManageWarehouse($user, $selectedWarehouse)
            && ($expectedGroup === null || ($access->canManageWarehouse($user, $expectedGroup) && $selectedWarehouse->group_code === $expectedGroup));

        // Daftar antrean Kode 105 yang masih menunggu diterima dari Receiving
        /** @var Collection<int, array<string, mixed>> $pendingMatDocGroups */
        $pendingMatDocGroups = collect();
        if (Schema::hasTable('warehouse_transmittal_items') && Schema::hasTable('warehouse_delivery_batch_items')) {
            $pendingRows = WarehouseTransmittalItem::query()
                ->with(['transmittal.destination', 'batchItem'])
                ->where(function ($query): void {
                    $query->whereNull('receive_status')
                        ->orWhere('receive_status', 'pending');
                })
                ->whereHas('batchItem', fn ($q) => $q->whereNotNull('mat_doc_105')->where('mat_doc_105', '!=', ''))
                ->whereHas('transmittal')
                ->latest('id')
                ->limit(100)
                ->get();

            $pendingMatDocGroups = $pendingRows
                ->groupBy(fn (WarehouseTransmittalItem $it): string => (string) ($it->batchItem?->mat_doc_105 ?? ''))
                ->filter(fn ($group, $code): bool => $code !== '')
                ->take(20)
                ->map(function (Collection $group, string $matDoc105): array {
                    /** @var WarehouseTransmittalItem $first */
                    $first = $group->first();

                    return [
                        'mat_doc_105' => $matDoc105,
                        'transmittal_no' => $first->transmittal?->transmittal_no ?? '-',
                        'destination' => $first->transmittal?->destination?->name ?? '-',
                        'sloc' => $first->batchItem?->storage_location ?? '-',
                        'tanggal' => $first->transmittal?->tanggal?->format('d/m/Y') ?? '-',
                        'items_count' => $group->count(),
                        'sample_material' => trim((string) ($first->batchItem?->material_code ?? '')).' — '.trim((string) ($first->batchItem?->description ?? '')),
                    ];
                })
                ->values();
        }

        $selectedWarehouseLabel = $selectedWarehouse instanceof SparepartWarehouse
            ? "{$selectedWarehouse->storage_location} — {$selectedWarehouse->name}"
            : null;

        $mirInfoByItem = app(SparepartTransmittalHandoverService::class)
            ->resolveMirInfoForItems($activeItems, $selectedWarehouseLabel);

        $activeLabelBulkUrl = $activeItems->isNotEmpty()
            ? route('filament.sparepart-warehouse.resources.transmittal-items.bulk_print_label', array_filter([
                'ids' => $activeItems->pluck('id')->join(','),
                'warehouse_id' => $this->targetWarehouseId,
                'show_boh' => 1,
            ]))
            : null;

        return [
            'manageableWarehouses' => $manageableWarehouses,
            'allActiveWarehouses' => $allActiveWarehouses,
            'activeItems' => $activeItems,
            'activeTransmittal' => $activeTransmittal,
            'activeLabelBulkUrl' => $activeLabelBulkUrl,
            'mirInfoByItem' => $mirInfoByItem,
            'hasPendingActiveItems' => $hasPendingActiveItems,
            'hasAnyShortageInput' => $hasAnyShortageInput,
            'canManageSelected' => $canManageSelected,
            'expectedGroup' => $expectedGroup,
            'pendingMatDocGroups' => $pendingMatDocGroups,
        ];
    }
}
