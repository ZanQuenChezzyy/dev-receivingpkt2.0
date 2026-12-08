<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningVendors\Pages;

use App\Filament\PlanningNonSp\Resources\PlanningVendors\PlanningVendorResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanningVendor extends EditRecord
{
    protected static string $resource = PlanningVendorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
