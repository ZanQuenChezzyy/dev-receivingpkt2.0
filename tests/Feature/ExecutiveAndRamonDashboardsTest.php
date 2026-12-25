<?php

use App\Filament\Executive\Pages\ExecutiveDashboard;
use App\Filament\Widgets\ReceivingRamonAnalyticsWidget;
use App\Models\CalendarNote;
use App\Models\User;
use App\Services\PortalAccessService;
use App\Services\Ramon\RamonDepartmentAnalyticsService;
use App\Support\UnitBrandCatalog;
use Database\Seeders\PlanningRolePermissionSeeder;
use Database\Seeders\PlanningSparepartSeeder;
use Database\Seeders\RamonDepartmentSeeder;
use Database\Seeders\SparepartWarehouseRolesSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

beforeEach(function (): void {
    if (! Schema::hasTable('requesting_units')) {
        Schema::create('requesting_units', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('npk')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('avatar_url')->nullable();
            $table->string('cover_photo_url')->nullable();
            $table->json('left_rail_shortcuts')->nullable();
            $table->json('executive_dashboard_config')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
    } elseif (! Schema::hasColumn('users', 'executive_dashboard_config')) {
        Schema::table('users', function (Blueprint $table): void {
            $table->json('executive_dashboard_config')->nullable();
        });
    }

    if (! Schema::hasTable('permissions')) {
        (include database_path('migrations/2026_05_15_101350_create_permission_tables.php'))->up();
    }

    if (! Schema::hasTable('notifications')) {
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('settings')) {
        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('calendar_notes')) {
        Schema::create('calendar_notes', function (Blueprint $table): void {
            $table->id();
            $table->string('unit_scope', 40)->default('admin');
            $table->foreignId('user_id')->nullable();
            $table->string('title');
            $table->string('category', 30);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('sparepart_warehouses')) {
        Schema::create('sparepart_warehouses', function (Blueprint $table): void {
            $table->id();
            $table->string('group_code', 10);
            $table->string('group_name');
            $table->string('storage_location', 20)->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('sparepart_stocks')) {
        Schema::create('sparepart_stocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sparepart_warehouse_id')->nullable();
            $table->string('material_code_sap', 40)->index();
            $table->text('description')->nullable();
            $table->string('uom', 20)->nullable();
            $table->decimal('qty_boh', 14, 4)->default(0);
            $table->string('mrp_type', 15)->nullable();
            $table->string('abc_indicator', 10)->nullable();
            $table->decimal('value_inventory', 20, 2)->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('planning_materials')) {
        Schema::create('planning_materials', function (Blueprint $table): void {
            $table->id();
            $table->string('material_code', 40)->unique();
            $table->string('name');
            $table->decimal('boh', 14, 4)->default(0);
            $table->decimal('rop', 14, 4)->default(0);
            $table->string('uom', 20)->nullable();
            $table->timestamps();
        });

        DB::table('planning_materials')->insert([
            'material_code' => '4000001',
            'name' => 'Asam Sulfat Uji',
            'boh' => 120,
            'rop' => 200,
            'uom' => 'TON',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    if (! Schema::hasTable('sp_plan_rol_periods')) {
        (include database_path('migrations/2026_12_23_233000_create_planning_sparepart_tables.php'))->up();
    }

    (include database_path('migrations/2026_12_24_093000_add_ramon_department_and_executive_columns.php'))->up();

    $this->seed(PlanningRolePermissionSeeder::class);
    $this->seed(SparepartWarehouseRolesSeeder::class);
    $this->seed(PlanningSparepartSeeder::class);
    $this->seed(RamonDepartmentSeeder::class);
});

it('restricts Executive PP&P exclusively to /executive and redirects on post-login', function (): void {
    $exec = User::factory()->create(['is_active' => true, 'npk' => '998001']);
    $exec->assignRole(PortalAccessService::ROLE_EXECUTIVE_PPP);

    $service = app(PortalAccessService::class);

    expect($service->canAccessPanel($exec, PortalAccessService::PANEL_EXECUTIVE))->toBeTrue()
        ->and($service->canAccessPanel($exec, PortalAccessService::PANEL_RECEIVING))->toBeFalse()
        ->and($service->canAccessPanel($exec, PortalAccessService::PANEL_PLANNING_NON_SP))->toBeFalse()
        ->and($service->canAccessPanel($exec, PortalAccessService::PANEL_PLANNING_SPAREPART))->toBeFalse()
        ->and($service->canAccessPanel($exec, PortalAccessService::PANEL_WAREHOUSE_SPAREPART))->toBeFalse()
        ->and($service->resolvePostLoginUrl($exec))->toBe(url('/executive'));
});

it('grants VP PP&P and Developer access to all 5 portals including executive', function (string $roleName): void {
    $user = User::factory()->create(['is_active' => true, 'npk' => '998002']);
    $user->assignRole($roleName);

    $service = app(PortalAccessService::class);
    $portals = collect($service->accessiblePortals($user))->pluck('id')->all();

    expect($portals)->toHaveCount(5)
        ->toContain(PortalAccessService::PANEL_EXECUTIVE);

    if ($roleName === PortalAccessService::ROLE_VP_PPP) {
        expect($service->resolvePostLoginUrl($user))->toBe(url('/executive'))
            ->and($service->resolvePostLoginUrl($user, preferredPanelId: 'portal'))->toBe(url('/executive'))
            ->and($service->resolveImpersonationLandingUrl($user))->toBe(url('/executive'));
    } else {
        expect($service->resolvePostLoginUrl($user))->toBe(url('/receiving'));
    }
})->with([
    PortalAccessService::ROLE_VP_PPP,
    PortalAccessService::ROLE_DEVELOPER,
]);

it('renders /executive dashboard and persists per-user widget customization', function (): void {
    $exec = User::factory()->create(['is_active' => true, 'npk' => '998003']);
    $exec->assignRole(PortalAccessService::ROLE_EXECUTIVE_PPP);

    $this->actingAs($exec)
        ->get('/executive')
        ->assertOk()
        ->assertSee('Executive Dashboard')
        ->assertSee('Balansitas Sparepart')
        ->assertSee('Bahan Baku NPK')
        ->assertSee('Vendor Management')
        ->assertSee('BOD Instructions')
        ->assertDontSee('Ramon D3')
        ->assertDontSee('14 Des 2026');

    Livewire::actingAs($exec)
        ->test(ExecutiveDashboard::class)
        ->call('openCustomizer')
        ->call('applyPreset', 'executive_compact')
        ->call('toggleSpan', 'sp_balansitas')
        ->call('saveWidgetConfig');

    $exec->refresh();
    $saved = $exec->executive_dashboard_config;

    expect($saved)->toBeArray()
        ->and(count(array_filter($saved, static fn (array $w): bool => $w['enabled'])))->toBe(8)
        ->and(collect($saved)->firstWhere('key', 'sp_balansitas')['span'])->toBe('full');
});

it('renders Ramon D3 charts on all 4 unit dashboards for VP PP&P', function (): void {
    $vp = User::factory()->create(['is_active' => true, 'npk' => '998004']);
    $vp->assignRole(PortalAccessService::ROLE_VP_PPP);

    $this->actingAs($vp)
        ->get('/perencanaan-sparepart')
        ->assertOk()
        ->assertSee('Balansitas Sparepart')
        ->assertSee('SLA Penerbitan PR')
        ->assertDontSee('Ramon D3')
        ->assertDontSee('14 Des 2026');

    $this->actingAs($vp)
        ->get('/perencanaan-non-sp')
        ->assertOk()
        ->assertSee('Bahan Baku NPK')
        ->assertSee('Stok Karung Urea')
        ->assertDontSee('Ramon D3')
        ->assertDontSee('14 Des 2026');

    $this->actingAs($vp)
        ->get('/pergudangan-sparepart')
        ->assertOk()
        ->assertSee('Pelayanan Material Bulanan')
        ->assertSee('Aging Slow / Non-Moving')
        ->assertDontSee('Ramon D3')
        ->assertDontSee('14 Des 2026');
});

it('uses per-unit brand logos on operational panels and Departemen PP&P on executive and portal panels', function (): void {
    expect(UnitBrandCatalog::resolveUnit('executive'))->toBe(UnitBrandCatalog::UNIT_PORTAL);

    $admin = Filament::getPanel('admin');
    expect($admin->getBrandName())->toBe('Receiving PP&P')
        ->and((string) $admin->getBrandLogo())->toBe('/images/logo/receiving_dark.png')
        ->and((string) $admin->getDarkModeBrandLogo())->toBe('/images/logo/receiving_white.png');

    foreach (['planning_non_sp', 'planning_sparepart'] as $planningId) {
        $planning = Filament::getPanel($planningId);
        expect($planning->getBrandName())->toBe('Perencanaan PP&P')
            ->and((string) $planning->getBrandLogo())->toContain('Perencanaan')->toContain('PP&amp;P')
            ->and((string) $planning->getDarkModeBrandLogo())->toContain('Perencanaan')->toContain('PP&amp;P');
    }

    $warehouse = Filament::getPanel('warehouse_sparepart');
    expect($warehouse->getBrandName())->toBe('Pergudangan PP&P')
        ->and((string) $warehouse->getBrandLogo())->toContain('Pergudangan')->toContain('PP&amp;P')
        ->and((string) $warehouse->getDarkModeBrandLogo())->toContain('Pergudangan')->toContain('PP&amp;P');

    foreach (['executive', 'portal'] as $portalId) {
        $panel = Filament::getPanel($portalId);
        expect($panel->getBrandName())->toBe('Departemen PP&P')
            ->and((string) $panel->getBrandLogo())->toContain('Departemen')->toContain('PP&amp;P')
            ->not->toContain('receiving_dark.png')
            ->not->toContain('receiving_white.png')
            ->and((string) $panel->getDarkModeBrandLogo())->toContain('Departemen')->toContain('PP&amp;P')
            ->not->toContain('receiving_dark.png')
            ->not->toContain('receiving_white.png');
    }

    $exec = User::factory()->create(['is_active' => true, 'npk' => '998005']);
    $exec->assignRole(PortalAccessService::ROLE_EXECUTIVE_PPP);

    $this->actingAs($exec)
        ->get('/executive')
        ->assertOk()
        ->assertSee('pkt-topbar-brand', false)
        ->assertSee('Departemen')
        ->assertSee('PP&P')
        ->assertSee('Menyiapkan ruang kerja Departemen PP&P')
        ->assertDontSee('receiving_dark.png')
        ->assertDontSee('receiving_white.png');

    $dev = User::factory()->create(['is_active' => true, 'npk' => '998006']);
    $dev->assignRole(PortalAccessService::ROLE_DEVELOPER);

    $this->actingAs($dev)
        ->get('/executive')
        ->assertOk()
        ->assertSee('pkt-topbar-brand', false)
        ->assertSee('pkt-portal-switcher-btn', false)
        ->assertSee('Departemen')
        ->assertSee('PP&P')
        ->assertDontSee('receiving_dark.png')
        ->assertDontSee('receiving_white.png');
});

it('supports drag and drop layout customization actions on /executive including partial unit reorder', function (): void {
    $exec = User::factory()->create(['is_active' => true, 'npk' => '998007']);
    $exec->assignRole(PortalAccessService::ROLE_EXECUTIVE_PPP);

    $service = app(RamonDepartmentAnalyticsService::class);
    $defaultConfig = $service->resolveUserWidgetConfig($exec);
    $defaultKeys = array_column($defaultConfig, 'key');

    // Toggle layout edit mode and verify banner + drag handles render
    Livewire::actingAs($exec)
        ->test(ExecutiveDashboard::class)
        ->call('toggleLayoutEditMode')
        ->assertSet('layoutEditMode', true)
        ->assertSee('Mode Atur Tata Letak Aktif')
        ->assertSee('exec-drag-handle', false);

    // Full reorder persists new widget order
    $swappedKeys = $defaultKeys;
    [$swappedKeys[0], $swappedKeys[1]] = [$swappedKeys[1], $swappedKeys[0]];

    Livewire::actingAs($exec)
        ->test(ExecutiveDashboard::class)
        ->call('reorderWidgets', $swappedKeys);

    $exec->refresh();
    $savedKeys = array_column($exec->executive_dashboard_config, 'key');
    expect($savedKeys[0])->toBe($defaultKeys[1])
        ->and($savedKeys[1])->toBe($defaultKeys[0])
        ->and($savedKeys)->toHaveCount(count($defaultKeys));

    // Partial reorder (as when filtered to a single unit) only swaps those slots
    $unitSpKeys = ['sp_balansitas', 'sp_sla_pr'];
    $indexBefore = array_flip($savedKeys);
    $slotA = min($indexBefore['sp_balansitas'], $indexBefore['sp_sla_pr']);
    $slotB = max($indexBefore['sp_balansitas'], $indexBefore['sp_sla_pr']);
    $keyBeforeA = $savedKeys[$slotA];
    $keyBeforeB = $savedKeys[$slotB];

    Livewire::actingAs($exec)
        ->test(ExecutiveDashboard::class)
        ->call('reorderWidgets', [$keyBeforeB, $keyBeforeA]);

    $exec->refresh();
    $afterPartial = array_column($exec->executive_dashboard_config, 'key');
    expect($afterPartial[$slotA])->toBe($keyBeforeB)
        ->and($afterPartial[$slotB])->toBe($keyBeforeA);

    foreach ($afterPartial as $i => $key) {
        if ($i !== $slotA && $i !== $slotB) {
            expect($key)->toBe($savedKeys[$i]);
        }
    }

    // Quick toggle span persists immediately
    $spanBefore = collect($exec->executive_dashboard_config)->firstWhere('key', 'sp_balansitas')['span'];
    Livewire::actingAs($exec)
        ->test(ExecutiveDashboard::class)
        ->call('quickToggleSpan', 'sp_balansitas');

    $exec->refresh();
    $spanAfter = collect($exec->executive_dashboard_config)->firstWhere('key', 'sp_balansitas')['span'];
    expect($spanAfter)->toBe($spanBefore === 'full' ? 'half' : 'full');

    // Quick hide widget persists immediately
    Livewire::actingAs($exec)
        ->test(ExecutiveDashboard::class)
        ->call('quickHideWidget', 'sp_balansitas');

    $exec->refresh();
    expect(collect($exec->executive_dashboard_config)->firstWhere('key', 'sp_balansitas')['enabled'])->toBeFalse();

    // Draft modal drag & drop reorders draftWidgets
    $component = Livewire::actingAs($exec)
        ->test(ExecutiveDashboard::class)
        ->call('openCustomizer');
    $draftKeys = array_column($component->get('draftWidgets'), 'key');
    $movedDraft = array_merge([$draftKeys[2], $draftKeys[0], $draftKeys[1]], array_slice($draftKeys, 3));
    $component->call('reorderDraftWidgets', $movedDraft);
    expect(array_column($component->get('draftWidgets'), 'key'))->toBe($movedDraft);

    // Reset default clears saved config back to null
    Livewire::actingAs($exec)
        ->test(ExecutiveDashboard::class)
        ->call('resetDefaultLayout');

    $exec->refresh();
    expect($exec->executive_dashboard_config)->toBeNull();
});

it('harmonizes /executive UI with unit dashboards and supports presentation mode navigation', function (): void {
    expect(CalendarNote::resolveCurrentUnitScope('executive'))->toBe(CalendarNote::UNIT_EXECUTIVE);

    $exec = User::factory()->create(['is_active' => true, 'npk' => '998008']);
    $exec->assignRole(PortalAccessService::ROLE_EXECUTIVE_PPP);

    $this->actingAs($exec)
        ->get('/executive')
        ->assertOk()
        ->assertSee('Selamat ')
        ->assertSee('Mode Presentasi')
        ->assertSee('Kalender &amp; Waktu', false)
        ->assertSee('pkt-ramon-card', false)
        ->assertSee('pktEnhanceChartOptions', false);

    $component = Livewire::actingAs($exec)
        ->test(ExecutiveDashboard::class)
        ->call('openPresentation', 'rec_vendor_vpr')
        ->assertSet('presentationMode', true)
        ->assertSee('exec-pres-overlay', false)
        ->assertSee('wire:key="exec-pres-root"', false)
        ->assertSee('wire:click="closePresentation"', false)
        ->assertSee('pktExecPresentation', false)
        ->assertSee('exec-pres-dock', false)
        ->assertSee('Keluar')
        ->assertSee('Slide ')
        ->assertDontSee('Selamat ');

    $startIndex = (int) $component->get('presentationIndex');

    $component->call('nextPresentationSlide');
    expect((int) $component->get('presentationIndex'))->toBe($startIndex + 1);

    $component->call('prevPresentationSlide');
    expect((int) $component->get('presentationIndex'))->toBe($startIndex);

    $component->call('goToPresentationSlide', 0);
    expect((int) $component->get('presentationIndex'))->toBe(0);

    $component->call('closePresentation')
        ->assertSet('presentationMode', false)
        ->assertSee('Selamat ');

    $analytics = app(RamonDepartmentAnalyticsService::class)->buildAllData();
    expect($analytics['sp_rol_pic']['chart_options']['indexAxis'] ?? null)->toBe('y')
        ->and($analytics['sp_rol_pic']['chart_options']['interaction']['axis'] ?? null)->toBe('y')
        ->and($analytics['sp_balansitas']['chart_options']['indexAxis'] ?? null)->toBe('x')
        ->and($analytics['sp_balansitas']['chart_options']['interaction']['axis'] ?? null)->toBe('x');

    $themeCss = file_get_contents(resource_path('css/filament/admin/theme.css'));
    expect($themeCss)->toContain('body:has(.pkt-spotlight-backdrop.pkt-spotlight-open)')
        ->not->toContain('body:has(.pkt-spotlight-backdrop) ');

    $globalJs = file_get_contents(resource_path('views/filament/components/framer-motion-effects.blade.php'));
    $chartBlade = file_get_contents(resource_path('views/components/ramon/chart.blade.php'));
    expect($globalJs)->toContain('window.pktEnhanceChartOptions')
        ->toContain('window.pktExecPresentation')
        ->toContain('pktLiquidGlass')
        ->toContain('window.pktGlassTooltipHandler')
        ->and($chartBlade)->not->toContain('<script>')
        ->toContain('pkt-chart-glass-stage')
        ->toContain("typeof window.pktEnhanceChartOptions === 'function'");

    $vp = User::factory()->create(['is_active' => true, 'npk' => '998009']);
    $vp->assignRole(PortalAccessService::ROLE_VP_PPP);

    Livewire::actingAs($vp)
        ->test(ReceivingRamonAnalyticsWidget::class)
        ->assertSee('fi-wi-chart-canvas-ctn', false)
        ->assertSee('pkt-chart-glass-stage', false)
        ->assertSee("typeof window.pktEnhanceChartOptions === 'function'", false)
        ->assertDontSee('<script>', false);
});
