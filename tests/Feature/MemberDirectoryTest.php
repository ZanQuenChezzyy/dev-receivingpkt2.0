<?php

use App\Filament\GlobalSearch\SystemGlobalSearchProvider;
use App\Filament\Livewire\MegaMenuTopbar;
use App\Filament\Pages\MemberDirectory;
use App\Filament\Pages\MemberProfile;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\LeftRailMenuService;
use App\Services\UserBadgeRenderer;
use App\Support\ProfileRewardCatalog;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

test('regular non-admin user can browse all active members in MemberDirectory card view with Mokondo Coin stats', function (): void {
    $operator = User::query()->create([
        'name' => 'Budi Operator',
        'npk' => '250001',
        'email' => 'budi.op@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);
    $operator->assignRole('Operator');

    $invoice = User::query()->create([
        'name' => 'Siti Invoice',
        'npk' => '250002',
        'email' => 'siti.inv@pupukkaltim.com',
        'password' => bcrypt('password'),
        'developer_badge_style' => User::DEVELOPER_BADGE_ELECTRIC,
        'unlocked_exclusive_badges' => [User::DEVELOPER_BADGE_ELECTRIC],
        'mokondo_coins_spent' => 1000,
        'profile_title' => 'Verifikator GRS',
        'is_active' => true,
    ]);
    $invoice->assignRole('Staff Invoice');

    $inactive = User::query()->create([
        'name' => 'Karyawan Nonaktif',
        'npk' => '250099',
        'email' => 'nonaktif@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => false,
    ]);
    $inactive->assignRole('Operator');

    // Siti menyelesaikan 50 aktivitas = 1.250 Coin diperoleh - 1.000 terpakai = 250 Coin saldo
    for ($i = 1; $i <= 50; $i++) {
        DB::table('delivery_order_receipts')->insert([
            'delivery_order_no' => "DO-DIR-{$i}",
            'created_by' => $invoice->id,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);
    }

    // Budi menyelesaikan 10 aktivitas = 250 Coin
    for ($i = 1; $i <= 10; $i++) {
        DB::table('delivery_order_receipts')->insert([
            'delivery_order_no' => "DO-DIR-OP-{$i}",
            'created_by' => $operator->id,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);
    }

    Auth::login($operator);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    // Operator tidak memiliki akses Kelola Pengguna, tetapi bisa mengakses Daftar Anggota
    expect(UserResource::canAccess())->toBeFalse()
        ->and(MemberDirectory::canAccess())->toBeTrue();

    Livewire::test(MemberDirectory::class)
        ->assertOk()
        ->assertSee('Daftar Anggota')
        ->assertSee('Budi Operator')
        ->assertSee('Siti Invoice')
        ->assertSee('Verifikator GRS')
        ->assertSee('250002')
        ->assertSee('Mokondo Coin')
        ->assertSeeHtml('grid-cols-2 md:grid-cols-3 xl:grid-cols-4')
        ->assertSee(MemberProfile::getUrl(['user' => $invoice->id]))
        ->assertDontSee('Top Kontributor')
        ->assertDontSee('Karyawan Nonaktif');
});

test('MemberDirectory supports search, role filter, online toggle, and sorting', function (): void {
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

    // Tandai Zaki sedang online (viewer Andi otomatis online karena sedang login; Citra offline)
    Cache::put('user-is-online-'.$sparepart->id, true, now()->addMinutes(5));

    // Zaki punya 6 aktivitas (150 Coin), Andi punya 2 aktivitas (50 Coin), Citra 0 aktivitas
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

    // Default sort by activity: Zaki (6) -> Andi (2) -> Citra (0)
    $items = $component->instance()->filteredMembers['items'];
    expect(array_column($items, 'name'))->toBe(['Zaki Sparepart', 'Andi Pratama', 'Citra Offline'])
        ->and($items[0]['coin_balance'])->toBe(150)
        ->and($items[1]['coin_balance'])->toBe(50)
        ->and($items[2]['coin_balance'])->toBe(0);

    // Filter pencarian NPK
    $component->set('search', '260002')
        ->assertSee('Zaki Sparepart')
        ->assertDontSee('Andi Pratama');

    // Reset filter lalu filter berdasarkan role
    $component->call('resetFilters')
        ->call('setRoleFilter', 'Operator')
        ->assertSee('Andi Pratama')
        ->assertDontSee('Zaki Sparepart');

    // Filter hanya sedang online: Zaki & Andi (sedang login) tampil, Citra (offline) tersembunyi
    $component->call('resetFilters')
        ->call('toggleOnlyOnline')
        ->assertSee('Zaki Sparepart')
        ->assertSee('Andi Pratama')
        ->assertDontSee('Citra Offline');

    // Urutkan berdasarkan nama A-Z
    $component->call('resetFilters')
        ->set('sortBy', 'name');
    expect(array_column($component->instance()->filteredMembers['items'], 'name'))
        ->toBe(['Andi Pratama', 'Citra Offline', 'Zaki Sparepart']);
});

test('MemberDirectory is wired into MegaMenuTopbar, User Menu, LeftRailMenuService, Global Search, and uses static cover poster', function (): void {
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

    // 1. User menu item & grup Master & Sistem (Kelola Pengguna) terdaftar
    expect($panel->getUserMenuItems())->toHaveKey('member_directory')
        ->and(MemberDirectory::getNavigationGroup())->toBe(__('Kelola Pengguna'));

    // 2. LeftRailMenuService mendaftarkan Daftar Anggota di grup Data Master & Sistem
    $railService = app(LeftRailMenuService::class);
    $available = $railService->availableCustomizableItems();
    expect($available)->toHaveKey('member_directory')
        ->and($available['member_directory']['group'])->toBe(__('Data Master & Sistem'))
        ->and($railService->defaultShortcutKeys())->toContain('member_directory')
        ->and($railService->shortLabelFor('member_directory', 'Daftar Anggota'))->toBe('Anggota');

    // 3. MegaMenuTopbar mengelompokkan Daftar Anggota ke dalam Master & Sistem -> Anggota & Pengguna
    $panel->navigation(fn (NavigationBuilder $builder): NavigationBuilder => $builder->groups([
        NavigationGroup::make()->items([
            NavigationItem::make('Dashboard')
                ->url('/admin')
                ->icon('heroicon-o-home'),
        ]),
        NavigationGroup::make('Kelola Pengguna')->items([
            NavigationItem::make('Daftar Anggota')
                ->url('/admin/daftar-anggota')
                ->icon('heroicon-o-user-group'),
        ]),
    ]));

    $topbar = Livewire::test(MegaMenuTopbar::class);
    $structure = $topbar->instance()->getMegaMenuStructure();
    $master = collect($structure)->firstWhere('key', 'master');

    expect(array_column($structure, 'key'))->toBe(['dashboard', 'master'])
        ->and($master['columns'][0]['title'])->toBe(__('Anggota & Pengguna'))
        ->and($master['columns'][0]['items'][0]['label'])->toBe('Daftar Anggota');

    // 4. Global Search dapat menemukan halaman Daftar Anggota dengan alias "daftar user"
    $searchResults = app(SystemGlobalSearchProvider::class)->getResults('daftar user');
    $menuCategory = $searchResults?->getCategories()['Menu & Halaman'] ?? collect();
    expect($menuCategory->pluck('title')->all())->toContain('Daftar Anggota');

    // 5. Render cover dengan staticPosterOnly memakai poster statis tanpa wrapper animasi berat
    $staticHtml = ProfileRewardCatalog::renderCoverHtml(
        coverUrl: 'https://example.test/cover.webp',
        coverPreset: null,
        alt: 'Cover Rina',
        posterUrl: 'https://example.test/cover.poster.webp',
        staticPosterOnly: true,
    );

    expect($staticHtml)->toContain('https://example.test/cover.poster.webp')
        ->and($staticHtml)->not->toContain('pkt-cover-animated-wrap');
});
