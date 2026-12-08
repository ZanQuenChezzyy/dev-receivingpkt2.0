<?php

use App\Filament\Pages\DepartmentStructureSettings;
use App\Models\User;
use App\Support\DepartmentStructureCatalog;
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
            $table->unsignedBigInteger('requesting_unit_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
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

    DepartmentStructureCatalog::resetToDefaults();
});

test('Beranda renders position-based PP&P org structure by default without hardcoded official names', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('Kompartemen Manajemen Logistik')
        ->assertSee('VP Perencanaan, Penerimaan &amp; Pergudangan', false)
        ->assertSee('AVP Perencanaan Spareparts')
        ->assertSee('AVP Perencanaan Non Spareparts &amp; Jasa', false)
        ->assertSee('AVP Receiving')
        ->assertSee('AVP Pergudangan Spareparts')
        ->assertSee('AVP Pergudangan Bahan Baku &amp; Bahan Penolong', false)
        ->assertSee('SKD No. 55/DIR/X.24')
        ->assertDontSee('Ryco Maruly')
        ->assertDontSee('Andi Aulia Nurmita')
        ->assertDontSee('Qurotul Uyun')
        ->assertDontSee('Aulia Rakhman')
        ->assertDontSee('Adityo Dwi Marhendro');
});

test('Developer can update PP&P org structure, SKD number, and optional official names from Dashboard settings and Beranda updates immediately', function (): void {
    $developer = User::factory()->create(['npk' => '2100991', 'is_active' => true]);
    $developer->assignRole('Developer');

    expect(DepartmentStructureSettings::getUrl(panel: 'admin'))
        ->toEndWith('/receiving/pengaturan-struktur-ppp')
        ->and(DepartmentStructureSettings::getUrl(panel: 'planning_non_sp'))
        ->toEndWith('/perencanaan-non-sp/pengaturan-struktur-ppp');

    $this->actingAs($developer)
        ->get('/perencanaan-non-sp/pengaturan-struktur-ppp')
        ->assertOk()
        ->assertSee('Pengaturan Struktur Organisasi PP&amp;P', false);

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Livewire::actingAs($developer)
        ->test(DepartmentStructureSettings::class)
        ->assertOk();

    Filament::setCurrentPanel(Filament::getPanel('planning_non_sp'));

    Livewire::actingAs($developer)
        ->test(DepartmentStructureSettings::class)
        ->fillForm([
            'show_official_names' => true,
            'compartment' => 'Kompartemen Logistik Terpadu',
            'skd_number' => 'SKD No. 99/DIR/I.27',
            'department_title' => 'VP Perencanaan, Penerimaan & Pergudangan',
            'vp_name' => 'Pejabat VP Baru',
            'perencanaan_positions' => [
                [
                    'title' => 'AVP Perencanaan Spareparts',
                    'scope' => 'ROP & MR Suku Cadang',
                    'official_name' => 'Pejabat AVP SP Baru',
                ],
            ],
            'receiving_positions' => [
                [
                    'title' => 'AVP Receiving',
                    'scope' => 'Penerimaan, QC & SA',
                    'official_name' => 'Pejabat AVP RCV Baru',
                ],
            ],
            'pergudangan_positions' => [
                [
                    'title' => 'AVP Pergudangan',
                    'scope' => 'Storage & Good Issued',
                    'official_name' => 'Pejabat AVP Gudang Baru',
                ],
            ],
            'support_roles' => ['Sekretaris', 'Staff ISM'],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->get('/')
        ->assertOk()
        ->assertSee('Kompartemen Logistik Terpadu')
        ->assertSee('SKD No. 99/DIR/I.27')
        ->assertSee('Pejabat VP Baru')
        ->assertSee('Pejabat AVP SP Baru')
        ->assertSee('Pejabat AVP RCV Baru')
        ->assertSee('Pejabat AVP Gudang Baru')
        ->assertSee('Staff ISM');

    // Disabling show_official_names hides personal names while retaining saved positions & SKD
    Livewire::actingAs($developer)
        ->test(DepartmentStructureSettings::class)
        ->fillForm([
            'show_official_names' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->get('/')
        ->assertOk()
        ->assertSee('SKD No. 99/DIR/I.27')
        ->assertSee('AVP Perencanaan Spareparts')
        ->assertDontSee('Pejabat VP Baru')
        ->assertDontSee('Pejabat AVP SP Baru');
});

test('Regular staff cannot access DepartmentStructureSettings while VP PP&P can', function (): void {
    $drafter = User::factory()->create(['npk' => '2100992', 'is_active' => true]);
    $drafter->assignRole('Drafter Non-SP & Jasa');

    $staffReceiving = User::factory()->create(['npk' => '2100993', 'is_active' => true]);
    $staffReceiving->assignRole('Staff Invoice');

    $vp = User::factory()->create(['npk' => '2100994', 'is_active' => true]);
    $vp->assignRole('VP PP&P');

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/pengaturan-struktur-ppp')
        ->assertForbidden();

    $this->actingAs($staffReceiving)
        ->get('/receiving/pengaturan-struktur-ppp')
        ->assertForbidden();

    $this->actingAs($vp)
        ->get('/perencanaan-non-sp/pengaturan-struktur-ppp')
        ->assertOk();

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    expect(DepartmentStructureSettings::canAccess())->toBeTrue();
});
