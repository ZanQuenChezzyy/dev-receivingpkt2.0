<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningMrSrRequests\Pages;

use App\Filament\PlanningNonSp\Resources\PlanningMrSrRequests\PlanningMrSrRequestResource;
use App\Services\PlanningMrSrService;
use Filament\Resources\Pages\CreateRecord;

class CreatePlanningMrSrRequest extends CreateRecord
{
    protected static string $resource = PlanningMrSrRequestResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (
            strtoupper((string) ($data['request_type'] ?? 'MR')) === 'SR'
            && ! empty($data['is_routine_service'])
            && empty($data['pic_user_id'])
        ) {
            $data['pic_user_id'] = app(PlanningMrSrService::class)->resolveNextRoutineSrDrafter()?->id;
        }

        $data['registered_by'] = auth()->id();

        return $data;
    }
}
