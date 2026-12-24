<?php

namespace App\Filament\Widgets;

use App\Services\Ramon\RamonDepartmentAnalyticsService;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

class ReceivingRamonAnalyticsWidget extends Widget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 10;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.receiving-ramon-analytics';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $month = (int) ($this->filters['month'] ?? now()->month);
        $year = (int) ($this->filters['year'] ?? now()->year);

        return [
            'ramonData' => app(RamonDepartmentAnalyticsService::class)->buildAllData(
                month: $month,
                year: $year,
            ),
        ];
    }
}
