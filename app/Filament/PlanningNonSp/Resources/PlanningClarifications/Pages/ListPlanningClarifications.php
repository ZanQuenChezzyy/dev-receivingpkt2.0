<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningClarifications\Pages;

use App\Filament\PlanningNonSp\Resources\PlanningClarifications\PlanningClarificationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlanningClarifications extends ListRecords
{
    protected static string $resource = PlanningClarificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Registrasi Surat Klarifikasi Baru'),
        ];
    }
}
