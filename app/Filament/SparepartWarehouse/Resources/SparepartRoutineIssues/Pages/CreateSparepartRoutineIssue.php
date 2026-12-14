<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartRoutineIssues\Pages;

use App\Filament\SparepartWarehouse\Resources\SparepartRoutineIssues\SparepartRoutineIssueResource;
use App\Models\SparepartIssue;
use App\Models\User;
use App\Services\SparepartIssueService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CreateSparepartRoutineIssue extends CreateRecord
{
    protected static string $resource = SparepartRoutineIssueResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $items = $data['issue_items'] ?? [];
        unset($data['issue_items']);
        $data['issue_type'] = SparepartIssue::TYPE_RUTIN;

        $user = Auth::user();

        return app(SparepartIssueService::class)->createIssue(
            header: $data,
            items: is_array($items) ? array_values($items) : [],
            actor: $user instanceof User ? $user : null,
            enforceWarehouseScope: true,
        );
    }
}
