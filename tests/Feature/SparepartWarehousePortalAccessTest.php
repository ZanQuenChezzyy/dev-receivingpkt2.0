<?php

use App\Filament\Pages\Login;
use App\Models\User;
use App\Services\PortalAccessService;
use App\Services\SparepartWarehouseAccessService;
use Database\Seeders\PlanningRolePermissionSeeder;
use Database\Seeders\SparepartWarehouseRolesSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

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
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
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

    Role::firstOrCreate(['name' => 'Staff Invoice', 'guard_name' => 'web']);
    $this->seed(PlanningRolePermissionSeeder::class);
    $this->seed(SparepartWarehouseRolesSeeder::class);
    Http::fake(['*' => Http::response([], 200)]);
});

test('Sparepart Warehouse panel is registered at /pergudangan-sparepart and redirects guests to /portal/login', function (): void {
    $warehousePanel = Filament::getPanel(PortalAccessService::PANEL_WAREHOUSE_SPAREPART);

    expect($warehousePanel->getPath())->toBe('pergudangan-sparepart');

    $this->get('/pergudangan-sparepart')
        ->assertRedirect('/portal/login');

    $this->get('/pergudangan-sparepart/login')
        ->assertRedirect('/portal/login');

    expect(PortalAccessService::isSafeInternalPortalUrl('/pergudangan-sparepart'))->toBeTrue()
        ->and(PortalAccessService::isSafeInternalPortalUrl('/pergudangan-sparepart/sparepart-stocks'))->toBeTrue();
});

test('Staff Gudang Sparepart 1/2/3 are isolated to /pergudangan-sparepart and write-scoped to their assigned group', function (): void {
    $receivingPanel = Filament::getPanel(PortalAccessService::PANEL_RECEIVING);
    $planningPanel = Filament::getPanel(PortalAccessService::PANEL_PLANNING_NON_SP);
    $warehousePanel = Filament::getPanel(PortalAccessService::PANEL_WAREHOUSE_SPAREPART);

    $staff1 = User::factory()->create(['npk' => '3100001', 'is_active' => true]);
    $staff1->assignRole(PortalAccessService::ROLE_STAFF_GUDANG_SP_1);

    $staff2 = User::factory()->create(['npk' => '3100002', 'is_active' => true]);
    $staff2->assignRole(PortalAccessService::ROLE_STAFF_GUDANG_SP_2);

    $staff3 = User::factory()->create(['npk' => '3100003', 'is_active' => true]);
    $staff3->assignRole(PortalAccessService::ROLE_STAFF_GUDANG_SP_3);

    $access = app(SparepartWarehouseAccessService::class);
    $portal = app(PortalAccessService::class);

    expect($staff1->canAccessPanel($warehousePanel))->toBeTrue()
        ->and($staff1->canAccessPanel($receivingPanel))->toBeFalse()
        ->and($staff1->canAccessPanel($planningPanel))->toBeFalse()
        ->and($portal->shouldShowPortalSwitcher($staff1))->toBeFalse()
        ->and($portal->resolvePostLoginUrl($staff1))->toEndWith('/pergudangan-sparepart')
        ->and($portal->resolveImpersonationLandingUrl($staff1))->toEndWith('/pergudangan-sparepart');

    // Read-all / Write-scoped checks
    expect($access->canManageAllWarehouses($staff1))->toBeFalse()
        ->and($access->assignedGroupCodes($staff1))->toBe(['GS1'])
        ->and($access->defaultWarehouseGroup($staff1))->toBe('GS1')
        ->and($access->canManageWarehouse($staff1, 'GS1'))->toBeTrue()
        ->and($access->canManageWarehouse($staff1, 'GS2'))->toBeFalse()
        ->and($access->canManageWarehouse($staff1, 'GS3'))->toBeFalse()
        ->and($access->canManageWarehouse($staff1, '3B01'))->toBeTrue()
        ->and($access->canManageWarehouse($staff1, '3C01'))->toBeFalse();

    expect($access->assignedGroupCodes($staff2))->toBe(['GS2'])
        ->and($access->canManageWarehouse($staff2, 'GS2'))->toBeTrue()
        ->and($access->canManageWarehouse($staff2, 'GS1'))->toBeFalse();

    expect($access->assignedGroupCodes($staff3))->toBe(['GS3'])
        ->and($access->canManageWarehouse($staff3, 'GS3'))->toBeTrue()
        ->and($access->canManageWarehouse($staff3, 'GS1'))->toBeFalse();

    expect(fn () => $access->assertCanManageWarehouse($staff1, 'GS2'))
        ->toThrow(AuthorizationException::class);

    // Dashboard accessible for Staff Gudang Sparepart 1 with unified Liquid Glass Bento + Calendar + Shortcuts
    $this->actingAs($staff1)
        ->get('/pergudangan-sparepart')
        ->assertOk()
        ->assertSee('Dashboard')
        ->assertSee('Kalender & Waktu')
        ->assertSee('Pintasan Cepat')
        ->assertSee('Prakiraan Cuaca Area PKT')
        ->assertSee('Pergudangan')
        ->assertSee('PP&P');

    $warehousePanelColors = $warehousePanel->getColors();
    expect($warehousePanelColors['primary'][500] ?? null)->not->toBeNull();
    $providerSource = file_get_contents(app_path('Providers/Filament/SparepartWarehousePanelProvider.php'));
    expect($providerSource)->toContain("'primary' => Color::hex('#F47920')");

    $this->actingAs($staff1)
        ->get('/receiving')
        ->assertForbidden();
});

