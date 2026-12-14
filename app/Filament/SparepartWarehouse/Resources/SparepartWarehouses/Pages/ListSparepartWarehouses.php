<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartWarehouses\Pages;

use App\Filament\SparepartWarehouse\Resources\SparepartWarehouses\SparepartWarehouseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSparepartWarehouses extends ListRecords
{
    protected static string $resource = SparepartWarehouseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Gudang'),
        ];
    }
}
