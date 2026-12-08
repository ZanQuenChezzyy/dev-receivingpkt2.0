<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningUnitPemintas\Pages;

use App\Filament\PlanningNonSp\Resources\PlanningUnitPemintas\PlanningUnitPemintaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlanningUnitPemintas extends ListRecords
{
    protected static string $resource = PlanningUnitPemintaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Unit Kerja'),
        ];
    }
}
