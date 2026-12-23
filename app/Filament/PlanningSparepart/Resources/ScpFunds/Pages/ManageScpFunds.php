<?php

namespace App\Filament\PlanningSparepart\Resources\ScpFunds\Pages;

use App\Filament\PlanningSparepart\Resources\ScpFunds\ScpFundResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageScpFunds extends ManageRecords
{
    protected static string $resource = ScpFundResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->modalWidth('md'),
        ];
    }
}
