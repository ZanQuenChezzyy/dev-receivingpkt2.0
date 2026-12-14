<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartLoanReceipts\Pages;

use App\Filament\SparepartWarehouse\Resources\SparepartLoanReceipts\SparepartLoanReceiptResource;
use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Services\SparepartLoanHandoverService;
use App\Services\SparepartWarehouseAccessService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateSparepartLoanReceipt extends CreateRecord
{
    protected static string $resource = SparepartLoanReceiptResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = Auth::user();
        $warehouse = SparepartWarehouse::query()->find($data['sparepart_warehouse_id'] ?? null);

        if ($user instanceof User && $warehouse instanceof SparepartWarehouse) {
            app(SparepartWarehouseAccessService::class)->assertCanManageWarehouse($user, $warehouse);
        }

        $data['loan_no'] = app(SparepartLoanHandoverService::class)->generateLoanNumber();
        $data['status'] = 'menunggu_terima';
        $data['receiving_handed_by'] = Auth::id();

        return $data;
    }
}
