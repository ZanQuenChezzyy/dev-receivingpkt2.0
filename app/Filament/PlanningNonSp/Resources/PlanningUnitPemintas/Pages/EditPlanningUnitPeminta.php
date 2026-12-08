<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningUnitPemintas\Pages;

use App\Filament\PlanningNonSp\Resources\PlanningUnitPemintas\PlanningUnitPemintaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanningUnitPeminta extends EditRecord
{
    protected static string $resource = PlanningUnitPemintaResource::class;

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
