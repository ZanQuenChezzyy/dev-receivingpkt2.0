<?php

namespace App\Filament\PlanningNonSp\Pages;

use App\Models\User;
use App\Services\PlanningDashboardService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class PlanningDashboard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Ringkasan';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = '/';

    protected string $view = 'filament.planning-non-sp.pages.dashboard';

    public string $selectedCommodity = 'chemical_methanol';

    public ?string $activeKpiDrilldown = null;

    public static function getNavigationLabel(): string
    {
        return __('Halaman Utama');
    }

    public function getTitle(): string
    {
        return __('Halaman Utama');
    }

    public function selectCommodity(string $commodity): void
    {
        $this->selectedCommodity = $commodity;
    }

    public function toggleKpiDrilldown(string $kpiKey): void
    {
        $this->activeKpiDrilldown = $this->activeKpiDrilldown === $kpiKey ? null : $kpiKey;
    }

    protected function resolveGreeting(): string
    {
        $hour = now()->timezone('Asia/Makassar')->hour;

        return match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat Pagi',
            $hour >= 11 && $hour < 15 => 'Selamat Siang',
            $hour >= 15 && $hour < 18 => 'Selamat Sore',
            default => 'Selamat Malam',
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        $currentUser = $user instanceof User ? $user : null;

        if (class_exists(PlanningDashboardService::class)) {
            return [
                'greeting' => $this->resolveGreeting(),
                ...app(PlanningDashboardService::class)->buildDashboardData(
                    user: $currentUser,
                    commodity: $this->selectedCommodity,
                    drilldownKey: $this->activeKpiDrilldown,
                ),
            ];
        }

        return [
            'greeting' => $this->resolveGreeting(),
            'currentUser' => $currentUser,
            'roleSummary' => $currentUser?->getRoleNames()->implode(', ') ?: '-',
            'myTasks' => [],
            'commodities' => [
                'chemical_methanol' => 'Kimia & Methanol',
                'coal_boiler' => 'Batubara & Boiler',
                'catalyst' => 'Katalis & Bahan Isian',
                'sack_thread' => 'Karung & Benang Jahit',
                'oil_fuel_gas' => 'Oli, Solar & Gas',
                'npk_raw_material' => 'Bahan Baku NPK',
            ],
            'kpis' => [],
            'drilldown' => null,
            'stages' => [],
            'nearestDepletedMaterials' => [],
            'picWorkloads' => [],
            'nextRoutineSrPic' => null,
            'recentClarificationLetters' => [],
        ];
    }
}
