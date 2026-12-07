<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\Pages;

use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\PlanningPurchaseRequisitionResource;
use App\Models\PlanningPurchaseRequisition;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPlanningPurchaseRequisition extends ViewRecord
{
    protected static string $resource = PlanningPurchaseRequisitionResource::class;

    protected function getHeaderActions(): array
    {
        $record = $this->getRecord();

        return [
            ...(($record instanceof PlanningPurchaseRequisition)
                ? PlanningPurchaseRequisitionResource::buildWorkflowHeaderActions($record)
                : []),
            EditAction::make()
                ->visible(fn (): bool => $record instanceof PlanningPurchaseRequisition && (bool) auth()->user()?->can('update', $record)),
        ];
    }
}
