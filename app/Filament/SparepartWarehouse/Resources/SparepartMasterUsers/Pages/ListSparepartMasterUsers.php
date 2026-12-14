<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartMasterUsers\Pages;

use App\Filament\SparepartWarehouse\Resources\SparepartMasterUsers\SparepartMasterUserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSparepartMasterUsers extends ListRecords
{
    protected static string $resource = SparepartMasterUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Master User'),
        ];
    }
}
