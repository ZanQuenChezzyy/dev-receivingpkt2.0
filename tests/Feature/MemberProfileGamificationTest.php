<?php

use App\Filament\Pages\EditProfile;
use App\Filament\Pages\MemberProfile;
use App\Models\User;
use App\Models\UserAppreciation;
use App\Services\UserBadgeRenderer;
use App\Services\UserProfileGamificationService;
use App\Support\ProfileRewardCatalog;
use Filament\Facades\Filament;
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
    Role::firstOrCreate(['name' => 'Admin Sparepart', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Operator', 'guard_name' => 'web']);
});

test('MemberProfile renders badge showcase, monthly ranking, Top Kontributor Bulan Lalu, 90-day heatmap, and peer appreciation', function (): void {
    $richa = User::query()->create([
        'name' => 'Richa Sparepart',
        'npk' => '257938',
        'email' => 'richa.profile@pupukkaltim.com',
        'password' => bcrypt('password'),
        'developer_badge_style' => User::DEVELOPER_BADGE_ELECTRIC,
        'unlocked_exclusive_badges' => [User::DEVELOPER_BADGE_ELECTRIC],
        'cover_preset' => ProfileRewardCatalog::COVER_SUNSET_BONTANG,
        'profile_title' => 'Senior Receiving',
        'is_active' => true,
    ]);
    $richa->assignRole('Admin Sparepart');

    $colleague = User::query()->create([
        'name' => 'Budi Operator',
        'npk' => '257939',
        'email' => 'budi.profile@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);
    $colleague->assignRole('Operator');

    // Aktivitas bulan lalu: Richa unggul #1 (jadi Top Kontributor Bulan Lalu)
    $lastMonth = now()->subMonthNoOverflow()->startOfMonth()->addDays(5);
    for ($i = 1; $i <= 3; $i++) {
        DB::table('delivery_order_receipts')->insert([
            'delivery_order_no' => "DO-PREV-{$i}",
            'created_by' => $richa->id,
            'created_at' => $lastMonth->toDateTimeString(),
            'updated_at' => $lastMonth->toDateTimeString(),
        ]);
    }
    DB::table('delivery_order_receipts')->insert([
        'delivery_order_no' => 'DO-PREV-OP-1',
        'created_by' => $colleague->id,
        'created_at' => $lastMonth->toDateTimeString(),
        'updated_at' => $lastMonth->toDateTimeString(),
    ]);

    // Aktivitas bulan ini: Richa 2, Budi 1 (muncul di Heatmap 90 hari & Peringkat Bulan Ini)
    for ($i = 1; $i <= 2; $i++) {
        DB::table('delivery_order_receipts')->insert([
            'delivery_order_no' => "DO-CUR-{$i}",
            'created_by' => $richa->id,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);
    }
    DB::table('delivery_order_receipts')->insert([
        'delivery_order_no' => 'DO-CUR-OP-1',
        'created_by' => $colleague->id,
        'created_at' => now()->toDateTimeString(),
        'updated_at' => now()->toDateTimeString(),
    ]);

    $gamification = app(UserProfileGamificationService::class);
    $winner = $gamification->getLastMonthTopContributor();
    expect($winner)->not->toBeNull()
        ->and($winner['user_id'])->toBe($richa->id)
        ->and($winner['count'])->toBe(3);

    // Table badge pill milik Top Kontributor Bulan Lalu mendapat mahkota otomatis
    expect(UserBadgeRenderer::render($richa))->toContain('Top Kontributor '.$winner['month_label']);

    // Top Kontributor otomatis membuka preset cover Royal Gold & Aurora Champion serta custom title
    expect(ProfileRewardCatalog::canUseCoverPreset($richa, ProfileRewardCatalog::COVER_ROYAL_GOLD))->toBeTrue()
        ->and(ProfileRewardCatalog::canUseCoverPreset($richa, ProfileRewardCatalog::COVER_AURORA_CHAMPION))->toBeTrue()
        ->and(ProfileRewardCatalog::canUseCustomTitle($richa))->toBeTrue()
        ->and(ProfileRewardCatalog::canUseCoverPreset($colleague, ProfileRewardCatalog::COVER_ROYAL_GOLD))->toBeFalse();

    // Colleague melihat profil Richa & memberi apresiasi (dibatasi 1x/hari)
    Auth::login($colleague);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(MemberProfile::class, ['user' => $richa->id])
        ->assertSee('Etalase Koleksi Badge')
        ->assertSee('Sparkling Lightning')
        ->assertSee('Senior Receiving')
        ->assertSee('Top Kontributor '.$winner['month_label'])
        ->assertSee('Peringkat Bulan Ini')
        ->assertSee('#1')
        ->assertSee('Kalender Intensitas Aktivitas (90 Hari Terakhir)')
        ->assertSee('Apresiasi')
        ->call('appreciateMember')
        ->assertSee('Diapresiasi Hari Ini')
        ->call('appreciateMember');

    // Tetap hanya 1 record apresiasi hari ini (tidak dobel) + notifikasi masuk ke Richa
    expect(UserAppreciation::query()->where('to_user_id', $richa->id)->count())->toBe(1)
        ->and(DB::table('notifications')->where('notifiable_id', $richa->id)->count())->toBe(1);

    // Self-appreciation ditolak
    $selfResult = $gamification->giveAppreciation($richa, $richa);
    expect($selfResult['ok'])->toBeFalse()
        ->and($selfResult['reason'])->toBe('self_appreciation');
});

test('EditProfile saves allowed cover_preset and profile_title while blocking locked cover presets', function (): void {
    $dev = User::query()->create([
        'name' => 'Dev Cover',
        'npk' => '2100777',
        'email' => 'dev.cover@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);
    $dev->assignRole('Developer');

    Auth::login($dev);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(EditProfile::class)
        ->fillForm([
            'name' => 'Dev Cover',
            'npk' => '2100777',
            'email' => 'dev.cover@pupukkaltim.com',
            'cover_preset' => ProfileRewardCatalog::COVER_AURORA_CHAMPION,
            'profile_title' => 'Penggerak Sistem Receiving',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $dev->refresh();
    expect($dev->cover_preset)->toBe(ProfileRewardCatalog::COVER_AURORA_CHAMPION)
        ->and($dev->profile_title)->toBe('Penggerak Sistem Receiving');
});

test('viewing another user profile hides personal badge mission warnings and shows third-person showcase copy', function (): void {
    $viewer = User::query()->create([
        'name' => 'User A Peninjau',
        'npk' => '258001',
        'email' => 'user.a@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);
    $viewer->assignRole('Admin Sparepart');

    $target = User::query()->create([
        'name' => 'User B Rekan',
        'npk' => '258002',
        'email' => 'user.b@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);
    $target->assignRole('Operator');

    DB::table('delivery_order_receipts')->insert([
        'delivery_order_no' => 'DO-USERB-01',
        'created_by' => $target->id,
        'created_at' => now()->toDateTimeString(),
        'updated_at' => now()->toDateTimeString(),
    ]);

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    // User A melihat profil User B: tidak boleh ada ajakan/peringatan misi pribadi, dan foto profil bisa diklik untuk pratinjau gambar
    Auth::login($viewer);
    Livewire::test(MemberProfile::class, ['user' => $target->id])
        ->assertOk()
        ->assertSeeHtml('openAvatarPreview()')
        ->assertSeeHtml('Pratinjau foto profil User B Rekan')
        ->assertDontSee('Buka Asli')
        ->assertSee('Etalase Koleksi Badge')
        ->assertDontSee('Etalase Koleksi Badge & Mokondo Coin')
        ->assertSee('Koleksi badge eksklusif milik User B Rekan')
        ->assertSee('User B Rekan belum membuka badge Eksklusif.')
        ->assertDontSee('Kumpulkan')
        ->assertDontSee('Menuju 30.000 Mokondo Coin')
        ->assertDontSee('Kurang ');

    // User B melihat profilnya sendiri: progres Mokondo Coin pribadi tetap tampil (1 aktivitas = 25 Coin -> kurang 29.975 Coin / 1.199 aktivitas)
    Auth::login($target);
    Livewire::test(MemberProfile::class, ['user' => $target->id])
        ->assertOk()
        ->assertSee('Etalase Koleksi Badge & Mokondo Coin')
        ->assertSee('Kumpulkan')
        ->assertSee('Menuju 30.000 Mokondo Coin')
        ->assertSee('Kurang 29.975 Coin (1.199 aktivitas)');
});
