<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartIssuedHistories\Pages;

use App\Filament\SparepartWarehouse\Resources\SparepartIssuedHistories\SparepartIssuedHistoryResource;
use App\Models\SparepartIssue;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListSparepartIssuedHistories extends ListRecords
{
    protected static string $resource = SparepartIssuedHistoryResource::class;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua Riwayat Issued'),
            'rutin' => Tab::make('Riwayat Issued Rutin')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('issue_type', SparepartIssue::TYPE_RUTIN)),
            'ta' => Tab::make('Riwayat Issued TA')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('issue_type', SparepartIssue::TYPE_TA)),
        ];
    }
}
