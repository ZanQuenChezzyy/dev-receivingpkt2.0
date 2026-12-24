<?php

namespace App\Filament\Executive\Pages;

use App\Models\User;
use App\Services\Ramon\RamonDepartmentAnalyticsService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ExecutiveDashboard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?string $slug = '/';

    protected static ?string $title = 'Executive Dashboard PP&P';

    protected string $view = 'filament.executive.pages.dashboard';

    public string $unitFilter = 'all';

    public ?int $selectedRamonId = null;

    public int $selectedMonth;

    public int $selectedYear;

    public bool $showCustomizer = false;

    /** @var list<array{key: string, enabled: bool, span: 'half'|'full'}> */
    public array $draftWidgets = [];

    public function mount(): void
    {
        $this->selectedMonth = (int) now()->month;
        $this->selectedYear = (int) now()->year;
        $user = Auth::user();
        $this->draftWidgets = app(RamonDepartmentAnalyticsService::class)
            ->resolveUserWidgetConfig($user instanceof User ? $user : null);
    }

    public function setUnitFilter(string $unit): void
    {
        $this->unitFilter = $unit;
    }

    public function openCustomizer(): void
    {
        $user = Auth::user();
        $this->draftWidgets = app(RamonDepartmentAnalyticsService::class)
            ->resolveUserWidgetConfig($user instanceof User ? $user : null);
        $this->showCustomizer = true;
    }

    public function closeCustomizer(): void
    {
        $this->showCustomizer = false;
    }

    public function toggleWidget(string $key): void
    {
        foreach ($this->draftWidgets as $i => $item) {
            if ($item['key'] === $key) {
                $this->draftWidgets[$i]['enabled'] = ! $item['enabled'];
                break;
            }
        }
    }

    public function toggleSpan(string $key): void
    {
        foreach ($this->draftWidgets as $i => $item) {
            if ($item['key'] === $key) {
                $this->draftWidgets[$i]['span'] = $item['span'] === 'full' ? 'half' : 'full';
                break;
            }
        }
    }

    public function moveWidgetUp(int $index): void
    {
        if ($index <= 0 || $index >= count($this->draftWidgets)) {
            return;
        }

        $tmp = $this->draftWidgets[$index - 1];
        $this->draftWidgets[$index - 1] = $this->draftWidgets[$index];
        $this->draftWidgets[$index] = $tmp;
        $this->draftWidgets = array_values($this->draftWidgets);
    }

    public function moveWidgetDown(int $index): void
    {
        if ($index < 0 || $index >= count($this->draftWidgets) - 1) {
            return;
        }

        $tmp = $this->draftWidgets[$index + 1];
        $this->draftWidgets[$index + 1] = $this->draftWidgets[$index];
        $this->draftWidgets[$index] = $tmp;
        $this->draftWidgets = array_values($this->draftWidgets);
    }

    public function toggleUnitWidgets(string $unitKey, bool $enable): void
    {
        $catalog = app(RamonDepartmentAnalyticsService::class)->widgetCatalog();
        foreach ($this->draftWidgets as $i => $item) {
            $meta = $catalog[$item['key']] ?? null;
            if ($meta !== null && $meta['unit'] === $unitKey) {
                $this->draftWidgets[$i]['enabled'] = $enable;
            }
        }
    }

    public function applyPreset(string $presetKey): void
    {
        $service = app(RamonDepartmentAnalyticsService::class);
        $presets = $service->presets();
        $catalog = $service->widgetCatalog();
        $preset = $presets[$presetKey] ?? null;

        if ($preset === null) {
            return;
        }

        $enabledSet = array_flip($preset['keys']);
        $ordered = [];

        foreach ($preset['keys'] as $key) {
            if (! isset($catalog[$key])) {
                continue;
            }
            $ordered[] = [
                'key' => $key,
                'enabled' => true,
                'span' => $catalog[$key]['default_span'],
            ];
        }

        foreach ($catalog as $key => $meta) {
            if (isset($enabledSet[$key])) {
                continue;
            }
            $ordered[] = [
                'key' => $key,
                'enabled' => false,
                'span' => $meta['default_span'],
            ];
        }

        $this->draftWidgets = $ordered;
    }

    public function saveWidgetConfig(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $catalog = app(RamonDepartmentAnalyticsService::class)->widgetCatalog();
        $sanitized = [];
        $seen = [];

        foreach ($this->draftWidgets as $entry) {
            $key = (string) ($entry['key'] ?? '');
            if (! isset($catalog[$key]) || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $sanitized[] = [
                'key' => $key,
                'enabled' => (bool) ($entry['enabled'] ?? false),
                'span' => ($entry['span'] ?? 'half') === 'full' ? 'full' : 'half',
            ];
        }

        $user->forceFill(['executive_dashboard_config' => $sanitized])->save();
        $this->draftWidgets = $sanitized;
        $this->showCustomizer = false;

        Notification::make()
            ->title('Susunan Dashboard Eksekutif Disimpan')
            ->body('Pilihan widget, urutan, dan ukuran kartu telah diperbarui untuk akun Anda.')
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        $currentUser = $user instanceof User ? $user : null;
        $service = app(RamonDepartmentAnalyticsService::class);
        $ramonData = $service->buildAllData(
            ramonSnapshotId: $this->selectedRamonId,
            month: $this->selectedMonth,
            year: $this->selectedYear,
        );

        $savedConfig = $service->resolveUserWidgetConfig($currentUser);
        $catalog = $service->widgetCatalog();

        $activeWidgets = array_values(array_filter(
            $savedConfig,
            function (array $entry) use ($catalog): bool {
                if (! $entry['enabled']) {
                    return false;
                }
                if ($this->unitFilter === 'all') {
                    return true;
                }

                return ($catalog[$entry['key']]['unit'] ?? '') === $this->unitFilter;
            },
        ));

        return [
            'currentUser' => $currentUser,
            'roleSummary' => $currentUser?->getRoleNames()->implode(', ') ?: 'Executive PP&P',
            'ramonData' => $ramonData,
            'activeWidgets' => $activeWidgets,
            'presets' => $service->presets(),
            'unitMeta' => $service->unitMeta(),
            'catalog' => $catalog,
            'totalEnabledCount' => count(array_filter($savedConfig, static fn (array $w): bool => $w['enabled'])),
        ];
    }
}
