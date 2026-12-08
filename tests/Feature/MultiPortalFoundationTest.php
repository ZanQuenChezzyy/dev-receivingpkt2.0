<?php

use App\Filament\Pages\Login;
use App\Models\RequestingUnit;
use App\Models\User;
use App\Services\PortalAccessService;
use Database\Seeders\PlanningRolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    if (! Schema::hasTable('requesting_units')) {
        Schema::create('requesting_units', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->json('requisitioner_aliases')->nullable();
            $table->string('pic_name')->nullable();
            $table->string('pic_npk')->nullable();
            $table->string('pic_email')->nullable();
            $table->string('pic_phone')->nullable();
            $table->string('avp_name')->nullable();
            $table->string('avp_title')->nullable();
            $table->string('avp_email')->nullable();
            $table->string('avp_phone')->nullable();
            $table->string('vp_name')->nullable();
            $table->string('vp_title')->nullable();
            $table->string('vp_email')->nullable();
            $table->string('vp_phone')->nullable();
            $table->boolean('is_pilot')->default(false);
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

    $addReqUnitMigration = database_path('migrations/2026_12_08_000100_add_requesting_unit_id_to_users_table.php');
    if (is_file($addReqUnitMigration)) {
        (include $addReqUnitMigration)->up();
    }

    if (! Schema::hasTable('permissions')) {
        $permissionMigration = include database_path('migrations/2026_05_15_101350_create_permission_tables.php');
        $permissionMigration->up();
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
});

test('receiving panel uses /receiving path and legacy /admin URLs redirect cleanly preserving query strings', function (): void {
    $receivingPanel = Filament::getPanel('admin');
    $planningPanel = Filament::getPanel('planning_non_sp');

    expect($receivingPanel->getPath())->toBe('receiving')
        ->and($planningPanel->getPath())->toBe('perencanaan-non-sp');

    $this->get('/admin')
        ->assertRedirect('/receiving');

    $this->get('/admin/delivery-order-receipts?tableSearch=PO123')
        ->assertRedirect('/receiving/delivery-order-receipts?tableSearch=PO123');
});

test('5-layer portal gate strictly isolates Receiving staff, Non-SP staff, Department Users, VP PP&P, and Developer', function (): void {
    $receivingPanel = Filament::getPanel('admin');
    $planningPanel = Filament::getPanel('planning_non_sp');

    $developer = User::factory()->create(['npk' => '2100001', 'is_active' => true]);
    $developer->assignRole('Developer');

    $vp = User::factory()->create(['npk' => '2100002', 'is_active' => true]);
    $vp->assignRole('VP PP&P');

    $drafterNonSp = User::factory()->create(['npk' => '2100003', 'is_active' => true]);
    $drafterNonSp->assignRole('Drafter Non-SP & Jasa');

    $staffReceiving = User::factory()->create(['npk' => '2100004', 'is_active' => true]);
    $staffReceiving->assignRole('Staff Invoice');

    $unit = RequestingUnit::factory()->create(['name' => 'RENDALHAR P1A']);
    $deptUser = User::factory()->create([
        'npk' => '2100005',
        'is_active' => true,
        'requesting_unit_id' => $unit->id,
    ]);
    $deptUser->assignRole('User Departemen');

    expect($developer->canAccessPanel($receivingPanel))->toBeTrue()
        ->and($developer->canAccessPanel($planningPanel))->toBeTrue()
        ->and($vp->canAccessPanel($receivingPanel))->toBeTrue()
        ->and($vp->canAccessPanel($planningPanel))->toBeTrue();

    expect($drafterNonSp->canAccessPanel($planningPanel))->toBeTrue()
        ->and($drafterNonSp->canAccessPanel($receivingPanel))->toBeFalse();

    expect($staffReceiving->canAccessPanel($receivingPanel))->toBeTrue()
        ->and($staffReceiving->canAccessPanel($planningPanel))->toBeFalse();

    expect($deptUser->canAccessPanel($receivingPanel))->toBeFalse()
        ->and($deptUser->canAccessPanel($planningPanel))->toBeFalse()
        ->and($deptUser->requestingUnit?->name)->toBe('RENDALHAR P1A');
});

test('PortalAccessService exposes Portal Switcher only for multi-portal users and routes post-login & impersonation to the right portal', function (): void {
    $service = app(PortalAccessService::class);

    $developer = User::factory()->create(['npk' => '2100101', 'is_active' => true]);
    $developer->assignRole('Developer');

    $vp = User::factory()->create(['npk' => '2100102', 'is_active' => true]);
    $vp->assignRole('VP PP&P');

    $drafter = User::factory()->create(['npk' => '2100103', 'is_active' => true]);
    $drafter->assignRole('Drafter Non-SP & Jasa');

    $deptUser = User::factory()->create(['npk' => '2100104', 'is_active' => true]);
    $deptUser->assignRole('User Departemen');

    expect($service->shouldShowPortalSwitcher($developer))->toBeTrue()
        ->and($service->shouldShowPortalSwitcher($vp))->toBeTrue()
        ->and($service->shouldShowPortalSwitcher($drafter))->toBeFalse()
        ->and($service->shouldShowPortalSwitcher($deptUser))->toBeFalse();

    expect($service->resolvePostLoginUrl($drafter))->toEndWith('/perencanaan-non-sp')
        ->and($service->resolvePostLoginUrl($deptUser))->toEndWith('/layanan-perencanaan/klarifikasi');

    $this->actingAs($developer)
        ->post(route('filament.admin.impersonate.start', $drafter))
        ->assertRedirect(url('/perencanaan-non-sp'));
});

test('Developer can manage Users and Roles directly inside /perencanaan-non-sp without switching to /receiving', function (): void {
    $developer = User::factory()->create(['npk' => '2100888', 'is_active' => true]);
    $developer->assignRole('Developer');

    $this->actingAs($developer)
        ->get('/perencanaan-non-sp/users')
        ->assertOk()
        ->assertSee('Daftar Pengguna')
        ->assertSee('Tabel Kelola')
        ->assertSee('Master & Pengguna');

    $this->actingAs($developer)
        ->get('/perencanaan-non-sp/users/create')
        ->assertOk()
        ->assertSee('Unit Kerja Peminta (Khusus User Departemen)');

    $this->actingAs($developer)
        ->get('/perencanaan-non-sp/role-permission/roles')
        ->assertOk();
});

test('Non-Developer Non-SP staff can browse cross-unit Daftar Pengguna in read-only card mode while management and Developer tools are blocked', function (): void {
    $drafter = User::factory()->create(['npk' => '2100889', 'is_active' => true]);
    $drafter->assignRole('Drafter Non-SP & Jasa');

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/users')
        ->assertOk()
        ->assertSee('Daftar Pengguna')
        ->assertDontSee('Tabel Kelola')
        ->assertDontSee('Akses dan Perizinan');

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/users/create')
        ->assertForbidden();

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/users/'.$drafter->id.'/edit')
        ->assertForbidden();

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/role-permission/roles')
        ->assertForbidden();
});

test('Home page preserves all existing Receiving features while presenting the 3 PP&P unit services, business chain, org structure, and SOP index', function (): void {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('Departemen PP&P')
        ->assertSee('Perencanaan')
        ->assertSee('Penerimaan')
        ->assertSee('Pergudangan')
        ->assertSee('SKD No. 55/DIR/X.24')
        ->assertSee('SK DIR 67/DIR/XII.24')
        ->assertSee('Identifikasi & Standarisasi Material')
        ->assertSee('vendormgm@pupukkaltim.com')
        ->assertSee('Daftar PD & Non-Stock')
        ->assertSee('Lacak PO Vendor')
        ->assertSee('Pengambilan Barang (MIR)')
        ->assertSee('Klarifikasi User Departemen');
});

test('Single unified login lives at /portal/login with neutral PP&P branding and all legacy/guest entry points redirect to it', function (): void {
    $this->get('/portal/login')
        ->assertOk()
        ->assertSee('Departemen')
        ->assertSee('PP&P');

    $this->get('/login')->assertRedirect('/portal/login');
    $this->get('/portal')->assertRedirect('/portal/login');
    $this->get('/admin/login')->assertRedirect('/portal/login');
    $this->get('/receiving/login')->assertRedirect('/portal/login');
    $this->get('/perencanaan-non-sp/login')->assertRedirect('/portal/login');

    $this->get('/receiving')->assertRedirect('/portal/login');
    $this->get('/perencanaan-non-sp')->assertRedirect('/portal/login');
    $this->get('/layanan-perencanaan/klarifikasi')->assertRedirect('/login');
});

test('Unified /portal/login allows Non-SP Drafter to authenticate and redirects automatically to /perencanaan-non-sp', function (): void {
    $drafter = User::factory()->create([
        'email' => 'fathur@deptppp.com',
        'password' => 'SecretPass123!',
        'npk' => null,
        'is_active' => true,
    ]);
    $drafter->assignRole('Drafter Non-SP & Jasa');

    Filament::setCurrentPanel(Filament::getPanel('portal'));

    Livewire::test(Login::class)
        ->fillForm([
            'email' => 'fathur@deptppp.com',
            'password' => 'SecretPass123!',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect(url('/perencanaan-non-sp'));

    expect(auth()->id())->toBe($drafter->id);
});

test('Unified /portal/login allows Receiving staff to authenticate and redirects to /receiving', function (): void {
    $staff = User::factory()->create([
        'email' => 'staff.inv@deptppp.com',
        'password' => 'SecretPass123!',
        'npk' => '2200555',
        'is_active' => true,
    ]);
    $staff->assignRole('Staff Invoice');

    Filament::setCurrentPanel(Filament::getPanel('portal'));

    Livewire::test(Login::class)
        ->fillForm([
            'email' => 'staff.inv@deptppp.com',
            'password' => 'SecretPass123!',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect(url('/receiving'));
});

test('Unified /portal/login allows Department User to authenticate and redirects to /layanan-perencanaan/klarifikasi', function (): void {
    $unit = RequestingUnit::factory()->create(['name' => 'RENDALHAR P1A']);
    $deptUser = User::factory()->create([
        'email' => 'user.dept@deptppp.com',
        'password' => 'SecretPass123!',
        'npk' => '2200556',
        'requesting_unit_id' => $unit->id,
        'is_active' => true,
    ]);
    $deptUser->assignRole('User Departemen');

    Filament::setCurrentPanel(Filament::getPanel('portal'));

    Livewire::test(Login::class)
        ->fillForm([
            'email' => 'user.dept@deptppp.com',
            'password' => 'SecretPass123!',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect(route('frontend.planning.clarifications'));
});
