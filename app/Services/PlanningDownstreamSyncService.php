<?php

namespace App\Services;

use App\Models\PlanningMaterial;
use App\Models\PlanningMrSrRequest;
use App\Models\PlanningPrItem;
use App\Models\PlanningPrPo;
use App\Models\PlanningPurchaseRequisition;
use App\Models\PurchaseOrderIssued;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PlanningDownstreamSyncService
{
    public function __construct(
        public PlanningStockSyncService $stockSync,
    ) {}

    /**
     * Status Delivery Order di Receiving yang menandakan barang sudah masuk GRS/Gudang (sehingga mengurangi sisa BOO).
     *
     * @var list<string>
     */
    private const GRS_COMPLETED_STATUSES = [
        'GRS',
        'Selesai',
        'Completed',
        'Diserahkan ke Gudang',
    ];

    /**
     * Menghubungkan PurchaseOrderIssued dari Receiving ke PR di Pusat PR (mendukung Multi-PO lintas rekanan),
     * memajukan PR ke Tahap 8 (Sudah PO), menandai MR/SR REALISASI, dan menyegarkan BOO material terkait.
     */
    public function attachPoToPr(
        PlanningPurchaseRequisition $pr,
        PurchaseOrderIssued $po,
        ?float $overrideQuantity = null,
    ): PlanningPrPo {
        $quantity = $overrideQuantity ?? (float) $po->qty_po;
        $cleanedVendor = PurchaseOrderIssued::cleanVendorName($po->vendor_name) ?: $po->vendor_name;

        $prPo = PlanningPrPo::query()->updateOrCreate(
            [
                'planning_purchase_requisition_id' => $pr->id,
                'po_number' => $po->purchase_order_no,
                'purchase_order_issued_id' => $po->id,
            ],
            [
                'po_date' => $po->date_create,
                'vendor_name' => $cleanedVendor,
                'material_code' => $po->material_code,
                'quantity' => $quantity,
                'uom' => $po->uoi ?: 'Kg',
                'amount_idr' => (float) $po->total_amount_in_lc,
                'eta_date' => $po->delivery_date_po,
            ],
        );

        $latestEta = $po->delivery_date_po ?? $pr->target_eta_date;

        $pr->forceFill([
            'current_stage' => 8,
            'status' => 'Sudah PO',
            'is_on_hold' => false,
            'target_eta_date' => $latestEta,
        ])->save();

        if (Schema::hasTable('planning_mr_sr_requests')) {
            PlanningMrSrRequest::query()
                ->where('planning_purchase_requisition_id', $pr->id)
                ->update(['status' => 'REALISASI']);
        }

        if (Schema::hasTable('planning_materials')) {
            $materialIds = $pr->items()->whereNotNull('planning_material_id')->pluck('planning_material_id')->unique()->all();
            $materials = PlanningMaterial::query()
                ->where(function ($q) use ($materialIds, $po): void {
                    if ($materialIds !== []) {
                        $q->whereIn('id', $materialIds);
                    }
                    if (! empty($po->material_code)) {
                        $q->orWhere('material_code', $po->material_code);
                    }
                })
                ->get();

            foreach ($materials as $material) {
                $this->recalculateMaterialBoo($material);
            }
        }

        return $prPo;
    }

    /**
     * Menghitung ulang BOO (Balance On Order = PR aktif belum PO + sisa PO belum GRS di Receiving) serta menyegarkan Qty QC.
     */
    public function recalculateMaterialBoo(PlanningMaterial $material): float
    {
        $openPrQty = 0.0;
        $openPoQty = 0.0;

        if (Schema::hasTable('planning_purchase_requisitions') && Schema::hasTable('planning_pr_items')) {
            $openPrQty = (float) PlanningPrItem::query()
                ->where(function ($q) use ($material): void {
                    $q->where('planning_material_id', $material->id)
                        ->orWhere('material_code', $material->material_code);
                })
                ->whereHas('purchaseRequisition', function ($q): void {
                    $q->where('current_stage', '<', 8);
                })
                ->sum('quantity');
        }

        if (Schema::hasTable('planning_pr_pos')) {
            $prPos = PlanningPrPo::query()
                ->where(function ($q) use ($material): void {
                    $q->where('material_code', $material->material_code)
                        ->orWhereHas('purchaseRequisition.items', function ($sub) use ($material): void {
                            $sub->where('planning_material_id', $material->id)
                                ->orWhere('material_code', $material->material_code);
                        });
                })
                ->get();

            $hasDoTables = Schema::hasTable('delivery_order_receipts')
                && Schema::hasTable('delivery_order_receipt_details');

            foreach ($prPos as $prPo) {
                $grsReceivedQty = 0.0;

                if ($hasDoTables) {
                    $detailQuery = DB::table('delivery_order_receipt_details as d')
                        ->join('delivery_order_receipts as r', 'r.id', '=', 'd.delivery_order_receipt_id')
                        ->whereIn('r.status', self::GRS_COMPLETED_STATUSES);

                    if ($prPo->purchase_order_issued_id !== null) {
                        $detailQuery->where('d.purchase_order_issued_id', $prPo->purchase_order_issued_id);
                    } else {
                        $detailQuery->where('d.material_code', $material->material_code);
                    }

                    $grsReceivedQty = (float) $detailQuery->sum('d.quantity');
                }

                $openPoQty += max(0.0, (float) $prPo->quantity - $grsReceivedQty);
            }
        }

        $totalBoo = round($openPrQty + $openPoQty, 3);
        $material->forceFill(['boo' => $totalBoo])->save();

        $this->stockSync->syncQcQuantityFromReceiving($material);

        return $totalBoo;
    }

    /**
     * Menyegarkan BOO dan Qty QC untuk seluruh material perencanaan 6 komoditas.
     */
    public function recalculateAllMaterialsBooAndQc(): int
    {
        if (! Schema::hasTable('planning_materials')) {
            return 0;
        }

        $materials = PlanningMaterial::query()->get();
        foreach ($materials as $material) {
            $this->recalculateMaterialBoo($material);
        }

        return $materials->count();
    }
}
