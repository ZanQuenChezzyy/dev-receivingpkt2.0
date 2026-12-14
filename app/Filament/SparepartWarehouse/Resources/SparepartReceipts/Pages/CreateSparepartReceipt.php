<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartReceipts\Pages;

use App\Filament\SparepartWarehouse\Resources\SparepartReceipts\SparepartReceiptResource;
use App\Models\SparepartReceipt;
use App\Models\SparepartStockCard;
use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Services\SparepartStockLedgerService;
use App\Services\SparepartWarehouseAccessService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreateSparepartReceipt extends CreateRecord
{
    protected static string $resource = SparepartReceiptResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $user = Auth::user();
        $warehouse = SparepartWarehouse::query()->find($data['sparepart_warehouse_id'] ?? null);

        if ($user instanceof User && $warehouse instanceof SparepartWarehouse) {
            app(SparepartWarehouseAccessService::class)->assertCanManageWarehouse($user, $warehouse);
        }

        return DB::transaction(function () use ($data, $warehouse, $user): SparepartReceipt {
            $data['status'] = 'manual';
            $data['qty_sent'] = $data['qty_received'] ?? 0;
            $data['qty_discrepancy'] = 0;
            $data['received_by'] = Auth::id();

            /** @var SparepartReceipt $receipt */
            $receipt = SparepartReceipt::query()->create($data);

            if ($warehouse instanceof SparepartWarehouse && (float) $receipt->qty_received > 0) {
                app(SparepartStockLedgerService::class)->recordIn(
                    warehouse: $warehouse,
                    materialCode: $receipt->material_code_sap,
                    description: $receipt->description,
                    uom: $receipt->uom,
                    qty: (float) $receipt->qty_received,
                    referenceNo: $receipt->po_number ?: $receipt->document_no,
                    actor: $user instanceof User ? $user : null,
                    binLokasi: $receipt->location,
                    movementType: SparepartStockCard::MOVEMENT_IN,
                    sourceType: SparepartReceipt::class,
                    sourceId: $receipt->id,
                    notes: 'Penerimaan manual gudang',
                );
            }

            return $receipt;
        });
    }
}
