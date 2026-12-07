<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningMrSrRequests\Pages;

use App\Filament\PlanningNonSp\Resources\PlanningMrSrRequests\PlanningMrSrRequestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlanningMrSrRequests extends ListRecords
{
    protected static string $resource = PlanningMrSrRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Registrasi MR / SR Baru'),
        ];
    }
}
