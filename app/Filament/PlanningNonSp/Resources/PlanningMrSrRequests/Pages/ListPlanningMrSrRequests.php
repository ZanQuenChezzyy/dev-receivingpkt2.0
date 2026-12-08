<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningMrSrRequests\Pages;

use App\Filament\PlanningNonSp\Resources\PlanningMrSrRequests\PlanningMrSrRequestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPlanningMrSrRequests extends ListRecords
{
    protected static string $resource = PlanningMrSrRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Registrasi MR / SR Baru'),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua Permohonan'),
            'in_progress' => Tab::make('In Progress')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'IN PROGRESS')),
            'pi' => Tab::make('Sentralisasi PI (PR-U)')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where(fn (Builder $sub): Builder => $sub->where('status', 'PR-U')->orWhere('is_pi_centralized', true))),
            'hold' => Tab::make('Hold')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'HOLD')),
            'done' => Tab::make('OK / Realisasi')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('status', ['OK', 'REALISASI'])),
        ];
    }
}
