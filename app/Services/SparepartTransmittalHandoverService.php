<?php

namespace App\Services;

use App\Filament\Resources\WarehouseTransmittals\WarehouseTransmittalResource;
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
}
