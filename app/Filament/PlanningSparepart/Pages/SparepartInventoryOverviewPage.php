<?php

namespace App\Filament\PlanningSparepart\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use UnitEnum;

class SparepartInventoryOverviewPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::ArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'sparepart-inventory-overview';

    protected static ?string $navigationLabel = 'Stok Gudang 6 SLoc (Read-Only)';

    protected static ?string $title = 'Ringkasan Stok Gudang Sparepart (Live 6 SLoc)';

    protected string $view = 'filament.planning-sparepart.pages.inventory-overview';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        if (! Schema::hasTable('sparepart_stocks')) {
            return ['groups' => [], 'warehouses' => [], 'grandItems' => 0, 'grandValue' => 0.0];
        }

        $rows = DB::table('sparepart_stocks')
            ->selectRaw('COALESCE(NULLIF(mrp_type, \'\'), \'Lainnya\') as mrp, COALESCE(NULLIF(abc_indicator, \'\'), \'-\') as abc, COUNT(*) as total_items, SUM(COALESCE(value_inventory, 0)) as total_value')
            ->groupBy('mrp', 'abc')
            ->orderBy('mrp')
            ->orderBy('abc')
            ->get();

        $warehouses = Schema::hasTable('sparepart_warehouses')
            ? DB::table('sparepart_warehouses as w')
                ->leftJoin('sparepart_stocks as s', 's.sparepart_warehouse_id', '=', 'w.id')
                ->selectRaw('w.storage_location, w.name, w.group_name, COUNT(s.id) as total_items, SUM(COALESCE(s.value_inventory, 0)) as total_value')
                ->groupBy('w.id', 'w.storage_location', 'w.name', 'w.group_name')
                ->orderBy('w.storage_location')
                ->get()
            : collect();

        return [
            'groups' => $rows->groupBy('mrp'),
            'warehouses' => $warehouses,
            'grandItems' => (int) $rows->sum('total_items'),
            'grandValue' => (float) $rows->sum('total_value'),
        ];
    }
}
