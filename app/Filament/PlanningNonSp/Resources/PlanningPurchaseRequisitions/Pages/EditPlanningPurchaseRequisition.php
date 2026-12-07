<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\Pages;

use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\PlanningPurchaseRequisitionResource;
use App\Models\PlanningPurchaseRequisition;
use App\Models\User;
use App\Services\PlanningPrFolderGeneratorService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanningPurchaseRequisition extends EditRecord
{
    protected static string $resource = PlanningPurchaseRequisitionResource::class;

    protected function getHeaderActions(): array
    {
        $record = $this->getRecord();

        return [
            ...(($record instanceof PlanningPurchaseRequisition)
                ? PlanningPurchaseRequisitionResource::buildWorkflowHeaderActions($record)
                : []),
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();
        if ($record instanceof PlanningPurchaseRequisition) {
            $record->recalculateTotals();
            $user = auth()->user();
            app(PlanningPrFolderGeneratorService::class)->generateFolderDocuments(
                $record,
                $user instanceof User ? $user : null,
            );
        }
    }
}
