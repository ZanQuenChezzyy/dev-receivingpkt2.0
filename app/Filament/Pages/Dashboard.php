<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\DashboardCalendarClockWidget;
use App\Filament\Widgets\DashboardNonStockAgingWidget;
use App\Filament\Widgets\DashboardWelcomeBentoWidget;
use App\Filament\Widgets\MaterialItemOverview;
use App\Filament\Widgets\MaterialValueOverview;
use App\Filament\Widgets\ReceivingRamonAnalyticsWidget;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard\Actions\FilterAction;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersAction;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    use HasFiltersAction;

    protected static string $routePath = '/';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Home;

    protected static ?int $navigationSort = -2;

    public static function getNavigationLabel(): string
    {
        return __('Dashboard');
    }

    public function getTitle(): string|Htmlable
    {
        return __('Dashboard');
    }

    protected function getHeaderActions(): array
    {
        return [
            FilterAction::make()
                ->label('Filter')
                ->modalIcon(Heroicon::OutlinedFunnel)
                ->modalIconColor('primary')
                ->modalHeading('Filter Dashboard')
                ->modalDescription('Pilih bulan dan tahun untuk menyaring data statistik pada Dashboard.')
                ->schema([
                    Grid::make(12)
                        ->schema([
                            Select::make('month')
                                ->label('Bulan')
                                ->placeholder('Pilih Bulan')
                                ->searchable()
                                ->native(false)
                                ->options([
                                    '1' => 'Januari',
                                    '2' => 'Februari',
                                    '3' => 'Maret',
                                    '4' => 'April',
                                    '5' => 'Mei',
                                    '6' => 'Juni',
                                    '7' => 'Juli',
                                    '8' => 'Agustus',
                                    '9' => 'September',
                                    '10' => 'Oktober',
                                    '11' => 'November',
                                    '12' => 'Desember',
                                ])
                                ->columnSpan(7)
                                ->default(now()->month),

                            Select::make('year')
                                ->label('Tahun')
                                ->placeholder('Pilih Tahun')
                                ->searchable()
                                ->native(false)
                                ->options(function () {
                                    $years = [];
                                    $currentYear = now()->year;
                                    for ($i = $currentYear - 2; $i <= $currentYear + 1; $i++) {
                                        $years[$i] = $i;
                                    }

                                    return $years;
                                })
                                ->columnSpan(5)
                                ->default(now()->year),
                        ]),
                ]),
        ];
    }

    public function getColumns(): int|array
    {
        return [
            'default' => 1,
            'lg' => 12,
        ];
    }

    public function getWidgets(): array
    {
        return [
            DashboardWelcomeBentoWidget::class,
            DashboardCalendarClockWidget::class,
            MaterialValueOverview::class,
            MaterialItemOverview::class,
            DashboardNonStockAgingWidget::class,
            ReceivingRamonAnalyticsWidget::class,
        ];
    }
}
