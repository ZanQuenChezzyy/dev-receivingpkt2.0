<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\Pages;

use App\Enums\PlanningCommodityGroup;
use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\PlanningPurchaseRequisitionResource;
use App\Models\PlanningMaterial;
use App\Models\PlanningPurchaseRequisition;
use App\Models\User;
use App\Services\OwnerEstimateCalculatorService;
use App\Services\PlanningPrFolderGeneratorService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Schema;

class CreatePlanningPurchaseRequisition extends CreateRecord
{
    protected static string $resource = PlanningPurchaseRequisitionResource::class;

    public function mount(): void
    {
        parent::mount();

        $materialId = request()->integer('material_id');
        if ($materialId > 0 && Schema::hasTable('planning_materials')) {
            $material = PlanningMaterial::query()->find($materialId);
            if ($material instanceof PlanningMaterial) {
                $poRef = app(OwnerEstimateCalculatorService::class)->resolveLastPoReference($material->material_code);
                $suggestedPrice = $poRef['unit_price'] ?? 0;

                $this->form->fill([
                    'title' => "Pengadaan {$material->name}",
                    'source_type' => 'stock_rop',
                    'procurement_channel' => 'PKT',
                    'commodity_group' => $material->commodity_group instanceof PlanningCommodityGroup
                        ? $material->commodity_group->value
                        : (string) $material->commodity_group,
                    'material_group' => $material->material_group,
                    'purchasing_group' => $material->purchasing_group,
                    'oe_format' => $material->last_oe_format ?: 'cif_pv',
                    'specification_text' => $material->specification_text,
                    'pr_sap_text' => $material->pr_text_template,
                    'pic_user_id' => $material->pic_user_id ?? auth()->id(),
                    'pr_date' => now()->toDateString(),
                    'items' => [
                        [
                            'planning_material_id' => $material->id,
                            'material_code' => $material->material_code,
                            'material_name' => $material->name,
                            'quantity' => max(1, (float) $material->rop),
                            'uom' => $material->uom,
                            'unit_price_idr' => $suggestedPrice,
                        ],
                    ],
                ]);
            }
        }
    }

    protected function afterCreate(): void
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
