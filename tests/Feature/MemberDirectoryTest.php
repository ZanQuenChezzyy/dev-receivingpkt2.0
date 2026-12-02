<?php

use App\Filament\GlobalSearch\SystemGlobalSearchProvider;
use App\Filament\Livewire\MegaMenuTopbar;
use App\Filament\Pages\MemberDirectory;
use App\Filament\Pages\MemberProfile;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\LeftRailMenuService;
use App\Services\UserBadgeRenderer;
use App\Support\DeveloperBadgeRenderer;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function (): void {
    Cache::flush();
    UserBadgeRenderer::flushCache();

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
            $table->string('cover_preset', 40)->nullable();
            $table->string('profile_title', 80)->nullable();
            $table->json('left_rail_shortcuts')->nullable();
            $table->string('developer_badge_style', 30)->nullable()->default('none');
            $table->boolean('has_exclusive_badge')->nullable()->default(null);
            $table->json('unlocked_exclusive_badges')->nullable();
            $table->unsignedBigInteger('mokondo_coins_spent')->default(0);
            $table->json('badge_milestone_notified')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
    } else {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'cover_preset')) {
                $table->string('cover_preset', 40)->nullable();
            }
            if (! Schema::hasColumn('users', 'profile_title')) {
                $table->string('profile_title', 80)->nullable();
            }
            if (! Schema::hasColumn('users', 'mokondo_coins_spent')) {
                $table->unsignedBigInteger('mokondo_coins_spent')->default(0);
            }
        });
    }

    if (! Schema::hasTable('delivery_order_receipts')) {
        Schema::create('delivery_order_receipts', function (Blueprint $table): void {
            $table->id();
            $table->string('delivery_order_no')->nullable();
            $table->text('description')->nullable();
            $table->string('status')->nullable();
            $table->string('stage')->nullable();
            $table->string('source_type')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('received_by')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('user_appreciations')) {
        Schema::create('user_appreciations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->cascadeOnDelete();
            $table->date('appreciation_date');
            $table->string('message', 140)->nullable();
            $table->timestamps();
            $table->unique(['from_user_id', 'to_user_id', 'appreciation_date'], 'user_appreciations_daily_unique');
        });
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

    if (! Schema::hasTable('permissions')) {
        $permissionMigration = include database_path('migrations/2026_05_15_101350_create_permission_tables.php');
        $permissionMigration->up();
    }

    Role::firstOrCreate(['name' => 'Developer', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Operator', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Staff Invoice', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Admin Sparepart', 'guard_name' => 'web']);

    Permission::firstOrCreate(['name' => 'View Any User', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'View User', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'Create User', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'Update User', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'Delete User', 'guard_name' => 'web']);
    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

test('regular non-admin user accesses unified Daftar Pengguna in read-only card mode while management actions and pages remain forbidden', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('cover_upload/siti-anim.webp', 'fake-anim');
    Storage::disk('public')->put('cover_upload/siti-anim.poster.webp', 'fake-poster');

    $operator = User::query()->create([
        'name' => 'Budi Operator',
        'npk' => '250001',
        'email' => 'budi.op@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);
    $operator->assignRole('Operator');

    // User dengan 2 role: hanya role pertama (Developer) yang dirender pada kartu Daftar Pengguna
    $multiRoleUser = User::query()->create([
        'name' => 'Siti MultiRole',
        'npk' => '250002',
        'email' => 'siti.inv@pupukkaltim.com',
        'password' => bcrypt('password'),
        'cover_photo_url' => 'cover_upload/siti-anim.webp',
        'developer_badge_style' => User::DEVELOPER_BADGE_ELECTRIC,
        'unlocked_exclusive_badges' => [User::DEVELOPER_BADGE_ELECTRIC],
        'profile_title' => 'Verifikator GRS',
        'is_active' => true,
    ]);
    $multiRoleUser->assignRole(['Developer', 'Staff Invoice']);

    $inactive = User::query()->create([
        'name' => 'Karyawan Nonaktif',
        'npk' => '250099',
        'email' => 'nonaktif@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => false,
    ]);
    $inactive->assignRole('Operator');

    // Siti: 3 aktivitas hari ini + 4 aktivitas 2 hari lalu (total 7)
    for ($i = 1; $i <= 3; $i++) {
        DB::table('delivery_order_receipts')->insert([
            'delivery_order_no' => "DO-TODAY-{$i}",
            'created_by' => $multiRoleUser->id,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);
    }
    for ($i = 1; $i <= 4; $i++) {
        DB::table('delivery_order_receipts')->insert([
            'delivery_order_no' => "DO-YEST-{$i}",
            'created_by' => $multiRoleUser->id,
            'created_at' => now()->subDays(2)->toDateTimeString(),
            'updated_at' => now()->subDays(2)->toDateTimeString(),
        ]);
    }

    $primaryBadgeHtml = DeveloperBadgeRenderer::renderPrimaryUserRole($multiRoleUser->load('roles'), 'sm')->toHtml();
    expect($primaryBadgeHtml)->toContain('Developer')
        ->and($primaryBadgeHtml)->not->toContain('Staff Invoice');

    Auth::login($operator);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    // Operator boleh melihat direktori, tetapi seluruh izin kelola tetap terkunci oleh UserPolicy
    expect(UserResource::canAccess())->toBeTrue()
        ->and(UserResource::canManageUsers())->toBeFalse()
        ->and(UserResource::canViewAny())->toBeFalse()
        ->and(UserResource::canCreate())->toBeFalse()
        ->and(UserResource::canEdit($multiRoleUser))->toBeFalse()
        ->and(UserResource::canDelete($multiRoleUser))->toBeFalse();

    $component = Livewire::test(ListUsers::class)
        ->assertOk()
        ->assertSee('Daftar Pengguna')
        ->assertDontSee('Tabel Kelola')
        ->assertDontSee(__('user.create_user'))
        ->assertDontSee('Mokondo Coin')
        ->assertDontSee('Top Kontributor')
        ->assertSee('Hari Ini')
        ->assertSee('Budi Operator')
        ->assertSee('Siti MultiRole')
        ->assertSee('Verifikator GRS')
        ->assertSee('250002')
        ->assertSeeHtml('grid-cols-2 md:grid-cols-3 xl:grid-cols-4')
        ->assertSeeHtml('data-pkt-animated-cover=')
        ->assertSeeHtml('siti-anim.poster.webp')
        ->assertSee(MemberProfile::getUrl(['user' => $multiRoleUser->id]))
        ->assertDontSee('Karyawan Nonaktif');

    // Percobaan pindah ke mode tabel kelola atau filter nonaktif ditolak di sisi server
    $component->call('setViewMode', 'table')
        ->call('setStatusFilter', 'inactive');
    expect($component->instance()->resolvedViewMode)->toBe('cards')
        ->and($component->get('statusFilter'))->toBe('active');

    $sitiRow = collect($component->instance()->allMembers)->firstWhere('id', $multiRoleUser->id);
    expect($sitiRow['today_activity_count'])->toBe(3)
        ->and($sitiRow['activity_count'])->toBe(7);

    // Halaman tambah & ubah pengguna tetap menghasilkan 403 Forbidden bagi pengguna biasa
    Livewire::test(CreateUser::class)->assertForbidden();
    Livewire::test(EditUser::class, ['record' => $multiRoleUser->getRouteKey()])->assertForbidden();
});

test('authorized admin sees management switcher, create/edit buttons, inactive filter, and full management table', function (): void {
    $admin = User::query()->create([
        'name' => 'Admin Pengelola',
        'npk' => '210001',
        'email' => 'admin.kelola@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);
    $admin->assignRole('Developer');
    $admin->givePermissionTo(['View Any User', 'View User', 'Create User', 'Update User', 'Delete User']);

    $inactive = User::query()->create([
        'name' => 'Akun Nonaktif',
        'npk' => '210099',
        'email' => 'akun.nonaktif@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => false,
    ]);
    $inactive->assignRole('Operator');

    Auth::login($admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    expect(UserResource::canManageUsers())->toBeTrue()
        ->and(UserResource::canCreate())->toBeTrue()
        ->and(UserResource::canEdit($inactive))->toBeTrue();

    $component = Livewire::test(ListUsers::class)
        ->assertOk()
        ->assertSee('Kartu')
        ->assertSee('Tabel Kelola')
        ->assertSee(__('user.create_user'))
        ->assertSee(UserResource::getUrl('edit', ['record' => $admin]))
        ->assertDontSee('Akun Nonaktif');

    // Admin dapat memfilter status Nonaktif pada mode kartu
    $component->call('setStatusFilter', 'inactive')
        ->assertSee('Akun Nonaktif')
        ->assertSee('Nonaktif');

    // Admin dapat beralih ke mode Tabel Kelola
    $component->call('setViewMode', 'table');
    expect($component->instance()->resolvedViewMode)->toBe('table');
    $component->assertSee('Akun Nonaktif');
});

test('ListUsers supports search, role filter, online toggle, sorting, and left/right pagination', function (): void {
    $viewer = User::query()->create([
        'name' => 'Andi Pratama',
        'npk' => '260001',
        'email' => 'andi@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);
    $viewer->assignRole('Operator');

    $sparepart = User::query()->create([
        'name' => 'Zaki Sparepart',
        'npk' => '260002',
        'email' => 'zaki@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);
    $sparepart->assignRole('Admin Sparepart');

    $offlineUser = User::query()->create([
        'name' => 'Citra Offline',
        'npk' => '260003',
        'email' => 'citra@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);
    $offlineUser->assignRole('Staff Invoice');

    Cache::put('user-is-online-'.$sparepart->id, true, now()->addMinutes(5));

    for ($i = 1; $i <= 6; $i++) {
        DB::table('delivery_order_receipts')->insert([
            'delivery_order_no' => "DO-ZAKI-{$i}",
            'created_by' => $sparepart->id,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);
    }
    for ($i = 1; $i <= 2; $i++) {
        DB::table('delivery_order_receipts')->insert([
            'delivery_order_no' => "DO-ANDI-{$i}",
            'created_by' => $viewer->id,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);
    }

    Auth::login($viewer);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $component = Livewire::test(ListUsers::class)->assertOk();

    $items = $component->instance()->filteredMembers['items'];
    expect(array_column($items, 'name'))->toBe(['Zaki Sparepart', 'Andi Pratama', 'Citra Offline'])
        ->and($items[0]['today_activity_count'])->toBe(6)
        ->and($items[1]['today_activity_count'])->toBe(2)
        ->and($items[2]['today_activity_count'])->toBe(0);

    $component->set('directorySearch', '260002')
        ->assertSee('Zaki Sparepart')
        ->assertDontSee('Andi Pratama');

    $component->call('resetDirectoryFilters')
        ->call('setRoleFilter', 'Operator')
        ->assertSee('Andi Pratama')
        ->assertDontSee('Zaki Sparepart');

    $component->call('resetDirectoryFilters')
        ->call('toggleOnlyOnline')
        ->assertSee('Zaki Sparepart')
        ->assertSee('Andi Pratama')
        ->assertDontSee('Citra Offline');

    $component->call('resetDirectoryFilters')
        ->set('sortBy', 'name')
        ->set('perPage', 2)
        ->assertSee('1 / 2')
        ->assertSeeHtml('aria-label="Halaman sebelumnya"')
        ->assertSeeHtml('aria-label="Halaman berikutnya"');

    expect(array_column($component->instance()->filteredMembers['items'], 'name'))
        ->toBe(['Andi Pratama', 'Citra Offline']);

    $component->call('nextDirectoryPage')->assertSee('2 / 2');
    expect(array_column($component->instance()->filteredMembers['items'], 'name'))
        ->toBe(['Zaki Sparepart']);

    $component->call('previousDirectoryPage')->assertSee('1 / 2');
    expect(array_column($component->instance()->filteredMembers['items'], 'name'))
        ->toBe(['Andi Pratama', 'Citra Offline']);
});

test('single unified Daftar Pengguna navigation is wired cleanly without duplicate entries and old route redirects', function (): void {
    $user = User::query()->create([
        'name' => 'Rina Operator',
        'npk' => '270001',
        'email' => 'rina@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);
    $user->assignRole('Operator');
    Auth::login($user);

    $panel = Filament::getPanel('admin');
    Filament::setCurrentPanel($panel);

    // Tidak ada menu duplikat: MemberDirectory tidak diregister ke navigasi dan mengarah ke UserResource
    expect(MemberDirectory::shouldRegisterNavigation())->toBeFalse()
        ->and(UserResource::getNavigationLabel())->toBe(__('Daftar Pengguna'))
        ->and(UserResource::getNavigationGroup())->toBe('Kelola Pengguna')
        ->and($panel->getUserMenuItems())->toHaveKey('member_directory');

    Livewire::test(MemberDirectory::class)
        ->assertRedirect(UserResource::getUrl('index'));

    // LeftRailMenuService hanya memiliki 1 entri 'users' (Daftar Pengguna) di Data Master & Sistem
    $railService = app(LeftRailMenuService::class);
    $available = $railService->availableCustomizableItems();
    expect($available)->toHaveKey('users')
        ->and($available)->not->toHaveKey('member_directory')
        ->and($available['users']['label'])->toBe(__('Daftar Pengguna'))
        ->and($available['users']['group'])->toBe(__('Data Master & Sistem'))
        ->and($railService->shortLabelFor('users', 'Daftar Pengguna'))->toBe(__('Pengguna'));

    // MegaMenuTopbar menampilkan Daftar Pengguna di Master & Sistem -> Pengguna
    $panel->navigation(fn (NavigationBuilder $builder): NavigationBuilder => $builder->groups([
        NavigationGroup::make()->items([
            NavigationItem::make('Dashboard')
                ->url('/admin')
                ->icon('heroicon-o-home'),
        ]),
        NavigationGroup::make('Kelola Pengguna')->items([
            NavigationItem::make('Daftar Pengguna')
                ->url('/admin/users')
                ->icon('heroicon-o-user-group'),
        ]),
    ]));

    $topbar = Livewire::test(MegaMenuTopbar::class);
    $structure = $topbar->instance()->getMegaMenuStructure();
    $master = collect($structure)->firstWhere('key', 'master');

    expect(array_column($structure, 'key'))->toBe(['dashboard', 'master'])
        ->and($master['columns'][0]['title'])->toBe(__('Pengguna'))
        ->and($master['columns'][0]['items'][0]['label'])->toBe('Daftar Pengguna');

    // Global Search menemukan menu Daftar Pengguna, namun hasil record UserResource tetap dibatasi izin View Any User
    $searchResults = app(SystemGlobalSearchProvider::class)->getResults('daftar pengguna');
    $menuCategory = $searchResults?->getCategories()['Menu & Halaman'] ?? collect();
    expect($menuCategory->pluck('title')->all())->toContain('Daftar Pengguna');

    $userResults = app(SystemGlobalSearchProvider::class)->getResults('Rina Operator');
    $userCategory = $userResults?->getCategories()[UserResource::getPluralModelLabel()] ?? collect();
    expect($userCategory)->toBeEmpty();
});
