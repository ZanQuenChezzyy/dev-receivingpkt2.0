<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningMrSrRequests\Pages;

use App\Filament\PlanningNonSp\Resources\PlanningMrSrRequests\PlanningMrSrRequestResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanningMrSrRequest extends EditRecord
{
    protected static string $resource = PlanningMrSrRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
