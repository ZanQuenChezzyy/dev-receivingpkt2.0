<?php

namespace App\Filament\PlanningSparepart\Pages;

use App\Models\SpPlanPicProgress;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class PicProgressPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::ChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional Mingguan';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'pic-progress';

    protected static ?string $navigationLabel = 'Laporan Progress PIC';

    protected static ?string $title = 'Laporan Progress PIC';

    protected string $view = 'filament.planning-sparepart.pages.pic-progress';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $rows = SpPlanPicProgress::query()
            ->orderBy('period_date')
            ->orderBy('pic_name')
            ->get();

        $periods = $rows->groupBy('period_label')->map(function ($group, string $label): array {
            $first = $group->first();

            return [
                'label' => $label,
                'date' => $first?->period_date?->format('d M Y') ?? '-',
                'total_realisasi' => (int) $group->sum('total_realisasi'),
                'target_akumulasi' => (int) $group->sum('target_akumulasi'),
                'kekurangan_akhir' => (int) $group->sum('kekurangan_akhir'),
                'total_rol' => (int) $group->max('total_rol_snapshot'),
                'sisa_rol' => (int) $group->max('sisa_rol'),
            ];
        })->values();

        $pics = $rows->pluck('pic_name')->unique()->sort()->values();
        $matrix = [];
        foreach ($pics as $pic) {
            $picRows = $rows->where('pic_name', $pic)->keyBy('period_label');
            $matrix[] = [
                'pic' => $pic,
                'periods' => $periods->mapWithKeys(fn (array $p): array => [
                    $p['label'] => $picRows->get($p['label']),
                ])->all(),
            ];
        }

        return [
            'periods' => $periods,
            'matrix' => $matrix,
        ];
    }
}
