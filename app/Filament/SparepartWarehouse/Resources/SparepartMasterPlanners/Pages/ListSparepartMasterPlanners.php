<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartMasterPlanners\Pages;

use App\Filament\SparepartWarehouse\Resources\SparepartMasterPlanners\SparepartMasterPlannerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSparepartMasterPlanners extends ListRecords
{
    protected static string $resource = SparepartMasterPlannerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Planner'),
        ];
    }
}
