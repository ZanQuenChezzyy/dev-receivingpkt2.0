<?php

namespace App\Services;

use App\Enums\PlanningCommodityGroup;
use App\Models\DeliveryOrderReceiptDetail;
use App\Models\PlanningMaterial;
use Illuminate\Support\Facades\Schema;

class PlanningStockSyncService
{
    /**
     * Menarik kuantitas barang yang sudah diterima di Receiving namun masih dalam tahap pemeriksaan QC (belum GRS / RDTV).
     */
    public function syncQcQuantityFromReceiving(PlanningMaterial $material): float
    {
        if (
            ! Schema::hasTable('delivery_order_receipt_details')
            || ! Schema::hasTable('delivery_order_receipts')
        ) {
            return (float) $material->qc_qty;
        }

        $qcQty = (float) DeliveryOrderReceiptDetail::query()
            ->where('material_code', $material->material_code)
            ->whereHas('deliveryOrderReceipt', function ($query): void {
                $query->where(function ($sub): void {
                    $sub->whereNull('status')
                        ->orWhereNotIn('status', ['GRS', 'RDTV']);
                });
            })
            ->sum('quantity');

        $material->update([
            'qc_qty' => $qcQty,
            'last_stock_synced_at' => now(),
        ]);

        return $qcQty;
    }

    /**
     * Menyinkronkan kuantitas QC untuk seluruh material perencanaan yang terdaftar.
     */
    public function syncAllQcQuantities(): int
    {
        $materials = PlanningMaterial::query()->get();
        foreach ($materials as $material) {
            $this->syncQcQuantityFromReceiving($material);
        }

        return $materials->count();
    }

    /**
     * Memperbarui saldo stok BOH, pemakaian bulanan, dan ROP dari array baris CSV/Excel.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    public function importStockSnapshotRows(array $rows): int
    {
        $updated = 0;

        foreach ($rows as $row) {
            $code = trim((string) ($row['material_code'] ?? ''));
            if ($code === '') {
                continue;
            }

            $commodity = PlanningCommodityGroup::tryFrom((string) ($row['commodity_group'] ?? ''))
                ?? PlanningCommodityGroup::ChemicalMethanol;

            PlanningMaterial::query()->updateOrCreate(
                ['material_code' => $code],
                [
                    'name' => trim((string) ($row['name'] ?? $code)),
                    'commodity_group' => $commodity,
                    'material_group' => $row['material_group'] ?? null,
                    'purchasing_group' => $row['purchasing_group'] ?? null,
                    'uom' => trim((string) ($row['uom'] ?? 'Kg')) ?: 'Kg',
                    'boh' => (float) ($row['boh'] ?? 0),
                    'boo' => (float) ($row['boo'] ?? 0),
                    'monthly_usage' => (float) ($row['monthly_usage'] ?? 0),
                    'min_stock' => (float) ($row['min_stock'] ?? 0),
                    'safety_stock' => (float) ($row['safety_stock'] ?? 0),
                    'rop' => (float) ($row['rop'] ?? 0),
                    'last_stock_synced_at' => now(),
                ]
            );

            $updated++;
        }

        return $updated;
    }
}
