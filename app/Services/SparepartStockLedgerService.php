<?php

namespace App\Services;

use App\Models\SparepartStock;
use App\Models\SparepartStockCard;
use App\Models\SparepartWarehouse;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class SparepartStockLedgerService
{
    public function __construct(
        private readonly SparepartWarehouseAccessService $accessService,
    ) {}

    public function recordIn(
        SparepartWarehouse $warehouse,
        string $materialCode,
        ?string $description,
        ?string $uom,
        float $qty,
        ?string $referenceNo = null,
        ?User $actor = null,
        ?string $binLokasi = null,
        string $movementType = SparepartStockCard::MOVEMENT_IN,
        ?string $sourceType = null,
        ?int $sourceId = null,
        ?string $notes = null,
        ?Carbon $transactionDate = null,
        bool $enforceScope = false,
    ): SparepartStock {
        if ($qty < 0) {
            throw new InvalidArgumentException('Jumlah penerimaan (qty) tidak boleh bernilai negatif.');
        }

        if ($enforceScope && $actor instanceof User) {
            $this->accessService->assertCanManageWarehouse($actor, $warehouse);
        }

        $cleanCode = trim($materialCode);
        if ($cleanCode === '') {
            throw new InvalidArgumentException('Kode material SAP wajib diisi.');
        }

        return DB::transaction(function () use (
            $warehouse,
            $cleanCode,
            $description,
            $uom,
            $qty,
            $referenceNo,
            $actor,
            $binLokasi,
            $movementType,
            $sourceType,
            $sourceId,
            $notes,
            $transactionDate,
        ): SparepartStock {
            $stock = SparepartStock::query()
                ->where('sparepart_warehouse_id', $warehouse->id)
                ->where('material_code_sap', $cleanCode)
                ->lockForUpdate()
                ->first();

            if (! $stock instanceof SparepartStock) {
                SparepartStock::query()->insertOrIgnore([
                    'sparepart_warehouse_id' => $warehouse->id,
                    'material_code_sap' => $cleanCode,
                    'description' => $description ?: $cleanCode,
                    'uom' => $uom ?: 'EA',
                    'qty_boh' => 0,
                    'qty_issued_total' => 0,
                    'bin_lokasi' => $binLokasi,
                    'sap_storage_label' => "{$warehouse->storage_location} - {$warehouse->name}",
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $stock = SparepartStock::query()
                    ->where('sparepart_warehouse_id', $warehouse->id)
                    ->where('material_code_sap', $cleanCode)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $newBoh = round((float) $stock->qty_boh + $qty, 4);
            $updates = ['qty_boh' => $newBoh];

            if (filled($description) && blank($stock->description)) {
                $updates['description'] = $description;
            }
            if (filled($uom) && blank($stock->uom)) {
                $updates['uom'] = $uom;
            }
            if (filled($binLokasi)) {
                $updates['bin_lokasi'] = trim($binLokasi);
            }

            $stock->update($updates);

            SparepartStockCard::query()->create([
                'sparepart_warehouse_id' => $warehouse->id,
                'sparepart_stock_id' => $stock->id,
                'transaction_date' => $transactionDate ?? now(),
                'material_code_sap' => $cleanCode,
                'description' => $description ?: $stock->description,
                'reference_no' => $referenceNo,
                'movement_type' => $movementType,
                'qty_in' => round($qty, 4),
                'qty_out' => 0,
                'sisa_stok' => $newBoh,
                'is_negative_stock' => $newBoh < 0,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'notes' => $notes,
                'created_by' => $actor?->id,
            ]);

            return $stock->fresh();
        });
    }

    /**
     * @return array{
     *     stock: SparepartStock,
     *     card: SparepartStockCard,
     *     boh_before: float,
     *     boh_after: float,
     *     is_negative_stock: bool
     * }
     */
    public function recordOut(
        SparepartWarehouse $warehouse,
        string $materialCode,
        ?string $description,
        ?string $uom,
        float $qty,
        ?string $referenceNo = null,
        ?User $actor = null,
        bool $allowNegative = true,
        string $movementType = SparepartStockCard::MOVEMENT_OUT,
        ?string $sourceType = null,
        ?int $sourceId = null,
        ?string $notes = null,
        ?Carbon $transactionDate = null,
        bool $enforceScope = false,
    ): array {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Jumlah pengeluaran (qty) harus lebih besar dari nol.');
        }

        if ($enforceScope && $actor instanceof User) {
            $this->accessService->assertCanManageWarehouse($actor, $warehouse);
        }

        $cleanCode = trim($materialCode);
        if ($cleanCode === '') {
            throw new InvalidArgumentException('Kode material SAP wajib diisi.');
        }

        return DB::transaction(function () use (
            $warehouse,
            $cleanCode,
            $description,
            $uom,
            $qty,
            $referenceNo,
            $actor,
            $allowNegative,
            $movementType,
            $sourceType,
            $sourceId,
            $notes,
            $transactionDate,
        ): array {
            $stock = SparepartStock::query()
                ->where('sparepart_warehouse_id', $warehouse->id)
                ->where('material_code_sap', $cleanCode)
                ->lockForUpdate()
                ->first();

            if (! $stock instanceof SparepartStock) {
                SparepartStock::query()->insertOrIgnore([
                    'sparepart_warehouse_id' => $warehouse->id,
                    'material_code_sap' => $cleanCode,
                    'description' => $description ?: $cleanCode,
                    'uom' => $uom ?: 'EA',
                    'qty_boh' => 0,
                    'qty_issued_total' => 0,
                    'sap_storage_label' => "{$warehouse->storage_location} - {$warehouse->name}",
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $stock = SparepartStock::query()
                    ->where('sparepart_warehouse_id', $warehouse->id)
                    ->where('material_code_sap', $cleanCode)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $bohBefore = round((float) $stock->qty_boh, 4);
            $bohAfter = round($bohBefore - $qty, 4);

            if (! $allowNegative && $bohAfter < 0) {
                throw new RuntimeException(
                    "Stok material {$cleanCode} di {$warehouse->storage_location} tidak mencukupi (BOH: {$bohBefore}, diminta: {$qty})."
                );
            }

            $isNegative = $bohAfter < 0;

            $stock->update([
                'qty_boh' => $bohAfter,
                'qty_issued_total' => round((float) $stock->qty_issued_total + $qty, 4),
            ]);

            $card = SparepartStockCard::query()->create([
                'sparepart_warehouse_id' => $warehouse->id,
                'sparepart_stock_id' => $stock->id,
                'transaction_date' => $transactionDate ?? now(),
                'material_code_sap' => $cleanCode,
                'description' => $description ?: $stock->description,
                'reference_no' => $referenceNo,
                'movement_type' => $movementType,
                'qty_in' => 0,
                'qty_out' => round($qty, 4),
                'sisa_stok' => $bohAfter,
                'is_negative_stock' => $isNegative,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'notes' => $notes,
                'created_by' => $actor?->id,
            ]);

            return [
                'stock' => $stock->fresh(),
                'card' => $card,
                'boh_before' => $bohBefore,
                'boh_after' => $bohAfter,
                'is_negative_stock' => $isNegative,
            ];
        });
    }

    public function adjustStock(
        SparepartStock $stock,
        float $newQtyBoh,
        string $reason,
        User $actor,
        ?string $binLokasi = null,
    ): SparepartStock {
        $warehouse = $stock->warehouse;
        if (! $warehouse instanceof SparepartWarehouse) {
            throw new RuntimeException('Data gudang pada stok tidak ditemukan.');
        }

        $this->accessService->assertCanManageWarehouse($actor, $warehouse);

        return DB::transaction(function () use ($stock, $warehouse, $newQtyBoh, $reason, $actor, $binLokasi): SparepartStock {
            $locked = SparepartStock::query()
                ->whereKey($stock->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldBoh = round((float) $locked->qty_boh, 4);
            $targetBoh = round($newQtyBoh, 4);
            $delta = round($targetBoh - $oldBoh, 4);

            $updates = ['qty_boh' => $targetBoh];
            if ($binLokasi !== null) {
                $updates['bin_lokasi'] = trim($binLokasi) !== '' ? trim($binLokasi) : null;
            }

            $locked->update($updates);

            SparepartStockCard::query()->create([
                'sparepart_warehouse_id' => $warehouse->id,
                'sparepart_stock_id' => $locked->id,
                'transaction_date' => now(),
                'material_code_sap' => $locked->material_code_sap,
                'description' => $locked->description,
                'reference_no' => 'ADJ-'.now()->format('YmdHis'),
                'movement_type' => SparepartStockCard::MOVEMENT_ADJUSTMENT,
                'qty_in' => $delta > 0 ? $delta : 0,
                'qty_out' => $delta < 0 ? abs($delta) : 0,
                'sisa_stok' => $targetBoh,
                'is_negative_stock' => $targetBoh < 0,
                'source_type' => SparepartStock::class,
                'source_id' => $locked->id,
                'notes' => trim($reason) !== '' ? trim($reason) : 'Penyesuaian stok manual',
                'created_by' => $actor->id,
            ]);

            return $locked->fresh();
        });
    }
}
