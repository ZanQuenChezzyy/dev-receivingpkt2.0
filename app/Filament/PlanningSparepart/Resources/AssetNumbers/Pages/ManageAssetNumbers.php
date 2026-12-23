<?php

namespace App\Filament\PlanningSparepart\Resources\AssetNumbers\Pages;

use App\Filament\PlanningSparepart\Resources\AssetNumbers\AssetNumberResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageAssetNumbers extends ManageRecords
{
    protected static string $resource = AssetNumberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->modalWidth('2xl'),
        ];
    }
}
