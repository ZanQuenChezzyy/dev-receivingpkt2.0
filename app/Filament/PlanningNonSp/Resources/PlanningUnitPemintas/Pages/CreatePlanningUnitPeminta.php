<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningUnitPemintas\Pages;

use App\Filament\PlanningNonSp\Resources\PlanningUnitPemintas\PlanningUnitPemintaResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePlanningUnitPeminta extends CreateRecord
{
    protected static string $resource = PlanningUnitPemintaResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
