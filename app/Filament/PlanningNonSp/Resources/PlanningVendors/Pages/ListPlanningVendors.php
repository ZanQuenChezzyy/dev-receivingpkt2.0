<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningVendors\Pages;

use App\Filament\PlanningNonSp\Resources\PlanningVendors\PlanningVendorResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlanningVendors extends ListRecords
{
    protected static string $resource = PlanningVendorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Rekanan / Vendor'),
        ];
    }
}
