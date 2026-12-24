<?php

namespace App\Filament\PlanningSparepart\Pages;

use App\Models\User;
use App\Services\LeftRailMenuService;
use App\Services\PlanningSparepart\PlanningSparepartDashboardService;
use App\Services\Ramon\RamonDepartmentAnalyticsService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use UnitEnum;

class PlanningSparepartDashboard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Home;

    protected static string|UnitEnum|null $navigationGroup = 'Ringkasan';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = '/';

    protected string $view = 'filament.planning-sparepart.pages.dashboard';

    public ?int $selectedRamonId = null;

    public ?int $selectedRolPeriodId = null;

    public int $selectedFiscalYear = 2026;

    public string $investmentCategory = 'all';

    public static function getNavigationLabel(): string
    {
        return __('Dashboard');
    }

    public function getTitle(): string
    {
        return __('Dashboard');
    }

    #[On('left-rail-shortcuts-updated')]
    public function refreshShortcuts(): void
    {
        // Memicu render ulang agar Pintasan Cepat sinkron.
    }

    public function setInvestmentCategory(string $category): void
    {
        $this->investmentCategory = $category;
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

        $shortcuts = [];
        try {
            $menuService = app(LeftRailMenuService::class);
            $catalog = $menuService->catalog();
            $railLinks = $menuService->resolveRailLinks($currentUser, url()->current());
            $filtered = array_values(array_filter(
                $railLinks,
                static fn (array $item): bool => ($item['key'] ?? '') !== LeftRailMenuService::DASHBOARD_KEY,
            ));

            foreach (array_slice($filtered, 0, 3) as $item) {
                $key = (string) ($item['key'] ?? '');
                $item['group'] = (string) ($catalog[$key]['group'] ?? 'Pintasan');
                $shortcuts[] = $item;
            }
        } catch (\Throwable) {
            $shortcuts = [];
        }

        return [
            'greeting' => $this->resolveGreeting(),
            'shortcuts' => $shortcuts,
            'ramonData' => app(RamonDepartmentAnalyticsService::class)->buildAllData(
                ramonSnapshotId: $this->selectedRamonId,
                month: (int) now()->month,
                year: $this->selectedFiscalYear,
            ),
            ...app(PlanningSparepartDashboardService::class)->buildDashboardData(
                user: $currentUser,
                ramonSnapshotId: $this->selectedRamonId,
                rolPeriodId: $this->selectedRolPeriodId,
                fiscalYear: $this->selectedFiscalYear,
                investmentCategory: $this->investmentCategory,
            ),
        ];
    }
}
