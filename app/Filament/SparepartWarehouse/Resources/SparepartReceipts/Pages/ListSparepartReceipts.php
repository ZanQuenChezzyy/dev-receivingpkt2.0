<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartReceipts\Pages;

use App\Filament\SparepartWarehouse\Resources\SparepartReceipts\SparepartReceiptResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSparepartReceipts extends ListRecords
{
    protected static string $resource = SparepartReceiptResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Penerimaan Manual'),
        ];
    }
}
