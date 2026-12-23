<?php

namespace App\Filament\PlanningSparepart\Resources\RotorEvaluations\Pages;

use App\Filament\PlanningSparepart\Resources\RotorEvaluations\RotorEvaluationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageRotorEvaluations extends ManageRecords
{
    protected static string $resource = RotorEvaluationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->modalWidth('2xl'),
        ];
    }
}
