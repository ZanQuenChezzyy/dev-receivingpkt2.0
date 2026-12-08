<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningClarifications\Pages;

use App\Filament\PlanningNonSp\Resources\PlanningClarifications\PlanningClarificationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPlanningClarifications extends ListRecords
{
    protected static string $resource = PlanningClarificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Registrasi Surat Klarifikasi Baru'),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua Klarifikasi'),
            'active' => Tab::make('Aktif Diproses')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', '!=', 'Selesai')),
            'overdue' => Tab::make('Lewat SLA')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('status', '!=', 'Selesai')
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '<', now()->toDateString())),
            'completed' => Tab::make('Selesai')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'Selesai')),
        ];
    }
}
