<?php

namespace App\Services;

use App\Filament\Resources\WarehouseTransmittals\WarehouseTransmittalResource;
use App\Filament\SparepartWarehouse\Resources\ReceivingMaterialIssues\ReceivingMaterialIssueResource;
use App\Models\MaterialIssue;
use App\Models\MaterialIssueDetail;
use App\Models\SparepartMasterUser;
use App\Models\SparepartReceipt;
use App\Models\SparepartStockCard;
use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Models\WarehouseTransmittal;
use App\Models\WarehouseTransmittalItem;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SparepartTransmittalHandoverService
{
    public function __construct(
        private readonly SparepartWarehouseAccessService $accessService,
        private readonly SparepartStockLedgerService $ledgerService,
    ) {}

    /**
     * Menormalkan hasil scan kamera HP / scanner tembak untuk kode Material Document 105
     * (mendukung 14 digit MatDoc+Tahun maupun 10 digit MatDoc standar SAP).
     */
    public function parseMatDoc105(string $rawCode): ?string
    {
        $clean = trim($rawCode);
        if ($clean === '') {
            return null;
        }

        if (preg_match('/^(\d{10})\d{4}$/', $clean, $matches)) {
            return $matches[1];
        }

        if (preg_match('/^(\d{10})$/', $clean, $matches)) {
            return $matches[1];
        }

        if (preg_match('/(\d{10})\d{4}/', $clean, $matches)) {
            return $matches[1];
        }

        if (preg_match('/(\d{10})/', $clean, $matches)) {
            return $matches[1];
        }

        return $clean;
    }

    /**
     * Mencari baris item Transmittal Gudang secara spesifik berdasarkan Kode 105 (`mat_doc_105`),
     * bukan seluruh item dalam satu nomor Transmittal.
     *
     * @return array{
     *     normalized_code: string,
     *     items: Collection<int, WarehouseTransmittalItem>,
     *     transmittal: ?WarehouseTransmittal,
     *     default_warehouse: ?SparepartWarehouse
     * }
     */
    public function lookupItemsByMatDoc105(string $rawCode): array
    {
        $clean = trim($rawCode);
        $normalized = $this->parseMatDoc105($clean) ?? '';

        if ($normalized === '') {
            return [
                'normalized_code' => '',
                'items' => collect(),
                'transmittal' => null,
                'default_warehouse' => null,
            ];
        }

        $items = WarehouseTransmittalItem::query()
            ->with([
                'transmittal.destination',
                'transmittal.createdBy',
                'transmittal.targetSparepartWarehouse',
                'batchItem.deliveryOrderReceipt',
                'detail.purchaseOrderIssued',
                'detail.deliveryOrderReceipt',
                'receivedByUser',
            ])
            ->whereHas('batchItem', function (Builder $query) use ($clean, $normalized): void {
                $query->where('mat_doc_105', $normalized)
                    ->orWhere('mat_doc_105', $clean);
            })
            ->whereHas('transmittal')
            ->orderByRaw("CASE WHEN receive_status IN ('matched', 'discrepancy') THEN 1 ELSE 0 END")
            ->orderBy('id')
            ->get();

        /** @var ?WarehouseTransmittal $primaryTransmittal */
        $primaryTransmittal = $items->first()?->transmittal;
        $defaultWarehouse = $this->resolveDefaultTargetWarehouseForItems($items, $primaryTransmittal);

        return [
            'normalized_code' => $normalized,
            'items' => $items,
            'transmittal' => $primaryTransmittal,
            'default_warehouse' => $defaultWarehouse,
        ];
    }

    /**
     * Menentukan SLoc gudang sparepart tujuan awal dari kumpulan item hasil scan Kode 105.
     *
     * @param  Collection<int, WarehouseTransmittalItem>  $items
     */
    public function resolveDefaultTargetWarehouseForItems(
        Collection $items,
        ?WarehouseTransmittal $fallbackTransmittal = null,
    ): ?SparepartWarehouse {
        $firstSloc = $items
            ->map(fn (WarehouseTransmittalItem $it): ?string => $it->batchItem?->storage_location)
            ->filter()
            ->first();

        if (is_string($firstSloc) && $firstSloc !== '') {
            $normalized = Str::upper(trim(Str::before($firstSloc, ' ')));
            $bySloc = SparepartWarehouse::query()->where('storage_location', $normalized)->first();
            if ($bySloc instanceof SparepartWarehouse) {
                return $bySloc;
            }
        }

        if ($fallbackTransmittal instanceof WarehouseTransmittal) {
            return $this->resolveDefaultTargetWarehouse($fallbackTransmittal);
        }

        return null;
    }

    /**
     * Mengonfirmasi penerimaan fisik per Kode 105 (mengelompokkan per Transmittal induk secara otomatis
     * agar pemrosesan tetap atomik, idempoten, dan hanya memproses item pada Kode 105 yang discan).
     *
     * @param  Collection<int, WarehouseTransmittalItem>  $items
     * @param  array<int, array{qty_received: float|int|string, bin_lokasi?: ?string, notes?: ?string}>  $itemsPayload
     * @return array{status: string, matched: int, discrepancies: int, skipped: int}
     */
    public function confirmItemsByMatDoc105(
        Collection $items,
        SparepartWarehouse $targetWarehouse,
        array $itemsPayload,
        User $receiver,
        ?string $handoverNotes = null,
    ): array {
        $grouped = $items
            ->filter(fn (WarehouseTransmittalItem $item): bool => array_key_exists($item->id, $itemsPayload))
            ->groupBy('warehouse_transmittal_id');

        $totalMatched = 0;
        $totalDiscrepancies = 0;
        $totalSkipped = 0;
        $lastStatus = 'sent';

        foreach ($grouped as $transmittalId => $groupItems) {
            $transmittal = WarehouseTransmittal::query()
                ->with(['destination', 'createdBy', 'items.batchItem'])
                ->find($transmittalId);

            if (! $transmittal instanceof WarehouseTransmittal) {
                continue;
            }

            $subsetPayload = [];
            foreach ($groupItems as $groupItem) {
                $subsetPayload[$groupItem->id] = $itemsPayload[$groupItem->id];
            }

            $res = $this->confirmReceipt(
                transmittal: $transmittal,
                targetWarehouse: $targetWarehouse,
                itemsPayload: $subsetPayload,
                receiver: $receiver,
                handoverNotes: $handoverNotes,
            );

            $totalMatched += $res['matched'];
            $totalDiscrepancies += $res['discrepancies'];
            $totalSkipped += $res['skipped'];
            $lastStatus = $res['status'];
        }

        return [
            'status' => $lastStatus,
            'matched' => $totalMatched,
            'discrepancies' => $totalDiscrepancies,
            'skipped' => $totalSkipped,
        ];
    }

    /**
     * Mencari Transmittal Gudang dari hasil scan QR `transmittal_no`,
     * nomor Material Document 105 (10 atau 14 digit), atau nomor PO.
     */
    public function lookupByScanCode(string $rawCode): ?WarehouseTransmittal
    {
        $clean = trim($rawCode);
        if ($clean === '') {
            return null;
        }

        // 1. Cocokkan langsung transmittal_no
        $direct = WarehouseTransmittal::query()
            ->with(['destination', 'createdBy', 'items.batchItem', 'items.detail.purchaseOrderIssued'])
            ->where('transmittal_no', $clean)
            ->first();

        if ($direct instanceof WarehouseTransmittal) {
            return $direct;
        }

        // 2. Normalisasi 14 digit MatDoc+Tahun menjadi 10 digit
        $matDoc = $this->parseMatDoc105($clean) ?? $clean;

        // 3. Cari berdasarkan MatDoc 105 atau PO number di items.batchItem
        return WarehouseTransmittal::query()
            ->with(['destination', 'createdBy', 'items.batchItem', 'items.detail.purchaseOrderIssued'])
            ->where(function (Builder $query) use ($clean, $matDoc): void {
                $query->where('transmittal_no', 'like', '%'.$clean.'%')
                    ->orWhereHas('items.batchItem', function (Builder $q) use ($clean, $matDoc): void {
                        $q->where('mat_doc_105', $matDoc)
                            ->orWhere('mat_doc_105', $clean)
                            ->orWhere('po_number', $clean);
                    });
            })
            ->latest('id')
            ->first();
    }

    /**
     * Menentukan SLoc gudang sparepart tujuan awal berdasarkan storage_location batch item
     * atau pemetaan `warehouse_destination_id` Receiving.
     */
    public function resolveDefaultTargetWarehouse(WarehouseTransmittal $transmittal): ?SparepartWarehouse
    {
        if ($transmittal->target_sparepart_warehouse_id) {
            $existing = SparepartWarehouse::query()->find($transmittal->target_sparepart_warehouse_id);
            if ($existing instanceof SparepartWarehouse) {
                return $existing;
            }
        }

        $firstSloc = $transmittal->items
            ->map(fn (WarehouseTransmittalItem $it): ?string => $it->batchItem?->storage_location)
            ->filter()
            ->first();

        if (is_string($firstSloc) && $firstSloc !== '') {
            $normalized = Str::upper(trim(Str::before($firstSloc, ' ')));
            $bySloc = SparepartWarehouse::query()->where('storage_location', $normalized)->first();
            if ($bySloc instanceof SparepartWarehouse) {
                return $bySloc;
            }
        }

        if ($transmittal->warehouse_destination_id) {
            return SparepartWarehouse::query()
                ->where('warehouse_destination_id', $transmittal->warehouse_destination_id)
                ->orderBy('storage_location')
                ->first();
        }

        return null;
    }

    /**
     * Mengonfirmasi penerimaan fisik Transmittal di Unit Pergudangan Sparepart secara atomik & idempoten,
     * membandingkan `qty_sent` vs `qty_received`, memperbarui BOH & Kartu Stok, serta mengirim notifikasi bila ada selisih BOH.
     *
     * @param  array<int, array{qty_received: float|int|string, bin_lokasi?: ?string, notes?: ?string}>  $itemsPayload
     * @return array{status: string, matched: int, discrepancies: int, skipped: int}
     */
    public function confirmReceipt(
        WarehouseTransmittal $transmittal,
        SparepartWarehouse $targetWarehouse,
        array $itemsPayload,
        User $receiver,
        ?string $handoverNotes = null,
    ): array {
        $this->accessService->assertCanManageWarehouse($receiver, $targetWarehouse);

        // Pastikan gudang tujuan yang dipilih cocok dengan tujuan transmittal Receiving (cegah pembajakan lintas grup gudang)
        $expectedWarehouse = $this->resolveDefaultTargetWarehouse($transmittal);
        $expectedGroup = $expectedWarehouse
            ? $this->accessService->resolveGroupCode($expectedWarehouse)
            : $this->accessService->resolveGroupCode($transmittal->destination?->name);

        if ($expectedGroup !== null) {
            $this->accessService->assertCanManageWarehouse($receiver, $expectedGroup);

            if ($targetWarehouse->group_code !== $expectedGroup) {
                throw new AuthorizationException(
                    "Transmittal {$transmittal->transmittal_no} ditujukan untuk grup {$expectedGroup}, bukan {$targetWarehouse->group_code} ({$targetWarehouse->storage_location})."
                );
            }
        }

        $matchedSummaries = [];
        $discrepancySummaries = [];
        $lockedCreator = null;
        $progressMeta = [
            'done' => 0,
            'total' => 0,
            'overall_status' => 'sent',
        ];

        $result = DB::transaction(function () use (
            $transmittal,
            $targetWarehouse,
            $itemsPayload,
            $receiver,
            $handoverNotes,
            &$matchedSummaries,
            &$discrepancySummaries,
            &$lockedCreator,
            &$progressMeta,
        ): array {
            /** @var WarehouseTransmittal $lockedTransmittal */
            $lockedTransmittal = WarehouseTransmittal::query()
                ->with(['items.batchItem', 'items.detail.purchaseOrderIssued', 'createdBy'])
                ->whereKey($transmittal->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedCreator = $lockedTransmittal->createdBy;

            $matched = 0;
            $discrepancies = 0;
            $skipped = 0;

            foreach ($lockedTransmittal->items as $item) {
                if (! array_key_exists($item->id, $itemsPayload)) {
                    continue;
                }

                // Idempotensi: jangan pernah memproses ulang item yang sudah diterima sebelumnya
                if (in_array($item->receive_status, ['matched', 'discrepancy'], true)
                    || SparepartReceipt::query()->where('warehouse_transmittal_item_id', $item->id)->exists()
                ) {
                    $skipped++;

                    continue;
                }

                $payload = $itemsPayload[$item->id];
                $batchItem = $item->batchItem;
                $detail = $item->detail;

                $qtySent = $item->qty_sent !== null
                    ? round((float) $item->qty_sent, 4)
                    : round((float) ($batchItem?->quantity ?? $detail?->quantity ?? 0), 4);

                $qtyReceived = round(max(0.0, (float) ($payload['qty_received'] ?? 0)), 4);
                if ($qtyReceived > $qtySent + 0.0001) {
                    $matLabel = trim((string) ($batchItem?->material_code ?: ($detail?->material_code ?: 'item')));

                    throw new InvalidArgumentException(
                        "Qty diterima untuk {$matLabel} ({$qtyReceived}) tidak boleh melebihi Qty kirim dari Receiving ({$qtySent})."
                    );
                }

                $qtyDiscrepancy = round($qtyReceived - $qtySent, 4);
                $isDiscrepancy = abs($qtyDiscrepancy) > 0.0001;
                $receiveStatus = $isDiscrepancy ? 'discrepancy' : 'matched';
                $binLokasi = isset($payload['bin_lokasi']) && trim((string) $payload['bin_lokasi']) !== ''
                    ? trim((string) $payload['bin_lokasi'])
                    : null;
                $itemNotes = isset($payload['notes']) && trim((string) $payload['notes']) !== ''
                    ? trim((string) $payload['notes'])
                    : null;

                $materialCode = trim((string) ($batchItem?->material_code ?: ($detail?->material_code ?: 'UNKNOWN')));
                $description = (string) ($batchItem?->description ?: ($detail?->description ?: $materialCode));
                $uom = (string) ($batchItem?->uom ?: ($detail?->uoi ?: 'EA'));
                $poNumber = (string) ($batchItem?->po_number ?: ($detail?->purchaseOrderIssued?->purchase_order_no ?: ''));
                $matDoc105 = trim((string) ($batchItem?->mat_doc_105 ?? ''));
                $documentNo = $matDoc105 !== '' ? $matDoc105 : (string) $lockedTransmittal->transmittal_no;

                $item->update([
                    'qty_sent' => $qtySent,
                    'qty_received' => $qtyReceived,
                    'qty_discrepancy' => $qtyDiscrepancy,
                    'receive_status' => $receiveStatus,
                    'assigned_bin_lokasi' => $binLokasi,
                    'received_at' => now(),
                    'received_by' => $receiver->id,
                    'discrepancy_notes' => $itemNotes,
                ]);

                $receipt = SparepartReceipt::query()->create([
                    'sparepart_warehouse_id' => $targetWarehouse->id,
                    'warehouse_transmittal_id' => $lockedTransmittal->id,
                    'warehouse_transmittal_item_id' => $item->id,
                    'inspection_date' => now()->toDateString(),
                    'po_number' => $poNumber !== '' ? $poNumber : null,
                    'document_no' => $documentNo !== '' ? $documentNo : null,
                    'material_code_sap' => $materialCode,
                    'description' => $description,
                    'qty_sent' => $qtySent,
                    'qty_received' => $qtyReceived,
                    'qty_discrepancy' => $qtyDiscrepancy,
                    'uom' => $uom,
                    'location' => $binLokasi ?: $targetWarehouse->storage_location,
                    'document_received_date' => now()->toDateString(),
                    'final_post_date' => now()->toDateString(),
                    'status' => $receiveStatus,
                    'notes' => $itemNotes,
                    'received_by' => $receiver->id,
                ]);

                if ($qtyReceived > 0) {
                    $this->ledgerService->recordIn(
                        warehouse: $targetWarehouse,
                        materialCode: $materialCode,
                        description: $description,
                        uom: $uom,
                        qty: $qtyReceived,
                        referenceNo: $poNumber !== '' ? $poNumber : $lockedTransmittal->transmittal_no,
                        actor: $receiver,
                        binLokasi: $binLokasi,
                        movementType: SparepartStockCard::MOVEMENT_IN,
                        sourceType: SparepartReceipt::class,
                        sourceId: $receipt->id,
                        notes: "Terima Kode 105 {$documentNo} ({$lockedTransmittal->transmittal_no})".($isDiscrepancy ? ' · Kurang: '.abs($qtyDiscrepancy)." {$uom}" : ''),
                    );
                }

                if ($isDiscrepancy) {
                    $discrepancies++;
                    $shortageQty = abs($qtyDiscrepancy);
                    $docPrefix = $matDoc105 !== '' ? "105:{$matDoc105} · " : '';
                    $noteSuffix = $itemNotes !== null ? " [Catatan: {$itemNotes}]" : '';
                    $discrepancySummaries[] = "{$docPrefix}{$materialCode} (Kirim: {$qtySent}, Terima: {$qtyReceived}, Kurang: {$shortageQty} {$uom}){$noteSuffix}";
                } else {
                    $matched++;
                    $docPrefix = $matDoc105 !== '' ? "105:{$matDoc105} · " : '';
                    $binSuffix = $binLokasi !== null ? " [Rak: {$binLokasi}]" : '';
                    $matchedSummaries[] = "{$docPrefix}{$materialCode} ({$qtyReceived} {$uom}){$binSuffix}";
                }
            }

            // Bila seluruh item sudah diterima sebelumnya (idempoten), jangan menimpa jejak audit penerimaan asli
            if ($matched === 0 && $discrepancies === 0 && $skipped > 0) {
                return [
                    'status' => $lockedTransmittal->handover_status ?: 'received',
                    'matched' => 0,
                    'discrepancies' => 0,
                    'skipped' => $skipped,
                ];
            }

            // Rekomputasi status keseluruhan transmittal dari seluruh item
            $freshItems = $lockedTransmittal->items()->get();
            $totalItems = $freshItems->count();
            $doneItems = $freshItems->whereIn('receive_status', ['matched', 'discrepancy'])->count();
            $hasAnyDiscrepancy = $freshItems->contains(fn (WarehouseTransmittalItem $it): bool => $it->receive_status === 'discrepancy');

            $overallStatus = match (true) {
                $totalItems > 0 && $doneItems === $totalItems && $hasAnyDiscrepancy => 'discrepancy',
                $totalItems > 0 && $doneItems === $totalItems => 'received',
                $doneItems > 0 && $hasAnyDiscrepancy => 'discrepancy',
                $doneItems > 0 => 'partially_received',
                default => $lockedTransmittal->handover_status ?: 'sent',
            };

            $lockedTransmittal->update([
                'handover_status' => $overallStatus,
                'target_sparepart_warehouse_id' => $targetWarehouse->id,
                'received_at' => $doneItems > 0 ? now() : $lockedTransmittal->received_at,
                'received_by' => $doneItems > 0 ? $receiver->id : $lockedTransmittal->received_by,
                'handover_notes' => $handoverNotes ?? $lockedTransmittal->handover_notes,
            ]);

            $progressMeta = [
                'done' => $doneItems,
                'total' => $totalItems,
                'overall_status' => $overallStatus,
            ];

            return [
                'status' => $overallStatus,
                'matched' => $matched,
                'discrepancies' => $discrepancies,
                'skipped' => $skipped,
            ];
        });

        // Kirim notifikasi database ke pembuat Transmittal & tim Receiving untuk setiap penerimaan fisik di Gudang SP
        // (baik lengkap/sesuai, diterima sebagian, maupun terdapat kekurangan qty)
        if ($discrepancySummaries !== [] || $matchedSummaries !== []) {
            $this->notifyReceivingOnWarehouseReceipt(
                transmittal: $transmittal,
                targetWarehouse: $targetWarehouse,
                receiver: $receiver,
                creator: $lockedCreator,
                matchedSummaries: $matchedSummaries,
                discrepancySummaries: $discrepancySummaries,
                doneItems: $progressMeta['done'],
                totalItems: $progressMeta['total'],
                overallStatus: $progressMeta['overall_status'],
            );
        }

        return $result;
    }

    /**
     * Mengirim notifikasi database ke pembuat Transmittal & tim Receiving saat Pergudangan Sparepart
     * mengonfirmasi penerimaan barang (diterima lengkap, diterima sebagian, atau kekurangan qty).
     *
     * @param  list<string>  $matchedSummaries
     * @param  list<string>  $discrepancySummaries
     */
    protected function notifyReceivingOnWarehouseReceipt(
        WarehouseTransmittal $transmittal,
        SparepartWarehouse $targetWarehouse,
        User $receiver,
        ?User $creator,
        array $matchedSummaries,
        array $discrepancySummaries,
        int $doneItems,
        int $totalItems,
        string $overallStatus,
    ): void {
        $recipients = $this->resolveReceivingDiscrepancyRecipients($transmittal, $creator, $receiver);

        if ($recipients->isEmpty()) {
            return;
        }

        try {
            $transmittalUrl = null;
            try {
                $transmittalUrl = WarehouseTransmittalResource::getUrl(
                    'edit',
                    ['record' => $transmittal->id],
                    panel: PortalAccessService::PANEL_RECEIVING,
                );
            } catch (\Throwable) {
                $transmittalUrl = url("/receiving/pengiriman-gudang/warehouse-transmittals/{$transmittal->id}/edit");
            }

            $warehouseLabel = "{$targetWarehouse->storage_location} ({$targetWarehouse->name})";
            $hasDiscrepancy = $discrepancySummaries !== [];

            if ($hasDiscrepancy) {
                $title = "Kekurangan Material · {$transmittal->transmittal_no}";
                $bodyParts = [
                    "Dilaporkan oleh {$receiver->name} di Gudang {$warehouseLabel}: ".implode('; ', $discrepancySummaries),
                ];
                if ($matchedSummaries !== []) {
                    $bodyParts[] = 'Sesuai: '.implode('; ', $matchedSummaries);
                }
                $body = implode(' | ', $bodyParts);
                $notification = Notification::make()
                    ->title($title)
                    ->body($body)
                    ->warning();
                $actionColor = 'warning';
            } elseif ($overallStatus === 'received') {
                $title = "Material Diterima Lengkap · {$transmittal->transmittal_no}";
                $body = "Diterima oleh {$receiver->name} di Gudang {$warehouseLabel} ({$doneItems}/{$totalItems} item selesai): "
                    .implode('; ', $matchedSummaries);
                $notification = Notification::make()
                    ->title($title)
                    ->body($body)
                    ->success();
                $actionColor = 'success';
            } else {
                $title = "Material Diterima Gudang ({$doneItems}/{$totalItems} Item) · {$transmittal->transmittal_no}";
                $body = "Diterima oleh {$receiver->name} di Gudang {$warehouseLabel}: "
                    .implode('; ', $matchedSummaries);
                $notification = Notification::make()
                    ->title($title)
                    ->body($body)
                    ->info();
                $actionColor = 'info';
            }

            if (is_string($transmittalUrl) && $transmittalUrl !== '') {
                $notification->actions([
                    Action::make('lihat_transmittal_gudang')
                        ->label('Lihat Transmittal')
                        ->button()
                        ->color($actionColor)
                        ->url($transmittalUrl),
                ]);
            }

            $notification->sendToDatabase($recipients);
        } catch (\Throwable) {
            // Jangan menggagalkan transaksi utama bila driver notifikasi tidak aktif
        }
    }

    /**
     * Menentukan penerima notifikasi kekurangan material di sisi Receiving:
     * pembuat Transmittal + petugas aktif dengan role Receiving (dideduplikasi).
     *
     * @return Collection<int, User>
     */
    protected function resolveReceivingDiscrepancyRecipients(
        WarehouseTransmittal $transmittal,
        ?User $creator,
        User $receiver,
    ): Collection {
        $recipients = collect();

        $primaryCreator = $creator ?? $transmittal->createdBy;
        if ($primaryCreator instanceof User) {
            $recipients->push($primaryCreator);
        }

        try {
            $receivingStaff = User::query()
                ->where('is_active', true)
                ->whereKeyNot($receiver->id)
                ->whereHas('roles', function (Builder $query): void {
                    $query->whereRaw('LOWER(name) LIKE ?', ['%receiving%']);
                })
                ->get();

            foreach ($receivingStaff as $staff) {
                $recipients->push($staff);
            }
        } catch (\Throwable) {
            // Fallback tetap mengirim ke pembuat transmittal bila tabel roles belum tersedia
        }

        return $recipients->unique('id')->values();
    }

    /**
     * Memeriksa apakah setiap item Transmittal (Kode 105 / GRS) yang discan memiliki data MIR di Receiving,
     * beserta qty yang diambil di MIR, nama/unit user pengambil, status nomor reservasi,
     * dan tautan WhatsApp penagihan nomor reservasi bila nomor reservasi belum tersedia.
     *
     * @param  Collection<int, WarehouseTransmittalItem>  $items
     * @return array<int, array{
     *     has_mir: bool,
     *     total_mir_qty: float,
     *     has_missing_reservation: bool,
     *     records: list<array{
     *         mir_id: int,
     *         mir_number: string,
     *         jenis_mir: string,
     *         tanggal: string,
     *         qty_taken: float,
     *         qty_requested: float,
     *         uom: string,
     *         requester_name: string,
     *         requester_npk: ?string,
     *         unit_kerja: string,
     *         no_reservasi: ?string,
     *         has_reservation: bool,
     *         raw_phone: ?string,
     *         whatsapp_phone: ?string,
     *         whatsapp_message: ?string,
     *         whatsapp_url: ?string,
     *         view_url: string
     *     }>
     * }>
     */
    public function resolveMirInfoForItems(Collection $items, ?string $warehouseLabel = null): array
    {
        $result = [];

        if ($items->isEmpty() || ! Schema::hasTable('material_issues')) {
            return $result;
        }

        $hasDetailsTable = Schema::hasTable('material_issue_details');
        $hasMasterUsersTable = Schema::hasTable('sparepart_master_users');
        $hasStatusColumn = Schema::hasColumn('material_issues', 'status');

        foreach ($items as $item) {
            $batchItem = $item->batchItem;
            $doDetail = $item->detail;

            $doDetailId = $item->delivery_order_receipt_detail_id
                ?: $batchItem?->delivery_order_receipt_detail_id;
            $doReceiptId = $batchItem?->delivery_order_receipt_id
                ?: $doDetail?->delivery_order_receipt_id;
            $poNumber = trim((string) ($batchItem?->po_number ?: ($doDetail?->purchaseOrderIssued?->purchase_order_no ?: '')));
            $materialCode = trim((string) ($batchItem?->material_code ?: ($doDetail?->material_code ?: '')));
            $itemNo = trim((string) ($batchItem?->item_no ?: ($doDetail?->item_no ?: '')));
            $description = trim((string) ($batchItem?->description ?: ($doDetail?->description ?: $materialCode)));
            $uom = trim((string) ($batchItem?->uom ?: ($doDetail?->uoi ?: 'EA')));
            $matDoc105 = trim((string) ($batchItem?->mat_doc_105 ?: ''));

            $matchedEntries = collect();

            // 1. Jalur utama: langsung melalui delivery_order_receipt_detail_id pada material_issue_details
            if ($hasDetailsTable && $doDetailId) {
                $details = MaterialIssueDetail::query()
                    ->with('materialIssue')
                    ->where('delivery_order_receipt_detail_id', $doDetailId)
                    ->whereHas('materialIssue', function (Builder $q) use ($hasStatusColumn): void {
                        if ($hasStatusColumn) {
                            $q->where(function (Builder $sub): void {
                                $sub->whereNull('status')
                                    ->orWhere('status', '!=', MaterialIssue::STATUS_DRAFT);
                            });
                        }
                    })
                    ->orderBy('id')
                    ->get();

                foreach ($details as $mirDetail) {
                    if ($mirDetail->materialIssue instanceof MaterialIssue) {
                        $matchedEntries->push([
                            'mir' => $mirDetail->materialIssue,
                            'qty_taken' => (float) ($mirDetail->diserahkan > 0 ? $mirDetail->diserahkan : ($mirDetail->diminta ?? 0)),
                            'qty_requested' => (float) ($mirDetail->diminta ?? 0),
                        ]);
                    }
                }
            }

            // 2. Fallback: cocokan lewat DO / PO + kode material / item_no pada detail MIR
            if ($matchedEntries->isEmpty() && $hasDetailsTable && ($doReceiptId || $poNumber !== '') && ($materialCode !== '' || $itemNo !== '')) {
                $details = MaterialIssueDetail::query()
                    ->with('materialIssue')
                    ->whereHas('materialIssue', function (Builder $q) use ($doReceiptId, $poNumber, $hasStatusColumn): void {
                        if ($hasStatusColumn) {
                            $q->where(function (Builder $statusSub): void {
                                $statusSub->whereNull('status')
                                    ->orWhere('status', '!=', MaterialIssue::STATUS_DRAFT);
                            });
                        }
                        $q->where(function (Builder $sub) use ($doReceiptId, $poNumber): void {
                            if ($doReceiptId) {
                                $sub->orWhere('delivery_order_receipt_id', $doReceiptId);
                            }
                            if ($poNumber !== '') {
                                $sub->orWhere('po_number', $poNumber);
                            }
                        });
                    })
                    ->whereHas('deliveryOrderReceiptDetail', function (Builder $q) use ($materialCode, $itemNo): void {
                        $q->where(function (Builder $sub) use ($materialCode, $itemNo): void {
                            if ($materialCode !== '') {
                                $sub->orWhere('material_code', $materialCode);
                            }
                            if ($itemNo !== '') {
                                $sub->orWhere('item_no', $itemNo);
                            }
                        });
                    })
                    ->orderBy('id')
                    ->get();

                foreach ($details as $mirDetail) {
                    if ($mirDetail->materialIssue instanceof MaterialIssue) {
                        $matchedEntries->push([
                            'mir' => $mirDetail->materialIssue,
                            'qty_taken' => (float) ($mirDetail->diserahkan > 0 ? $mirDetail->diserahkan : ($mirDetail->diminta ?? 0)),
                            'qty_requested' => (float) ($mirDetail->diminta ?? 0),
                        ]);
                    }
                }
            }

            // 3. Fallback MIR Manual (tanpa baris detail) yang terhubung ke DO / PO yang sama
            if ($matchedEntries->isEmpty() && ($doReceiptId || $poNumber !== '')) {
                $manualMirs = MaterialIssue::query()
                    ->when($hasStatusColumn, function (Builder $q): void {
                        $q->where(function (Builder $sub): void {
                            $sub->whereNull('status')
                                ->orWhere('status', '!=', MaterialIssue::STATUS_DRAFT);
                        });
                    })
                    ->where(function (Builder $q) use ($doReceiptId, $poNumber): void {
                        if ($doReceiptId) {
                            $q->orWhere('delivery_order_receipt_id', $doReceiptId);
                        }
                        if ($poNumber !== '') {
                            $q->orWhere('po_number', $poNumber);
                        }
                    })
                    ->when($hasDetailsTable, fn (Builder $q): Builder => $q->doesntHave('materialIssueDetails'))
                    ->orderBy('id')
                    ->get();

                foreach ($manualMirs as $manualMir) {
                    $matchedEntries->push([
                        'mir' => $manualMir,
                        'qty_taken' => 0.0,
                        'qty_requested' => 0.0,
                    ]);
                }
            }

            // Gabungkan bila 1 MIR memiliki lebih dari 1 baris detail untuk material yang sama
            $records = [];
            $totalMirQty = 0.0;
            $hasMissingReservation = false;

            foreach ($matchedEntries->groupBy(fn (array $entry): int => (int) $entry['mir']->id) as $mirId => $group) {
                /** @var MaterialIssue $mir */
                $mir = $group->first()['mir'];
                $qtyTaken = round((float) $group->sum('qty_taken'), 4);
                $qtyRequested = round((float) $group->sum('qty_requested'), 4);
                $totalMirQty = round($totalMirQty + $qtyTaken, 4);

                $noReservasi = trim((string) ($mir->no_reservasi ?? ''));
                $hasReservation = $noReservasi !== '' && ! in_array(Str::upper($noReservasi), ['-', 'N/A', 'NULL', 'BELUM ADA'], true);

                if (! $hasReservation) {
                    $hasMissingReservation = true;
                }

                $requesterName = trim((string) ($mir->diminta_oleh ?: ($mir->diterima_oleh ?: 'User')));
                $requesterNpk = trim((string) ($mir->npk ?? '')) ?: null;
                $unitParts = array_values(array_filter([
                    trim((string) ($mir->departemen ?? '')),
                    trim((string) ($mir->bagian ?? '')),
                ]));

                $rawPhone = trim((string) ($mir->no_hp ?? '')) ?: null;
                if ($rawPhone === null && $hasMasterUsersTable && ($requesterNpk !== null || $requesterName !== 'User')) {
                    $masterPhone = SparepartMasterUser::query()
                        ->whereNotNull('no_hp')
                        ->where('no_hp', '!=', '')
                        ->where(function (Builder $q) use ($requesterNpk, $requesterName): void {
                            if ($requesterNpk !== null) {
                                $q->orWhere('npk', $requesterNpk);
                            }
                            if ($requesterName !== 'User') {
                                $q->orWhere('name', $requesterName);
                            }
                        })
                        ->value('no_hp');

                    $rawPhone = is_string($masterPhone) && trim($masterPhone) !== '' ? trim($masterPhone) : null;
                }

                $whatsappPhone = $this->formatIndonesianWhatsappPhone($rawPhone);
                $mirLabel = trim((string) ($mir->mir_number ?? '')) !== ''
                    ? trim((string) $mir->mir_number)
                    : ($mir->jenis_mir === 'manual' ? "MIR Manual #{$mirId}" : "MIR #{$mirId}");

                $whatsappMessage = null;
                $whatsappUrl = null;

                if (! $hasReservation) {
                    $whatsappMessage = $this->buildReservationReminderMessage(
                        requesterName: $requesterName,
                        mirNumber: $mirLabel,
                        matDoc105: $matDoc105,
                        poNumber: $poNumber,
                        materialCode: $materialCode,
                        description: $description,
                        qtyTaken: $qtyTaken,
                        uom: $uom,
                        warehouseLabel: $warehouseLabel,
                    );

                    if ($whatsappPhone !== null) {
                        $whatsappUrl = 'https://wa.me/'.$whatsappPhone.'?text='.rawurlencode($whatsappMessage);
                    }
                }

                $records[] = [
                    'mir_id' => (int) $mirId,
                    'mir_number' => $mirLabel,
                    'jenis_mir' => (string) ($mir->jenis_mir ?? 'digital'),
                    'tanggal' => $mir->tanggal?->format('d/m/Y') ?? '-',
                    'qty_taken' => $qtyTaken,
                    'qty_requested' => $qtyRequested,
                    'uom' => $uom,
                    'requester_name' => $requesterName,
                    'requester_npk' => $requesterNpk,
                    'unit_kerja' => $unitParts !== [] ? implode(' / ', $unitParts) : '-',
                    'no_reservasi' => $hasReservation ? $noReservasi : null,
                    'has_reservation' => $hasReservation,
                    'raw_phone' => $rawPhone,
                    'whatsapp_phone' => $whatsappPhone,
                    'whatsapp_message' => $whatsappMessage,
                    'whatsapp_url' => $whatsappUrl,
                    'view_url' => $this->resolveMirViewUrl($mir),
                ];
            }

            $result[(int) $item->id] = [
                'has_mir' => $records !== [],
                'total_mir_qty' => $totalMirQty,
                'has_missing_reservation' => $hasMissingReservation,
                'records' => $records,
            ];
        }

        return $result;
    }

    /**
     * Menentukan URL untuk membuka dokumen MIR di tab baru (PDF MIR digital, berkas scan MIR manual,
     * atau fallback ke halaman daftar MIR Receiving di portal Pergudangan).
     */
    public function resolveMirViewUrl(MaterialIssue $mir): string
    {
        if ($mir->jenis_mir === 'digital' && filled($mir->mir_number)) {
            return route('filament.admin.resources.material-issues.print', $mir);
        }

        if (! empty($mir->image_path)) {
            return Storage::url($mir->image_path);
        }

        $search = trim((string) ($mir->mir_number ?: ($mir->po_number ?: '')));

        try {
            return ReceivingMaterialIssueResource::getUrl(
                'index',
                $search !== '' ? ['tableSearch' => $search] : [],
                panel: PortalAccessService::PANEL_WAREHOUSE_SPAREPART,
            );
        } catch (\Throwable) {
            return url('/pergudangan-sparepart/receiving-material-issues'.($search !== '' ? '?tableSearch='.rawurlencode($search) : ''));
        }
    }

    /**
     * Menormalkan nomor telepon Indonesia menjadi format internasional `62...` untuk tautan `wa.me`.
     */
    public function formatIndonesianWhatsappPhone(?string $rawPhone): ?string
    {
        if ($rawPhone === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $rawPhone) ?? '';
        if ($digits === '' || strlen($digits) < 9) {
            return null;
        }

        if (str_starts_with($digits, '620')) {
            $digits = '62'.substr($digits, 3);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return strlen($digits) >= 10 ? $digits : null;
    }

    /**
     * Menyusun teks pesan WhatsApp yang sopan dengan ucapan pembuka default
     * untuk menagih nomor Reservasi kepada user pengambil MIR.
     */
    public function buildReservationReminderMessage(
        string $requesterName,
        string $mirNumber,
        string $matDoc105,
        string $poNumber,
        string $materialCode,
        string $description,
        float $qtyTaken,
        string $uom,
        ?string $warehouseLabel = null,
    ): string {
        $hour = (int) now()->setTimezone('Asia/Makassar')->format('H');
        $greeting = match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat pagi',
            $hour >= 11 && $hour < 15 => 'Selamat siang',
            $hour >= 15 && $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        $warehouseText = filled($warehouseLabel)
            ? "Unit Pergudangan Sparepart ({$warehouseLabel})"
            : 'Unit Pergudangan Sparepart';

        $qtyFormatted = $qtyTaken > 0
            ? rtrim(rtrim(number_format($qtyTaken, 3, ',', '.'), '0'), ',')." {$uom}"
            : 'sesuai dokumen MIR';

        $lines = [
            "Assalamu'alaikum / {$greeting} Bapak/Ibu {$requesterName},",
            '',
            "Perkenalkan, kami dari {$warehouseText} Departemen PP&P PT Pupuk Kalimantan Timur.",
            '',
            'Berdasarkan pemeriksaan penerimaan fisik barang dari Receiving, terdapat selisih kuantitas pada material yang tercatat sudah diambil melalui MIR berikut:',
        ];

        if ($matDoc105 !== '') {
            $lines[] = "- Kode 105 / GRS : {$matDoc105}";
        }
        if ($poNumber !== '') {
            $lines[] = "- Nomor PO : {$poNumber}";
        }
        if ($materialCode !== '') {
            $lines[] = "- Material : {$materialCode}".($description !== '' && $description !== $materialCode ? " — {$description}" : '');
        }
        $lines[] = "- Nomor MIR : {$mirNumber}";
        $lines[] = "- Qty Diambil (MIR) : {$qtyFormatted}";
        $lines[] = '';
        $lines[] = 'Pada dokumen MIR tersebut, nomor *Reservasi* belum tercantum. Mohon bantuannya untuk menginformasikan atau mengirimkan nomor *Reservasi* atas pengambilan material tersebut agar pencocokan stok dan administrasi gudang dapat segera kami selesaikan.';
        $lines[] = '';
        $lines[] = 'Terima kasih atas perhatian dan kerja samanya.';

        return implode("\n", $lines);
    }
}
