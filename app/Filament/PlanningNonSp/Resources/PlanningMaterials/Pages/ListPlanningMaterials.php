<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningMaterials\Pages;

use App\Enums\PlanningCommodityGroup;
use App\Filament\PlanningNonSp\Resources\PlanningMaterials\PlanningMaterialResource;
use App\Services\PlanningDownstreamSyncService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPlanningMaterials extends ListRecords
{
    protected static string $resource = PlanningMaterialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncAllQc')
                ->label('Sinkronkan BOO & Qty QC Receiving')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->visible(fn (): bool => (bool) auth()->user()?->can('Update Planning Material'))
                ->action(function (): void {
                    $count = app(PlanningDownstreamSyncService::class)->recalculateAllMaterialsBooAndQc();
                    Notification::make()
                        ->title('Sinkronisasi BOO & QC Selesai')
                        ->body("{$count} material berhasil disinkronkan dengan PR aktif, PO, GRS, dan QC Receiving.")
                        ->success()
                        ->send();
                }),

            CreateAction::make()
                ->label('+ Tambah Material Komoditas'),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make('Semua Komoditas'),
            'critical' => Tab::make('Perlu PR Baru (Kritis)')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereRaw('(boh + boo) < rop AND rop > 0')),
        ];

        foreach (PlanningCommodityGroup::cases() as $case) {
            $tabs[$case->value] = Tab::make($case->shortLabel())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('commodity_group', $case->value));
        }

        return $tabs;
    }
}
