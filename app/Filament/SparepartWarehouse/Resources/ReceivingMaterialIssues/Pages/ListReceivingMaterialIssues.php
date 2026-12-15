<?php

namespace App\Filament\SparepartWarehouse\Resources\ReceivingMaterialIssues\Pages;

use App\Filament\SparepartWarehouse\Resources\ReceivingMaterialIssues\ReceivingMaterialIssueResource;
use Filament\Resources\Pages\ListRecords;

class ListReceivingMaterialIssues extends ListRecords
{
    protected static string $resource = ReceivingMaterialIssueResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