test('AVP Pergudangan, Admin Pergudangan, VP PP&P, and Developer can manage all 3 warehouse groups and multi-portal users see 3 portals', function (): void {
    $portal = app(PortalAccessService::class);
    $access = app(SparepartWarehouseAccessService::class);

    $developer = User::factory()->create(['npk' => '3100101', 'is_active' => true]);
    $developer->assignRole(PortalAccessService::ROLE_DEVELOPER);

    $vp = User::factory()->create(['npk' => '3100102', 'is_active' => true]);
    $vp->assignRole(PortalAccessService::ROLE_VP_PPP);

    $avp = User::factory()->create(['npk' => '3100103', 'is_active' => true]);
    $avp->assignRole(PortalAccessService::ROLE_AVP_GUDANG_SP);

    $adminSp = User::factory()->create(['npk' => '3100104', 'is_active' => true]);
    $adminSp->assignRole(PortalAccessService::ROLE_ADMIN_GUDANG_SP);

    foreach ([$developer, $vp, $avp, $adminSp] as $manager) {
        expect($access->canManageAllWarehouses($manager))->toBeTrue()
            ->and($access->assignedGroupCodes($manager))->toBe(['GS1', 'GS2', 'GS3'])
            ->and($access->defaultWarehouseGroup($manager))->toBeNull()
            ->and($access->canManageWarehouse($manager, 'GS1'))->toBeTrue()
            ->and($access->canManageWarehouse($manager, 'GS2'))->toBeTrue()
            ->and($access->canManageWarehouse($manager, 'GS3'))->toBeTrue();
    }

    expect(count($portal->accessiblePortals($developer)))->toBe(5)
        ->and(count($portal->accessiblePortals($vp)))->toBe(5)
        ->and(collect($portal->accessiblePortals($vp))->pluck('id')->all())
        ->toContain(
            PortalAccessService::PANEL_RECEIVING,
            PortalAccessService::PANEL_PLANNING_NON_SP,
            PortalAccessService::PANEL_PLANNING_SPAREPART,
            PortalAccessService::PANEL_WAREHOUSE_SPAREPART,
            PortalAccessService::PANEL_EXECUTIVE,
        );

    expect($portal->accessiblePortals($avp))->toHaveCount(1)
        ->and($portal->accessiblePortals($avp)[0]['id'])->toBe(PortalAccessService::PANEL_WAREHOUSE_SPAREPART);
});

test('Unified /portal/login redirects Staff Gudang Sparepart 1 directly to /pergudangan-sparepart', function (): void {
    $staff1 = User::factory()->create([
        'email' => 'gudang1@deptppp.com',
        'password' => 'SecretPass123!',
        'npk' => '3100999',
        'is_active' => true,
    ]);
    $staff1->assignRole(PortalAccessService::ROLE_STAFF_GUDANG_SP_1);

    Filament::setCurrentPanel(Filament::getPanel('portal'));

    Livewire::test(Login::class)
        ->fillForm([
            'email' => 'gudang1@deptppp.com',
            'password' => 'SecretPass123!',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect(url('/pergudangan-sparepart'));
});
