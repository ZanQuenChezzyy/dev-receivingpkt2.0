<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartMasterPlantAreas\Pages;

use App\Filament\SparepartWarehouse\Resources\SparepartMasterPlantAreas\SparepartMasterPlantAreaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSparepartMasterPlantAreas extends ListRecords
{
    protected static string $resource = SparepartMasterPlantAreaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Pabrik & Area'),
        ];
    }
}
