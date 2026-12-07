<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\Pages;

use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\PlanningPurchaseRequisitionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlanningPurchaseRequisitions extends ListRecords
{
    protected static string $resource = PlanningPurchaseRequisitionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Buat Draft PR / OE Baru'),
        ];
    }
}
