<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartTaIssues\Pages;

use App\Filament\SparepartWarehouse\Resources\SparepartTaIssues\SparepartTaIssueResource;
use App\Models\SparepartIssue;
use App\Models\User;
use App\Services\SparepartIssueService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CreateSparepartTaIssue extends CreateRecord
{
    protected static string $resource = SparepartTaIssueResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $items = $data['issue_items'] ?? [];
        unset($data['issue_items']);
        $data['issue_type'] = SparepartIssue::TYPE_TA;

        $user = Auth::user();

        return app(SparepartIssueService::class)->createIssue(
            header: $data,
            items: is_array($items) ? array_values($items) : [],
            actor: $user instanceof User ? $user : null,
            enforceWarehouseScope: true,
        );
    }
}
