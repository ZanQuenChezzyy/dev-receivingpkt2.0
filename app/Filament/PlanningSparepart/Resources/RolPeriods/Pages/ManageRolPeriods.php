<?php

namespace App\Filament\PlanningSparepart\Resources\RolPeriods\Pages;

use App\Filament\PlanningSparepart\Resources\RolPeriods\RolPeriodResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageRolPeriods extends ManageRecords
{
    protected static string $resource = RolPeriodResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->modalWidth('xl'),
        ];
    }
}
