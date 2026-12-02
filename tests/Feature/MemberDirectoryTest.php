<?php

use App\Filament\GlobalSearch\SystemGlobalSearchProvider;
use App\Filament\Livewire\MegaMenuTopbar;
use App\Filament\Pages\MemberDirectory;
use App\Filament\Pages\MemberProfile;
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
use Spatie\Permission\Models\Role;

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
});

test('regular non-admin user sees Daftar Pengguna with single primary role, today activity count, hidden coin, and progressive animated cover', function (): void {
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

    // Siti: 3 aktivitas hari ini + 4 aktivitas kemarin (total 7)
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

    // Verifikasi helper single primary role
    $primaryBadgeHtml = DeveloperBadgeRenderer::renderPrimaryUserRole($multiRoleUser->load('roles'), 'sm')->toHtml();
    expect($primaryBadgeHtml)->toContain('Developer')
        ->and($primaryBadgeHtml)->not->toContain('Staff Invoice');

    Auth::login($operator);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    expect(UserResource::canAccess())->toBeFalse()
        ->and(MemberDirectory::canAccess())->toBeTrue();

    $component = Livewire::test(MemberDirectory::class)
        ->assertOk()
        ->assertSee('Daftar Pengguna')
        ->assertDontSee('Daftar Anggota')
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

    $sitiRow = collect($component->instance()->allMembers)->firstWhere('id', $multiRoleUser->id);
    expect($sitiRow['today_activity_count'])->toBe(3)
        ->and($sitiRow['activity_count'])->toBe(7);
});

test('MemberDirectory supports search, role filter, online toggle, sorting, and left/right pagination', function (): void {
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

    // Zaki punya 6 aktivitas hari ini, Andi punya 2 aktivitas hari ini, Citra 0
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

    $component = Livewire::test(MemberDirectory::class)
        ->assertOk();

    // Default sort (online dahulu, lalu aktivitas hari ini): Zaki (online, 6) -> Andi (online, 2) -> Citra (offline, 0)
    $items = $component->instance()->filteredMembers['items'];
    expect(array_column($items, 'name'))->toBe(['Zaki Sparepart', 'Andi Pratama', 'Citra Offline'])
        ->and($items[0]['today_activity_count'])->toBe(6)
        ->and($items[1]['today_activity_count'])->toBe(2)
        ->and($items[2]['today_activity_count'])->toBe(0);

    // Filter pencarian NPK
    $component->set('search', '260002')
        ->assertSee('Zaki Sparepart')
        ->assertDontSee('Andi Pratama');

    // Filter role
    $component->call('resetFilters')
        ->call('setRoleFilter', 'Operator')
        ->assertSee('Andi Pratama')
        ->assertDontSee('Zaki Sparepart');

    // Filter online saja
    $component->call('resetFilters')
        ->call('toggleOnlyOnline')
        ->assertSee('Zaki Sparepart')
        ->assertSee('Andi Pratama')
        ->assertDontSee('Citra Offline');

    // Urutkan nama A-Z + uji pagination tombol kiri & kanan (perPage = 2 -> 2 halaman)
    $component->call('resetFilters')
        ->set('sortBy', 'name')
        ->set('perPage', 2)
        ->assertSee('1 / 2')
        ->assertSeeHtml('aria-label="Halaman sebelumnya"')
        ->assertSeeHtml('aria-label="Halaman berikutnya"')
        ->assertDontSee('Muat Anggota Lainnya');

    expect(array_column($component->instance()->filteredMembers['items'], 'name'))
        ->toBe(['Andi Pratama', 'Citra Offline']);

    $component->call('nextPage')
        ->assertSee('2 / 2');
    expect(array_column($component->instance()->filteredMembers['items'], 'name'))
        ->toBe(['Zaki Sparepart']);

    $component->call('previousPage')
        ->assertSee('1 / 2');
    expect(array_column($component->instance()->filteredMembers['items'], 'name'))
        ->toBe(['Andi Pratama', 'Citra Offline']);
});

test('MemberDirectory is wired as Daftar Pengguna inside Master & Sistem, User Menu, LeftRailMenuService, and Global Search', function (): void {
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

    expect($panel->getUserMenuItems())->toHaveKey('member_directory')
        ->and(MemberDirectory::getNavigationLabel())->toBe(__('Daftar Pengguna'))
        ->and(MemberDirectory::getNavigationGroup())->toBe(__('Kelola Pengguna'));

    $railService = app(LeftRailMenuService::class);
    $available = $railService->availableCustomizableItems();
    expect($available)->toHaveKey('member_directory')
        ->and($available['member_directory']['label'])->toBe(__('Daftar Pengguna'))
        ->and($available['member_directory']['group'])->toBe(__('Data Master & Sistem'))
        ->and($railService->shortLabelFor('member_directory', 'Daftar Pengguna'))->toBe(__('Pengguna'));

    $panel->navigation(fn (NavigationBuilder $builder): NavigationBuilder => $builder->groups([
        NavigationGroup::make()->items([
            NavigationItem::make('Dashboard')
                ->url('/admin')
                ->icon('heroicon-o-home'),
        ]),
        NavigationGroup::make('Kelola Pengguna')->items([
            NavigationItem::make('Daftar Pengguna')
                ->url('/admin/daftar-anggota')
                ->icon('heroicon-o-user-group'),
        ]),
    ]));

    $topbar = Livewire::test(MegaMenuTopbar::class);
    $structure = $topbar->instance()->getMegaMenuStructure();
    $master = collect($structure)->firstWhere('key', 'master');

    expect(array_column($structure, 'key'))->toBe(['dashboard', 'master'])
        ->and($master['columns'][0]['title'])->toBe(__('Pengguna'))
        ->and($master['columns'][0]['items'][0]['label'])->toBe('Daftar Pengguna');

    $searchResults = app(SystemGlobalSearchProvider::class)->getResults('daftar pengguna');
    $menuCategory = $searchResults?->getCategories()['Menu & Halaman'] ?? collect();
    expect($menuCategory->pluck('title')->all())->toContain('Daftar Pengguna');
});
