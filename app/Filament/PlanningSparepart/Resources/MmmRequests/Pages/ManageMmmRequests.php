<?php

namespace App\Filament\PlanningSparepart\Resources\MmmRequests\Pages;

use App\Filament\PlanningSparepart\Resources\MmmRequests\MmmRequestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMmmRequests extends ManageRecords
{
    protected static string $resource = MmmRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->modalWidth('2xl'),
        ];
    }
}
