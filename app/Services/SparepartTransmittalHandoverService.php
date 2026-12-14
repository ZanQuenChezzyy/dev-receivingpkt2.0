<?php

namespace App\Services;

use App\Models\SparepartReceipt;
use App\Models\SparepartStockCard;
use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Models\WarehouseTransmittal;
use App\Models\WarehouseTransmittalItem;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SparepartTransmittalHandoverService
{
    public function __construct(
        private readonly SparepartWarehouseAccessService $accessService,
        private readonly SparepartStockLedgerService $ledgerService,
    ) {}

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
        $matDoc = $clean;
        if (preg_match('/^(\d{10})\d{4}$/', $clean, $matches)) {
            $matDoc = $matches[1];
        }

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

        $discrepancySummaries = [];

        $result = DB::transaction(function () use (
            $transmittal,
            $targetWarehouse,
            $itemsPayload,
            $receiver,
            $handoverNotes,
            &$discrepancySummaries,
        ): array {
            /** @var WarehouseTransmittal $lockedTransmittal */
            $lockedTransmittal = WarehouseTransmittal::query()
                ->with(['items.batchItem', 'items.detail.purchaseOrderIssued', 'createdBy'])
                ->whereKey($transmittal->id)
                ->lockForUpdate()
                ->firstOrFail();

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
                $documentNo = (string) ($batchItem?->mat_doc_105 ?: $lockedTransmittal->transmittal_no);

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
                        notes: "Terima Transmittal {$lockedTransmittal->transmittal_no}".($isDiscrepancy ? " (Selisih BOH: {$qtyDiscrepancy})" : ''),
                    );
                }

                if ($isDiscrepancy) {
                    $discrepancies++;
                    $discrepancySummaries[] = "{$materialCode} (Kirim: {$qtySent}, Terima: {$qtyReceived}, Selisih: {$qtyDiscrepancy} {$uom})";
                } else {
                    $matched++;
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

            return [
                'status' => $overallStatus,
                'matched' => $matched,
                'discrepancies' => $discrepancies,
                'skipped' => $skipped,
            ];
        });

        // Kirim notifikasi database ke petugas Receiving pembuat Transmittal bila ditemukan selisih BOH
        if ($discrepancySummaries !== [] && $transmittal->createdBy instanceof User) {
            try {
                Notification::make()
                    ->title("Selisih BOH pada Transmittal {$transmittal->transmittal_no}")
                    ->body(
                        "Dikonfirmasi oleh {$receiver->name} di {$targetWarehouse->storage_location}: "
                        .implode('; ', $discrepancySummaries)
                    )
                    ->warning()
                    ->sendToDatabase($transmittal->createdBy);
            } catch (\Throwable) {
                // Jangan menggagalkan transaksi utama bila driver notifikasi tidak aktif
            }
        }

        return $result;
    }
}
