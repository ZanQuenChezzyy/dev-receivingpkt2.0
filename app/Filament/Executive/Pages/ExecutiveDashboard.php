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

    protected static ?string $title = 'Dashboard';

    protected string $view = 'filament.executive.pages.dashboard';

    public string $unitFilter = 'all';

    public ?int $selectedRamonId = null;

    public int $selectedMonth;

    public int $selectedYear;

    public bool $showCustomizer = false;

    public bool $layoutEditMode = false;

    public bool $presentationMode = false;

    public int $presentationIndex = 0;

    /** @var list<array{key: string, enabled: bool, span: 'half'|'full'}> */
    public array $draftWidgets = [];

    public static function getNavigationLabel(): string
    {
        return __('Dashboard');
    }

    public function getTitle(): string
    {
        return __('Dashboard');
    }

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

    public function toggleLayoutEditMode(): void
    {
        $this->layoutEditMode = ! $this->layoutEditMode;
        if ($this->layoutEditMode) {
            $this->presentationMode = false;
        }
    }

    public function openPresentation(?string $widgetKey = null): void
    {
        $active = $this->resolveActiveWidgets();
        if ($active === []) {
            Notification::make()
                ->title('Tidak ada widget aktif untuk dipresentasikan')
                ->warning()
                ->send();

            return;
        }

        $this->layoutEditMode = false;
        $this->showCustomizer = false;
        $this->presentationMode = true;
        $this->presentationIndex = 0;

        if ($widgetKey !== null) {
            foreach ($active as $idx => $entry) {
                if ($entry['key'] === $widgetKey) {
                    $this->presentationIndex = $idx;
                    break;
                }
            }
        }
    }

    public function closePresentation(): void
    {
        $this->presentationMode = false;
    }

    public function nextPresentationSlide(): void
    {
        $count = count($this->resolveActiveWidgets());
        if ($count <= 0) {
            $this->presentationIndex = 0;

            return;
        }

        $this->presentationIndex = ($this->presentationIndex + 1) % $count;
    }

    public function prevPresentationSlide(): void
    {
        $count = count($this->resolveActiveWidgets());
        if ($count <= 0) {
            $this->presentationIndex = 0;

            return;
        }

        $this->presentationIndex = ($this->presentationIndex - 1 + $count) % $count;
    }

    public function goToPresentationSlide(int $index): void
    {
        $count = count($this->resolveActiveWidgets());
        if ($count <= 0) {
            $this->presentationIndex = 0;

            return;
        }

        $this->presentationIndex = max(0, min($count - 1, $index));
    }

    protected function resolveGreeting(): string
    {
        $hour = (int) now()->timezone(config('app.timezone', 'Asia/Makassar'))->format('G');

        return match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat Pagi',
            $hour >= 11 && $hour < 15 => 'Selamat Siang',
            $hour >= 15 && $hour < 19 => 'Selamat Sore',
            default => 'Selamat Malam',
        };
    }

    /**
     * @return list<array{key: string, enabled: bool, span: 'half'|'full'}>
     */
    private function resolveActiveWidgets(): array
    {
        $user = Auth::user();
        $currentUser = $user instanceof User ? $user : null;
        $service = app(RamonDepartmentAnalyticsService::class);
        $savedConfig = $service->resolveUserWidgetConfig($currentUser);
        $catalog = $service->widgetCatalog();

        return array_values(array_filter(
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
    }

    /**
     * Menyimpan urutan baru widget yang terlihat (aman walau sedang difilter per unit).
     *
     * @param  list<string>  $orderedVisibleKeys
     */
    public function reorderWidgets(array $orderedVisibleKeys): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $service = app(RamonDepartmentAnalyticsService::class);
        $currentConfig = $service->resolveUserWidgetConfig($user);
        $byKey = [];
        $indexByKey = [];

        foreach ($currentConfig as $idx => $entry) {
            $byKey[$entry['key']] = $entry;
            $indexByKey[$entry['key']] = $idx;
        }

        $validOrdered = [];
        $seen = [];

        foreach ($orderedVisibleKeys as $rawKey) {
            $key = (string) $rawKey;
            if (! isset($byKey[$key]) || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $validOrdered[] = $key;
        }

        if (count($validOrdered) < 2) {
            return;
        }

        $targetIndices = array_map(
            static fn (string $key): int => $indexByKey[$key],
            $validOrdered,
        );
        sort($targetIndices);

        $updatedConfig = $currentConfig;
        foreach ($targetIndices as $position => $slotIndex) {
            $updatedConfig[$slotIndex] = $byKey[$validOrdered[$position]];
        }

        $this->persistWidgetConfig($updatedConfig);

        Notification::make()
            ->title('Urutan widget diperbarui')
            ->success()
            ->send();
    }

    public function quickToggleSpan(string $key): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $currentConfig = app(RamonDepartmentAnalyticsService::class)->resolveUserWidgetConfig($user);
        $changed = false;

        foreach ($currentConfig as $i => $item) {
            if ($item['key'] === $key) {
                $currentConfig[$i]['span'] = $item['span'] === 'full' ? 'half' : 'full';
                $changed = true;
                break;
            }
        }

        if (! $changed) {
            return;
        }

        $this->persistWidgetConfig($currentConfig);
    }

    public function quickHideWidget(string $key): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $currentConfig = app(RamonDepartmentAnalyticsService::class)->resolveUserWidgetConfig($user);
        $changed = false;

        foreach ($currentConfig as $i => $item) {
            if ($item['key'] === $key) {
                $currentConfig[$i]['enabled'] = false;
                $changed = true;
                break;
            }
        }

        if (! $changed) {
            return;
        }

        $this->persistWidgetConfig($currentConfig);

        Notification::make()
            ->title('Widget disembunyikan')
            ->body('Aktifkan kembali kapan saja melalui tombol Atur Widget Dashboard.')
            ->success()
            ->send();
    }

    public function resetDefaultLayout(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $user->forceFill(['executive_dashboard_config' => null])->save();
        $this->draftWidgets = app(RamonDepartmentAnalyticsService::class)->resolveUserWidgetConfig($user);

        Notification::make()
            ->title('Tata letak dikembalikan ke bawaan')
            ->success()
            ->send();
    }

    /**
     * Mengubah urutan daftar widget di dalam modal Atur Widget Dashboard via drag & drop.
     *
     * @param  list<string>  $orderedKeys
     */
    public function reorderDraftWidgets(array $orderedKeys): void
    {
        $byKey = [];
        foreach ($this->draftWidgets as $entry) {
            $byKey[$entry['key']] = $entry;
        }

        $reordered = [];
        $seen = [];

        foreach ($orderedKeys as $rawKey) {
            $key = (string) $rawKey;
            if (! isset($byKey[$key]) || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $reordered[] = $byKey[$key];
        }

        foreach ($this->draftWidgets as $entry) {
            if (isset($seen[$entry['key']])) {
                continue;
            }
            $reordered[] = $entry;
        }

        $this->draftWidgets = $reordered;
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

        $this->persistWidgetConfig($this->draftWidgets);
        $this->showCustomizer = false;

        Notification::make()
            ->title('Susunan Dashboard Eksekutif Disimpan')
            ->body('Pilihan widget, urutan, dan ukuran kartu telah diperbarui untuk akun Anda.')
            ->success()
            ->send();
    }

    /**
     * @param  list<array{key: string, enabled: bool, span: 'half'|'full'}>  $widgets
     * @return list<array{key: string, enabled: bool, span: 'half'|'full'}>
     */
    private function sanitizeWidgetConfig(array $widgets): array
    {
        $catalog = app(RamonDepartmentAnalyticsService::class)->widgetCatalog();
        $sanitized = [];
        $seen = [];

        foreach ($widgets as $entry) {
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

        foreach ($catalog as $key => $meta) {
            if (isset($seen[$key])) {
                continue;
            }
            $sanitized[] = [
                'key' => $key,
                'enabled' => false,
                'span' => $meta['default_span'],
            ];
        }

        return $sanitized;
    }

    /**
     * @param  list<array{key: string, enabled: bool, span: 'half'|'full'}>  $widgets
     * @return list<array{key: string, enabled: bool, span: 'half'|'full'}>
     */
    private function persistWidgetConfig(array $widgets): array
    {
        $user = Auth::user();
        $sanitized = $this->sanitizeWidgetConfig($widgets);

        if ($user instanceof User) {
            $user->forceFill(['executive_dashboard_config' => $sanitized])->save();
        }

        $this->draftWidgets = $sanitized;

        return $sanitized;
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

        $activeWidgets = $this->resolveActiveWidgets();
        $slideCount = count($activeWidgets);
        $safeIndex = $slideCount > 0 ? max(0, min($slideCount - 1, $this->presentationIndex)) : 0;
        $presentationWidget = $slideCount > 0 ? $activeWidgets[$safeIndex] : null;

        return [
            'currentUser' => $currentUser,
            'greeting' => $this->resolveGreeting(),
            'roleSummary' => $currentUser?->getRoleNames()->implode(', ') ?: 'Executive PP&P',
            'ramonData' => $ramonData,
            'activeWidgets' => $activeWidgets,
            'presentationWidget' => $presentationWidget,
            'presentationSafeIndex' => $safeIndex,
            'presets' => $service->presets(),
            'unitMeta' => $service->unitMeta(),
            'catalog' => $catalog,
            'totalEnabledCount' => count(array_filter($savedConfig, static fn (array $w): bool => $w['enabled'])),
        ];
    }
}
