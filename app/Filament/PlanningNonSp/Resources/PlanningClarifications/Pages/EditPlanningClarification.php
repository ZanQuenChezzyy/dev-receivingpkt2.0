<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningClarifications\Pages;

use App\Filament\PlanningNonSp\Resources\PlanningClarifications\PlanningClarificationResource;
use App\Models\PlanningClarification;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanningClarification extends EditRecord
{
    protected static string $resource = PlanningClarificationResource::class;

    protected function getHeaderActions(): array
    {
        $record = $this->getRecord();

        return [
            ...(($record instanceof PlanningClarification)
                ? PlanningClarificationResource::buildWorkflowHeaderActions($record)
                : []),
            DeleteAction::make(),
        ];
    }
}
