<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningVendors\Pages;

use App\Filament\PlanningNonSp\Resources\PlanningVendors\PlanningVendorResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePlanningVendor extends CreateRecord
{
    protected static string $resource = PlanningVendorResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
