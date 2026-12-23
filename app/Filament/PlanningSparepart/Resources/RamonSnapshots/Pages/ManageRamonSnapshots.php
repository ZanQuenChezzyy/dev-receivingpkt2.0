<?php

namespace App\Filament\PlanningSparepart\Resources\RamonSnapshots\Pages;

use App\Filament\PlanningSparepart\Resources\RamonSnapshots\RamonSnapshotResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageRamonSnapshots extends ManageRecords
{
    protected static string $resource = RamonSnapshotResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->modalWidth('4xl'),
        ];
    }
}
