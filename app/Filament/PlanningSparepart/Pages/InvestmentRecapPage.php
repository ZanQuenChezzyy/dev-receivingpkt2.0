<?php

namespace App\Filament\PlanningSparepart\Pages;

use App\Models\SpPlanInvestmentItem;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class InvestmentRecapPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::TableCells;

    protected static string|UnitEnum|null $navigationGroup = 'Investasi Rutin';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'investment-recap';

    protected static ?string $navigationLabel = 'Rekap UKPA & Progress';

    protected static ?string $title = 'Rekap Investasi Rutin per UKPA & Progress';

    protected string $view = 'filament.planning-sparepart.pages.investment-recap';

    public string $originFilter = 'all';

    public string $categoryFilter = 'all';

    public function setOriginFilter(string $origin): void
    {
        $this->originFilter = $origin;
    }

    public function setCategoryFilter(string $category): void
    {
        $this->categoryFilter = $category;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $stages = array_keys(SpPlanInvestmentItem::STATUS_INTERNAL_OPTIONS);

        $query = SpPlanInvestmentItem::query();
        if ($this->originFilter !== 'all') {
            $query->where('origin_type', $this->originFilter);
        }
        if ($this->categoryFilter !== 'all') {
            $query->where('category_group', $this->categoryFilter);
        }

        $items = $query->get();

        $byUkpa = $items->groupBy(fn (SpPlanInvestmentItem $i): string => $i->ukpa ?: 'Lainnya')
            ->map(function ($group, string $ukpa) use ($stages): array {
                $stageCounts = [];
                foreach ($stages as $stage) {
                    $stageCounts[$stage] = $group->where('status_internal', $stage)->count();
                }

                return [
                    'ukpa' => $ukpa,
                    'total' => $group->count(),
                    'pi' => $group->where('procurement_channel', 'PI')->count(),
                    'pkt' => $group->where('procurement_channel', 'PKT')->count(),
                    'rkap' => (float) $group->sum('rkap_amount'),
                    'realisasi' => (float) $group->sum('total_realization_year'),
                    'stages' => $stageCounts,
                ];
            })
            ->sortByDesc('total')
            ->values();

        $totalRkapAll = max(1.0, (float) $items->sum('rkap_amount'));
        $byStage = collect($stages)->map(function (string $stage) use ($items, $totalRkapAll): array {
            $subset = $items->where('status_internal', $stage);
            $rkap = (float) $subset->sum('rkap_amount');

            return [
                'stage' => $stage,
                'count' => $subset->count(),
                'rkap' => $rkap,
                'pct_value' => round(($rkap / $totalRkapAll) * 100, 2),
            ];
        })->values();

        return [
            'stages' => $stages,
            'byUkpa' => $byUkpa,
            'byStage' => $byStage,
            'totalItems' => $items->count(),
            'totalRkap' => (float) $items->sum('rkap_amount'),
            'totalRealization' => (float) $items->sum('total_realization_year'),
            'totalPrognosa' => (float) $items->sum('total_prognosa_year'),
            'totalPi' => $items->where('procurement_channel', 'PI')->count(),
            'totalPkt' => $items->where('procurement_channel', 'PKT')->count(),
        ];
    }
}
