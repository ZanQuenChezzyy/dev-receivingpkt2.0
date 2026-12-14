<?php

namespace App\Filament\SparepartWarehouse\Pages;

use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Models\WarehouseTransmittal;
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
use UnitEnum;

class ScanReceiveTransmittal extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string|UnitEnum|null $navigationGroup = 'Penerimaan & Serah Terima';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'scan-terima-transmittal';

    protected string $view = 'filament.sparepart-warehouse.pages.scan-receive-transmittal';

    public string $scanCode = '';

    public ?int $activeTransmittalId = null;

    public ?int $targetWarehouseId = null;

    public string $handoverNotes = '';

    /**
     * @var array<int, array{qty_received: string, bin_lokasi: string, notes: string}>
     */
    public array $itemInputs = [];

    public static function getNavigationLabel(): string
    {
        return __('Scan Terima Transmittal');
    }

    public function getTitle(): string
    {
        return __('Scan Terima Transmittal dari Receiving');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('Scan Receive Transmittal');
    }

    public function lookupTransmittal(?string $code = null): void
    {
        $queryCode = trim($code ?? $this->scanCode);
        if ($queryCode === '') {
            Notification::make()
                ->title('Kode Scan Kosong')
                ->body('Masukkan nomor Transmittal, QR code, MatDoc 105, atau nomor PO.')
                ->warning()
                ->send();

            return;
        }

        $service = app(SparepartTransmittalHandoverService::class);
        $transmittal = $service->lookupByScanCode($queryCode);

        if (! $transmittal instanceof WarehouseTransmittal) {
            Notification::make()
                ->title('Transmittal Tidak Ditemukan')
                ->body("Data transmittal dengan kode '{$queryCode}' tidak ditemukan.")
                ->danger()
                ->send();

            return;
        }

        $this->loadTransmittal($transmittal->id);
    }

    public function loadTransmittal(int $transmittalId): void
    {
        $transmittal = WarehouseTransmittal::query()
            ->with(['destination', 'createdBy', 'items.batchItem', 'items.detail.purchaseOrderIssued'])
            ->find($transmittalId);

        if (! $transmittal instanceof WarehouseTransmittal) {
            return;
        }

        $this->activeTransmittalId = $transmittal->id;
        $this->scanCode = (string) $transmittal->transmittal_no;
        $this->handoverNotes = (string) ($transmittal->handover_notes ?? '');

        $service = app(SparepartTransmittalHandoverService::class);
        $defaultWh = $service->resolveDefaultTargetWarehouse($transmittal);
        $this->targetWarehouseId = $defaultWh?->id;

        $inputs = [];
        foreach ($transmittal->items as $item) {
            $qtySent = $item->qty_sent !== null
                ? (float) $item->qty_sent
                : (float) ($item->batchItem?->quantity ?? $item->detail?->quantity ?? 0);

            $inputs[$item->id] = [
                'qty_received' => $item->qty_received !== null
                    ? (string) (float) $item->qty_received
                    : (string) $qtySent,
                'bin_lokasi' => (string) ($item->assigned_bin_lokasi ?? ''),
                'notes' => (string) ($item->discrepancy_notes ?? ''),
            ];
        }

        $this->itemInputs = $inputs;
    }

    public function confirmReceipt(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $transmittal = $this->activeTransmittalId
            ? WarehouseTransmittal::query()->with(['items.batchItem', 'items.detail'])->find($this->activeTransmittalId)
            : null;

        if (! $transmittal instanceof WarehouseTransmittal) {
            Notification::make()
                ->title('Pilih Transmittal Terlebih Dahulu')
                ->warning()
                ->send();

            return;
        }

        $warehouse = $this->targetWarehouseId
            ? SparepartWarehouse::query()->find($this->targetWarehouseId)
            : null;

        if (! $warehouse instanceof SparepartWarehouse) {
            Notification::make()
                ->title('Pilih Gudang / SLoc Tujuan')
                ->body('Silakan pilih kode SLoc gudang penerima terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        // Validasi input qty_received tidak kosong dan numerik non-negatif untuk item yang masih pending
        foreach ($transmittal->items as $item) {
            if (in_array($item->receive_status, ['matched', 'discrepancy'], true)) {
                continue;
            }

            $rawQty = $this->itemInputs[$item->id]['qty_received'] ?? '';
            if (trim((string) $rawQty) === '' || ! is_numeric($rawQty) || (float) $rawQty < 0) {
                Notification::make()
                    ->title('Qty Terima Tidak Valid')
                    ->body('Pastikan setiap item yang belum diterima memiliki angka Qty Terima yang valid (>= 0).')
                    ->danger()
                    ->send();

                return;
            }
        }

        try {
            $result = app(SparepartTransmittalHandoverService::class)->confirmReceipt(
                transmittal: $transmittal,
                targetWarehouse: $warehouse,
                itemsPayload: $this->itemInputs,
                receiver: $user,
                handoverNotes: $this->handoverNotes !== '' ? $this->handoverNotes : null,
            );
        } catch (AuthorizationException $e) {
            Notification::make()
                ->title('Akses Ditolak')
                ->body($e->getMessage())
                ->danger()
                ->send();

            return;
        }

        $this->loadTransmittal($transmittal->id);

        if ($result['matched'] === 0 && $result['discrepancies'] === 0 && $result['skipped'] > 0) {
            Notification::make()
                ->title('Transmittal Sudah Diterima Sebelumnya')
                ->body("Seluruh item ({$result['skipped']}) pada transmittal ini sudah diproses sebelumnya. Saldo BOH tidak digandakan.")
                ->info()
                ->send();

            return;
        }

        if ($result['discrepancies'] > 0) {
            Notification::make()
                ->title('Penerimaan Tercatat dengan Selisih BOH')
                ->body("Sesuai: {$result['matched']} item · Selisih BOH: {$result['discrepancies']} item · Dilewati (sudah diterima): {$result['skipped']} item. Notifikasi selisih telah dikirim ke Receiving.")
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title('Penerimaan Transmittal Berhasil')
            ->body("Sesuai: {$result['matched']} item telah masuk ke stok {$warehouse->storage_location} dan Kartu Stok (dilewati: {$result['skipped']}).")
            ->success()
            ->send();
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

        $activeTransmittal = $this->activeTransmittalId
            ? WarehouseTransmittal::query()
                ->with(['destination', 'createdBy', 'items.batchItem', 'items.detail.purchaseOrderIssued', 'targetSparepartWarehouse'])
                ->find($this->activeTransmittalId)
            : null;

        /** @var Collection<int, WarehouseTransmittal> $pendingTransmittals */
        $pendingTransmittals = collect();
        if (Schema::hasTable('warehouse_transmittals')) {
            $pendingQuery = WarehouseTransmittal::query()
                ->with(['destination', 'createdBy'])
                ->withCount('items')
                ->latest('id')
                ->limit(15);

            if (Schema::hasColumn('warehouse_transmittals', 'handover_status')) {
                $pendingQuery->whereIn('handover_status', ['sent', 'partially_received', 'discrepancy']);
            }

            $pendingTransmittals = $pendingQuery->get();
        }

        $canManageSelected = $user instanceof User
            && $this->targetWarehouseId
            && ($selectedWh = SparepartWarehouse::query()->find($this->targetWarehouseId)) instanceof SparepartWarehouse
            && $access->canManageWarehouse($user, $selectedWh);

        return [
            'manageableWarehouses' => $manageableWarehouses,
            'activeTransmittal' => $activeTransmittal,
            'pendingTransmittals' => $pendingTransmittals,
            'canManageSelected' => $canManageSelected,
        ];
    }
}
