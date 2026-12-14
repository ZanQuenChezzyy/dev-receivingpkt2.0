<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartLoanReceipts\Pages;

use App\Filament\SparepartWarehouse\Resources\SparepartLoanReceipts\SparepartLoanReceiptResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSparepartLoanReceipts extends ListRecords
{
    protected static string $resource = SparepartLoanReceiptResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Catat Peminjaman User'),
        ];
    }
}
