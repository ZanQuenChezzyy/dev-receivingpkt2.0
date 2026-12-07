<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningClarifications\Pages;

use App\Filament\PlanningNonSp\Resources\PlanningClarifications\PlanningClarificationResource;
use App\Models\PlanningClarification;
use Filament\Resources\Pages\CreateRecord;

class CreatePlanningClarification extends CreateRecord
{
    protected static string $resource = PlanningClarificationResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $isEtaOnly = (bool) ($data['is_eta_only_change'] ?? false);
        $data['current_step'] = $isEtaOnly ? 6 : 2;
        $data['status'] = $isEtaOnly ? 'Perubahan ETA — Proses SAP Drafter' : 'Menunggu Tanda Tangan AVP';

        if (empty($data['reference_no'])) {
            $data['reference_no'] = 'KL-'.now()->format('Ym').'-'.str_pad((string) (PlanningClarification::query()->count() + 1), 3, '0', STR_PAD_LEFT);
        }

        return $data;
    }
}
