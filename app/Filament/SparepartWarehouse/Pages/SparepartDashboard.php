<?php

namespace App\Filament\SparepartWarehouse\Pages;

use App\Models\User;
use App\Services\SparepartWarehouseAccessService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class SparepartDashboard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Ringkasan';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = '/';

    protected string $view = 'filament.sparepart-warehouse.pages.dashboard';

    public static function getNavigationLabel(): string
    {
        return __('Dashboard Pergudangan');
    }

    public function getTitle(): string
    {
        return __('Dashboard Pergudangan Sparepart');
    }

    protected function resolveGreeting(): string
    {
        $hour = now()->timezone(config('app.timezone', 'Asia/Makassar'))->hour;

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
        $accessService = app(SparepartWarehouseAccessService::class);
        $defaultGroup = $currentUser ? $accessService->defaultWarehouseGroup($currentUser) : null;

        return [
            'greeting' => $this->resolveGreeting(),
            'currentUser' => $currentUser,
            'roleSummary' => $currentUser?->getRoleNames()->implode(', ') ?: '-',
            'canManageAll' => $currentUser ? $accessService->canManageAllWarehouses($currentUser) : false,
            'assignedGroupLabel' => $accessService->groupLabel($defaultGroup),
        ];
    }
}
