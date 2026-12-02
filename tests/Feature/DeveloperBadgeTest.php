<?php

use App\Filament\Pages\EditProfile;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use App\Services\BadgeMilestoneService;
use App\Services\UserBadgeRenderer;
use App\Support\DeveloperBadgeRenderer;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function (): void {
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
            $table->string('developer_badge_style', 30)->nullable()->default('electric');
            $table->boolean('has_exclusive_badge')->nullable()->default(null);
            $table->json('unlocked_exclusive_badges')->nullable();
            $table->unsignedBigInteger('mokondo_coins_spent')->default(0);
            $table->json('badge_milestone_notified')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
    } elseif (! Schema::hasColumn('users', 'mokondo_coins_spent')) {
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('mokondo_coins_spent')->default(0);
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
    Role::firstOrCreate(['name' => 'AVP Receiving', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Admin Sparepart', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Admin Chemical', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Admin Bahan Baku', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Operator', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Sekretaris', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Staff Invoice', 'guard_name' => 'web']);
});

test('Developer and AVP Receiving users resolve selected animated badge style while other roles get standard none', function (): void {
    $dev = User::query()->create([
        'name' => 'Dev User',
        'npk' => '2100100',
        'email' => 'dev_badge@pupukkaltim.com',
        'password' => bcrypt('password'),
        'developer_badge_style' => User::DEVELOPER_BADGE_FLAME,
        'is_active' => true,
    ]);
    $dev->assignRole(['Developer', 'Staff Invoice']);

    $avp = User::query()->create([
        'name' => 'AVP Receiving User',
        'npk' => '2100109',
        'email' => 'avp_badge@pupukkaltim.com',
        'password' => bcrypt('password'),
        'developer_badge_style' => User::DEVELOPER_BADGE_PKT_COMBO,
        'is_active' => true,
    ]);
    $avp->assignRole('AVP Receiving');

    $staff = User::query()->create([
        'name' => 'Staff User',
        'npk' => '2100101',
        'email' => 'staff_badge@pupukkaltim.com',
        'password' => bcrypt('password'),
        'developer_badge_style' => User::DEVELOPER_BADGE_FLAME,
        'is_active' => true,
    ]);
    $staff->assignRole('Admin Sparepart');

    expect($dev->resolvedDeveloperBadgeStyle())->toBe(User::DEVELOPER_BADGE_FLAME)
        ->and($dev->isDeveloperBadgeAnimated())->toBeTrue()
        ->and($avp->resolvedDeveloperBadgeStyle())->toBe(User::DEVELOPER_BADGE_PKT_COMBO)
        ->and($avp->isDeveloperBadgeAnimated())->toBeTrue()
        ->and($staff->resolvedDeveloperBadgeStyle())->toBe(User::DEVELOPER_BADGE_NONE)
        ->and($staff->isDeveloperBadgeAnimated())->toBeFalse();

    $devHtml = DeveloperBadgeRenderer::renderUserRoles($dev)->toHtml();
    $avpHtml = DeveloperBadgeRenderer::renderUserRoles($avp)->toHtml();
    $staffHtml = DeveloperBadgeRenderer::renderUserRoles($staff)->toHtml();

    expect($devHtml)->toContain('pkt-dev-badge--flame')
        ->and($devHtml)->toContain('pkt-dev-embers')
        ->and($devHtml)->toContain('Staff Invoice')
        ->and(substr_count($devHtml, 'pkt-dev-badge--flame'))->toBe(2)
        ->and($avpHtml)->toContain('pkt-dev-badge--pkt_combo')
        ->and($avpHtml)->toContain('pkt-dev-icon-aurora')
        ->and($avpHtml)->toContain('pkt-aurora-sheen')
        ->and($avpHtml)->toContain('pkt-aurora-stars')
        ->and($avpHtml)->toContain('AVP Receiving')
        ->and($staffHtml)->not->toContain('pkt-dev-badge')
        ->and($staffHtml)->toContain('Admin Sparepart');

    // UserBadgeRenderer (pill Avatar + Nama + NPK di tabel) juga menganimasikan Developer & AVP Receiving
    UserBadgeRenderer::flushCache();
    $devPillHtml = UserBadgeRenderer::render($dev);
    $avpPillHtml = UserBadgeRenderer::render($avp);
    $staffPillHtml = UserBadgeRenderer::render($staff);

    expect($devPillHtml)->toContain('pkt-user-pill--flame')
        ->and($devPillHtml)->toContain('pkt-user-pill-embers')
        ->and($devPillHtml)->toContain('2100100')
        ->and($avpPillHtml)->toContain('pkt-user-pill--pkt_combo')
        ->and($avpPillHtml)->toContain('2100109')
        ->and($staffPillHtml)->not->toContain('pkt-user-pill--')
        ->and($staffPillHtml)->toContain('2100101');
});

test('Developer and AVP Receiving can choose and save animated badge style from EditProfile page', function (): void {
    $avp = User::query()->create([
        'name' => 'AVP PKT',
        'npk' => '2100102',
        'email' => 'avp_profile_badge@pupukkaltim.com',
        'password' => bcrypt('password'),
        'developer_badge_style' => User::DEVELOPER_BADGE_ELECTRIC,
        'is_active' => true,
    ]);
    $avp->assignRole('AVP Receiving');
    Auth::login($avp);

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(EditProfile::class)
        ->assertSee('Gaya Badge')
        ->assertSee('Foto Sampul (Cover Photo / GIF)')
        ->assertSee('Sparkling Lightning')
        ->assertSee('Blazing Ember')
        ->assertSee('Solar Aurora')
        ->assertSee('Classic Clean')
        ->fillForm([
            'name' => 'AVP PKT',
            'npk' => '2100102',
            'email' => 'avp_profile_badge@pupukkaltim.com',
            'developer_badge_style' => User::DEVELOPER_BADGE_FLAME,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($avp->fresh()->developer_badge_style)->toBe(User::DEVELOPER_BADGE_FLAME);
});

test('Regular staff user can customize Classic Clean badge while exclusive animated badges appear locked and cannot be saved', function (): void {
    $staff = User::query()->create([
        'name' => 'Staff Biasa',
        'npk' => '2100103',
        'email' => 'staff_profile_badge@pupukkaltim.com',
        'password' => bcrypt('password'),
        'developer_badge_style' => User::DEVELOPER_BADGE_ELECTRIC,
        'is_active' => true,
    ]);
    $staff->assignRole('Admin Sparepart');
    Auth::login($staff);

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(EditProfile::class)
        ->assertSee('Gaya Badge')
        ->assertSee('Classic Amber')
        ->assertSee('Classic Cobalt')
        ->assertSee('Classic Emerald')
        ->assertSee('Sparkling Lightning')
        ->assertSee('Blazing Ember')
        ->assertSee('Solar Aurora')
        ->assertSee('Harga 1.000 Mokondo Coin (kurang 1.000 Coin / 40 aktivitas lagi).')
        ->assertSee('Harga 30.000 Mokondo Coin (kurang 30.000 Coin / 1.200 aktivitas lagi).')
        ->fillForm([
            'name' => 'Staff Biasa',
            'npk' => '2100103',
            'email' => 'staff_profile_badge@pupukkaltim.com',
            'developer_badge_style' => User::CLASSIC_BADGE_EMERALD,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $freshStaff = $staff->fresh();
    expect($freshStaff->developer_badge_style)->toBe(User::CLASSIC_BADGE_EMERALD)
        ->and($freshStaff->resolvedDeveloperBadgeStyle())->toBe(User::CLASSIC_BADGE_EMERALD)
        ->and($freshStaff->isDeveloperBadgeAnimated())->toBeFalse();

    UserBadgeRenderer::flushCache();
    expect(UserBadgeRenderer::render($freshStaff))->toContain('pkt-classic-pill--classic_emerald')
        ->and(DeveloperBadgeRenderer::renderUserRoles($freshStaff)->toHtml())->toContain('pkt-classic-badge--classic_emerald')
        ->and(DeveloperBadgeRenderer::renderUserRoles($freshStaff)->toHtml())->not->toContain('pkt-dev-badge');

    // Mencoba menyimpan badge eksklusif oleh staf biasa harus ditolak oleh validasi form
    Livewire::test(EditProfile::class)
        ->fillForm([
            'name' => 'Staff Biasa',
            'npk' => '2100103',
            'email' => 'staff_profile_badge@pupukkaltim.com',
            'developer_badge_style' => User::DEVELOPER_BADGE_FLAME,
        ])
        ->call('save')
        ->assertHasFormErrors(['developer_badge_style']);

    expect($staff->fresh()->resolvedDeveloperBadgeStyle())->toBe(User::CLASSIC_BADGE_EMERALD);
});

test('EditProfile accepts animated GIF cover photos without destructive auto-transform', function (): void {
    Storage::fake('public');

    $user = User::query()->create([
        'name' => 'Pengguna GIF',
        'npk' => '2100199',
        'email' => 'gif_cover@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);
    $user->assignRole('Admin Sparepart');
    Auth::login($user);

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $gifUpload = UploadedFile::fake()->createWithContent(
        'banner-gerak.gif',
        "GIF89a\x01\x00\x01\x00\x80\x00\x00\x00\x00\x00\xff\xff\xff!\xf9\x04\x01\x00\x00\x00\x00,\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02D\x01\x00;"
    );

    $component = Livewire::test(EditProfile::class)
        ->fillForm([
            'name' => 'Pengguna GIF',
            'npk' => '2100199',
            'email' => 'gif_cover@pupukkaltim.com',
            'cover_photo_url' => $gifUpload,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $savedPath = $user->fresh()->cover_photo_url;
    expect($savedPath)->not->toBeNull()
        ->and($savedPath)->toEndWith('.gif');
    Storage::disk('public')->assertExists($savedPath);

    /** @var Filament\Forms\Components\FileUpload $coverField */
    $coverField = $component->instance()->form->getFlatFields()['cover_photo_url'];
    expect($coverField->getAutomaticallyCropImagesAspectRatio())->toBeNull()
        ->and($coverField->getAutomaticallyResizeImagesMode())->toBeNull()
        ->and($coverField->getAcceptedFileTypes())->toContain('image/gif');
});

test('Developer can grant and revoke exclusive animated badge access for any user', function (): void {
    $staff = User::query()->create([
        'name' => 'Staf Pilihan',
        'npk' => '2100301',
        'email' => 'staf_eksklusif@pupukkaltim.com',
        'password' => bcrypt('password'),
        'developer_badge_style' => User::DEVELOPER_BADGE_NONE,
        'is_active' => true,
    ]);
    $staff->assignRole('Staff Invoice');

    // Awalnya belum punya hak eksklusif
    expect($staff->canCustomizeAnimatedBadge())->toBeFalse()
        ->and($staff->isDeveloperBadgeAnimated())->toBeFalse();

    // Developer mengaktifkan hak badge eksklusif untuk user ini
    $staff->forceFill(['has_exclusive_badge' => true])->save();
    $staff->refresh();

    expect($staff->canCustomizeAnimatedBadge())->toBeTrue();

    Auth::login($staff);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(EditProfile::class)
        ->assertSee('Hak Badge Eksklusif Aktif')
        ->fillForm([
            'name' => 'Staf Pilihan',
            'npk' => '2100301',
            'email' => 'staf_eksklusif@pupukkaltim.com',
            'developer_badge_style' => User::DEVELOPER_BADGE_PKT_COMBO,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $staff->refresh();
    UserBadgeRenderer::flushCache();
    expect($staff->resolvedDeveloperBadgeStyle())->toBe(User::DEVELOPER_BADGE_PKT_COMBO)
        ->and($staff->isDeveloperBadgeAnimated())->toBeTrue()
        ->and(UserBadgeRenderer::render($staff))->toContain('pkt-user-pill--pkt_combo')
        ->and(DeveloperBadgeRenderer::renderUserRoles($staff)->toHtml())->toContain('pkt-dev-badge--pkt_combo');

    // Developer mencabut kembali hak eksklusif -> langsung kembali ke Classic Clean
    $staff->forceFill(['has_exclusive_badge' => false])->save();
    $staff->refresh();
    UserBadgeRenderer::flushCache();

    expect($staff->canCustomizeAnimatedBadge())->toBeFalse()
        ->and($staff->resolvedDeveloperBadgeStyle())->toBe(User::DEVELOPER_BADGE_NONE)
        ->and($staff->isDeveloperBadgeAnimated())->toBeFalse()
        ->and(UserBadgeRenderer::render($staff))->not->toContain('pkt-user-pill--');
});

test('regular user earns 25 Mokondo Coin per activity and redeems exclusive badges at 1000 coins and mythic badges at 30000 coins', function (): void {
    $andre = User::query()->create([
        'name' => 'Andre Receiving',
        'npk' => '2100401',
        'email' => 'andre.do@pupukkaltim.com',
        'password' => bcrypt('password'),
        'developer_badge_style' => User::DEVELOPER_BADGE_NONE,
        'mokondo_coins_spent' => 0,
        'is_active' => true,
    ]);
    $andre->assignRole('Staff Invoice');

    $service = app(BadgeMilestoneService::class);

    // 1. 39 aktivitas = 975 Mokondo Coin: belum cukup menukar badge 1.000 Coin & belum ada notifikasi
    expect(BadgeMilestoneService::coinsFromActivities(39))->toBe(975)
        ->and($service->syncMilestonesAndNotify($andre, doCountOverride: 39))->toBe([])
        ->and($service->claimGiftBadge($andre, User::DEVELOPER_BADGE_ELECTRIC, doCountOverride: 39))->toBeFalse()
        ->and(DB::table('notifications')->where('notifiable_id', $andre->id)->count())->toBe(0);

    // 2. 40 aktivitas = 1.000 Mokondo Coin: dapat 1 notifikasi (tidak duplikat) & cukup untuk menukar 1 badge Eksklusif
    expect($service->syncMilestonesAndNotify($andre, doCountOverride: 40))->toBe(['coin_1000'])
        ->and($service->syncMilestonesAndNotify($andre->fresh(), doCountOverride: 40))->toBe([])
        ->and(DB::table('notifications')->where('notifiable_id', $andre->id)->count())->toBe(1);

    $progress1k = $service->getProgress($andre->fresh(), doCountOverride: 40);
    expect($progress1k['earned_coins'])->toBe(1000)
        ->and($progress1k['spent_coins'])->toBe(0)
        ->and($progress1k['coin_balance'])->toBe(1000)
        ->and($progress1k['affordable_standard_count'])->toBe(1)
        ->and($progress1k['pending_choice_slots'])->toBe(1)
        ->and($progress1k['claimable_choice_badges'])->toBe(array_keys(User::standardExclusiveBadgeOptions()))
        ->and($progress1k['claimable_mythic_badges'])->toBe([])
        ->and($progress1k['can_claim_solar_aurora'])->toBeFalse();

    // Andre menukar 1.000 Coin untuk Royal Obsidian -> saldo terpotong menjadi 0, tidak bisa tukar badge ke-2 di 40 maupun 79 aktivitas
    expect($service->claimGiftBadge($andre->fresh(), User::DEVELOPER_BADGE_OBSIDIAN_GOLD, doCountOverride: 40))->toBeTrue();
    $andre->refresh();

    expect($andre->mokondo_coins_spent)->toBe(1000)
        ->and($andre->canUseBadgeStyle(User::DEVELOPER_BADGE_OBSIDIAN_GOLD))->toBeTrue()
        ->and($andre->canUseBadgeStyle(User::DEVELOPER_BADGE_FLAME))->toBeFalse()
        ->and($andre->canUseBadgeStyle(User::DEVELOPER_BADGE_PKT_COMBO))->toBeFalse()
        ->and($andre->resolvedDeveloperBadgeStyle())->toBe(User::DEVELOPER_BADGE_OBSIDIAN_GOLD)
        ->and($service->claimGiftBadge($andre, User::DEVELOPER_BADGE_FLAME, doCountOverride: 40))->toBeFalse()
        ->and($service->claimGiftBadge($andre, User::DEVELOPER_BADGE_FLAME, doCountOverride: 79))->toBeFalse();

    // 3. 80 aktivitas = 2.000 Coin diperoleh - 1.000 terpakai = saldo 1.000 Coin -> cukup menukar badge Eksklusif ke-2
    $progress2k = $service->getProgress($andre->fresh(), doCountOverride: 80);
    expect($progress2k['coin_balance'])->toBe(1000)
        ->and($progress2k['affordable_standard_count'])->toBe(1)
        ->and($progress2k['claimable_choice_badges'])->toBe([
            User::DEVELOPER_BADGE_ELECTRIC,
            User::DEVELOPER_BADGE_FLAME,
            User::DEVELOPER_BADGE_ARCTIC_PLATINUM,
            User::DEVELOPER_BADGE_AMETHYST_CROWN,
            User::DEVELOPER_BADGE_ROSE_TITANIUM,
        ])
        ->and($service->claimGiftBadge($andre->fresh(), User::DEVELOPER_BADGE_ROSE_TITANIUM, doCountOverride: 80))->toBeTrue()
        ->and($service->claimGiftBadge($andre->fresh(), User::DEVELOPER_BADGE_FLAME, doCountOverride: 80))->toBeFalse()
        ->and($service->claimGiftBadge($andre->fresh(), User::DEVELOPER_BADGE_FLAME, doCountOverride: 119))->toBeFalse();

    $andre->refresh();
    expect($andre->mokondo_coins_spent)->toBe(2000)
        ->and($andre->canUseBadgeStyle(User::DEVELOPER_BADGE_OBSIDIAN_GOLD))->toBeTrue()
        ->and($andre->canUseBadgeStyle(User::DEVELOPER_BADGE_ROSE_TITANIUM))->toBeTrue()
        ->and($andre->canUseBadgeStyle(User::DEVELOPER_BADGE_FLAME))->toBeFalse()
        ->and($andre->canUseBadgeStyle(User::DEVELOPER_BADGE_PKT_COMBO))->toBeFalse();

    // 4. Di bawah saldo 30.000 Coin (1.279 aktivitas = 31.975 - 2.000 = 29.975 Coin): Tier Tertinggi masih terkunci
    expect($service->claimGiftBadge($andre->fresh(), User::DEVELOPER_BADGE_PKT_COMBO, doCountOverride: 1279))->toBeFalse();

    // 5. Mencapai saldo 30.000 Coin (1.280 aktivitas = 32.000 - 2.000 = 30.000 Coin): notifikasi coin_30000 terkirim & siap menukar 1 badge Tier Tertinggi
    expect($service->syncMilestonesAndNotify($andre->fresh(), doCountOverride: 1280))->toBe(['coin_30000'])
        ->and($service->syncMilestonesAndNotify($andre->fresh(), doCountOverride: 1280))->toBe([]);

    $progress30k = $service->getProgress($andre->fresh(), doCountOverride: 1280);
    expect($progress30k['coin_balance'])->toBe(30000)
        ->and($progress30k['can_claim_solar_aurora'])->toBeTrue()
        ->and($progress30k['claimable_mythic_badges'])->toBe([
            User::DEVELOPER_BADGE_PKT_COMBO,
            User::DEVELOPER_BADGE_EMERALD_SOVEREIGN,
            User::DEVELOPER_BADGE_CRIMSON_ECLIPSE,
        ])
        ->and($service->claimGiftBadge($andre->fresh(), User::DEVELOPER_BADGE_PKT_COMBO, doCountOverride: 1280))->toBeTrue()
        ->and($service->claimGiftBadge($andre->fresh(), User::DEVELOPER_BADGE_EMERALD_SOVEREIGN, doCountOverride: 1280))->toBeFalse();

    // Menambah aktivitas hingga total 3.680 (92.000 Coin diperoleh = 2x1.000 + 3x30.000) untuk menukar 2 badge Tier Tertinggi lainnya
    expect($service->claimGiftBadge($andre->fresh(), User::DEVELOPER_BADGE_EMERALD_SOVEREIGN, doCountOverride: 3680))->toBeTrue()
        ->and($service->claimGiftBadge($andre->fresh(), User::DEVELOPER_BADGE_CRIMSON_ECLIPSE, doCountOverride: 3680))->toBeTrue();

    $andre->refresh();
    UserBadgeRenderer::flushCache();
    expect($andre->mokondo_coins_spent)->toBe(92000)
        ->and($andre->canUseBadgeStyle(User::DEVELOPER_BADGE_PKT_COMBO))->toBeTrue()
        ->and($andre->canUseBadgeStyle(User::DEVELOPER_BADGE_EMERALD_SOVEREIGN))->toBeTrue()
        ->and($andre->canUseBadgeStyle(User::DEVELOPER_BADGE_CRIMSON_ECLIPSE))->toBeTrue()
        ->and($andre->resolvedDeveloperBadgeStyle())->toBe(User::DEVELOPER_BADGE_CRIMSON_ECLIPSE)
        ->and(UserBadgeRenderer::render($andre))->toContain('pkt-user-pill--crimson_eclipse')
        ->and(UserBadgeRenderer::render($andre))->toContain('pkt-fx-glitch-bars')
        ->and(UserBadgeRenderer::render($andre))->toContain('pkt-crimson-scanlines')
        ->and(UserBadgeRenderer::render($andre))->toContain('pkt-mythic-aura--crimson_eclipse')
        ->and(UserBadgeRenderer::render($andre))->toContain('pkt-pill-avatar-mythic--crimson_eclipse')
        ->and(DeveloperBadgeRenderer::renderAvatar('https://example.test/a.jpg', 'Andre', User::DEVELOPER_BADGE_CRIMSON_ECLIPSE))->toContain('pkt-mythic-avatar--crimson_eclipse')
        ->and(DeveloperBadgeRenderer::renderAvatar('https://example.test/a.jpg', 'Andre', User::DEVELOPER_BADGE_CRIMSON_ECLIPSE))->toContain('pkt-avatar-photo-fx--crimson_eclipse')
        ->and(DeveloperBadgeRenderer::renderAvatar('https://example.test/a.jpg', 'Andre', User::DEVELOPER_BADGE_PKT_COMBO))->toContain('pkt-mythic-avatar--pkt_combo')
        ->and(DeveloperBadgeRenderer::renderAvatar('https://example.test/a.jpg', 'Andre', User::DEVELOPER_BADGE_EMERALD_SOVEREIGN))->toContain('pkt-mythic-avatar--emerald_sovereign')
        ->and(DeveloperBadgeRenderer::renderAvatar('https://example.test/a.jpg', 'Andre', User::DEVELOPER_BADGE_ELECTRIC))->not->toContain('pkt-mythic-avatar')
        ->and(DeveloperBadgeRenderer::renderAvatar('https://example.test/a.jpg', 'Andre', User::DEVELOPER_BADGE_OBSIDIAN_GOLD))->not->toContain('pkt-mythic-avatar')
        ->and(DeveloperBadgeRenderer::render(User::DEVELOPER_BADGE_PKT_COMBO, 'Developer'))->toContain('pkt-mythic-aura--pkt_combo')
        ->and(DeveloperBadgeRenderer::render(User::DEVELOPER_BADGE_EMERALD_SOVEREIGN, 'Developer'))->toContain('pkt-mythic-aura--emerald_sovereign')
        ->and(DeveloperBadgeRenderer::render(User::DEVELOPER_BADGE_CRIMSON_ECLIPSE, 'Developer'))->toContain('pkt-mythic-aura--crimson_eclipse')
        ->and(DeveloperBadgeRenderer::render(User::DEVELOPER_BADGE_ELECTRIC, 'Developer'))->not->toContain('pkt-mythic-aura')
        ->and(DeveloperBadgeRenderer::render(User::DEVELOPER_BADGE_FLAME, 'Developer'))->not->toContain('pkt-mythic-aura')
        ->and(DeveloperBadgeRenderer::render(User::DEVELOPER_BADGE_OBSIDIAN_GOLD, 'Developer'))->not->toContain('pkt-mythic-aura')
        ->and(DeveloperBadgeRenderer::render(User::DEVELOPER_BADGE_ARCTIC_PLATINUM, 'Developer'))->not->toContain('pkt-mythic-aura')
        ->and(DeveloperBadgeRenderer::render(User::DEVELOPER_BADGE_AMETHYST_CROWN, 'Developer'))->not->toContain('pkt-mythic-aura')
        ->and(DeveloperBadgeRenderer::render(User::DEVELOPER_BADGE_ROSE_TITANIUM, 'Developer'))->not->toContain('pkt-mythic-aura')
        ->and(DeveloperBadgeRenderer::render(User::DEVELOPER_BADGE_ELECTRIC, 'Developer'))->toContain('pkt-fx-lightning')
        ->and(DeveloperBadgeRenderer::render(User::DEVELOPER_BADGE_FLAME, 'Developer'))->toContain('pkt-fx-flames')
        ->and(DeveloperBadgeRenderer::render(User::DEVELOPER_BADGE_ARCTIC_PLATINUM, 'Developer'))->toContain('pkt-fx-frost')
        ->and(DeveloperBadgeRenderer::render(User::DEVELOPER_BADGE_EMERALD_SOVEREIGN, 'Developer'))->toContain('pkt-fx-sonar')
        ->and(DeveloperBadgeRenderer::render(User::DEVELOPER_BADGE_CRIMSON_ECLIPSE, 'Developer'))->toContain('pkt-fx-glitch-bars')
        ->and(DeveloperBadgeRenderer::render(User::DEVELOPER_BADGE_AMETHYST_CROWN, 'Developer'))->toContain('pkt-fx-warp')
        ->and(DeveloperBadgeRenderer::render(User::DEVELOPER_BADGE_ROSE_TITANIUM, 'Developer'))->toContain('pkt-fx-petals');
});

test('EditUser page renders full profile editor with hero preview, cover photo, role mission, and badge customization', function (): void {
    $developer = User::query()->create([
        'name' => 'Dev Admin',
        'npk' => '2100999',
        'email' => 'dev.admin@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);
    $developer->assignRole('Developer');
    Permission::firstOrCreate(['name' => 'View Any User', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'View User', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'Update User', 'guard_name' => 'web']);
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $developer->givePermissionTo(['View Any User', 'View User', 'Update User']);

    $target = User::query()->create([
        'name' => 'Target Sekretaris',
        'npk' => '2100888',
        'email' => 'target.sekre@pupukkaltim.com',
        'password' => bcrypt('password'),
        'developer_badge_style' => User::DEVELOPER_BADGE_NONE,
        'is_active' => true,
    ]);
    $target->assignRole('Sekretaris');

    Auth::login($developer);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
        ->assertSee('Tampilan di Tabel Sistem')
        ->assertSee('Foto Sampul (Cover Photo / GIF)')
        ->assertSee('Sistem Poin Mokondo Coin')
        ->assertSee('Gaya Badge')
        ->fillForm([
            'name' => 'Target Sekretaris Baru',
            'npk' => '2100889',
            'developer_badge_style' => User::DEVELOPER_BADGE_EMERALD_SOVEREIGN,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $target->refresh();
    UserBadgeRenderer::flushCache();

    expect($target->name)->toBe('Target Sekretaris Baru')
        ->and($target->npk)->toBe('2100889')
        ->and($target->claimedExclusiveBadges())->toContain(User::DEVELOPER_BADGE_EMERALD_SOVEREIGN)
        ->and($target->resolvedDeveloperBadgeStyle())->toBe(User::DEVELOPER_BADGE_EMERALD_SOVEREIGN)
        ->and(UserBadgeRenderer::render($target))->toContain('pkt-user-pill--emerald_sovereign');

    // Developer dapat mencabut badge berlebih dari koleksi pengguna lewat kontrol unlocked_exclusive_badges
    Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
        ->fillForm([
            'unlocked_exclusive_badges' => [],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $target->refresh();
    expect($target->claimedExclusiveBadges())->toBe([])
        ->and($target->resolvedDeveloperBadgeStyle())->toBe(User::DEVELOPER_BADGE_NONE);
});

test('BadgeMilestoneService synchronizes mission progress with Total Aktivitas across all roles', function (): void {
    $service = app(BadgeMilestoneService::class);

    $operator = User::query()->create(['name' => 'Op 1', 'email' => 'op1@pkt.test', 'password' => bcrypt('password')]);
    $operator->assignRole('Operator');

    $adminChem = User::query()->create(['name' => 'Chem 1', 'email' => 'chem1@pkt.test', 'password' => bcrypt('password')]);
    $adminChem->assignRole('Admin Chemical');

    $adminSpare = User::query()->create(['name' => 'Spare 1', 'email' => 'spare1@pkt.test', 'password' => bcrypt('password')]);
    $adminSpare->assignRole('Admin Sparepart');

    $adminBb = User::query()->create(['name' => 'BB 1', 'email' => 'bb1@pkt.test', 'password' => bcrypt('password')]);
    $adminBb->assignRole('Admin Bahan Baku');

    $staffInv = User::query()->create(['name' => 'Inv 1', 'email' => 'inv1@pkt.test', 'password' => bcrypt('password')]);
    $staffInv->assignRole('Staff Invoice');

    $sekretaris = User::query()->create(['name' => 'Sekre 1', 'email' => 'sekre1@pkt.test', 'password' => bcrypt('password')]);
    $sekretaris->assignRole('Sekretaris');

    foreach ([$operator, $adminChem, $adminSpare, $adminBb, $staffInv, $sekretaris] as $user) {
        $profile = $service->resolveMissionProfile($user);
        $metrics = $service->calculateMissionCount($user);

        expect($profile['track'])->toBe(BadgeMilestoneService::TRACK_TOTAL_ACTIVITY)
            ->and($profile['unit_label'])->toBe('Aktivitas')
            ->and($profile['mission_title'])->toBe('Sistem Poin Mokondo Coin')
            ->and($metrics['breakdown_text'])->toBe('0 Penerimaan & GRS • 0 Gudang & MIR • 0 Invoice & Monitoring');
    }

    // Uji tampilan saldo Mokondo Coin untuk target 1.000 Coin & 30.000 Coin
    $progressZero = $service->getProgress($adminSpare, 0);
    $progressMid = $service->getProgress($adminSpare, 20);
    $progressAffordable = $service->getProgress($adminSpare, 80);

    expect($progressZero['milestones'][0]['progress_pill'])->toBe('0 / 1.000 Coin')
        ->and($progressZero['milestones'][1]['progress_pill'])->toBe('0 / 30.000 Coin')
        ->and($progressMid['milestones'][0]['progress_pill'])->toBe('500 / 1.000 Coin')
        ->and($progressMid['milestones'][1]['progress_pill'])->toBe('500 / 30.000 Coin')
        ->and($progressAffordable['milestones'][0]['progress_pill'])->toBe('Bisa Tukar 2 Badge');

    Auth::login($adminSpare);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(EditProfile::class)
        ->assertSee('Saldo Mokondo Coin')
        ->assertSee('1 Aktivitas = 25 Mokondo Coin')
        ->assertSee('0 / 1.000 Coin')
        ->assertActionExists('claimBadgeGift');
});

test('EditProfile dispatches instant topbar badge sync event on save without requiring refresh', function (): void {
    $dev = User::query()->create([
        'name' => 'Dev Live Sync',
        'npk' => '2100999',
        'email' => 'dev_live_sync@pupukkaltim.com',
        'password' => bcrypt('password'),
        'developer_badge_style' => User::DEVELOPER_BADGE_NONE,
        'is_active' => true,
    ]);
    $dev->assignRole('Developer');

    Auth::login($dev);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(EditProfile::class)
        ->fillForm([
            'name' => 'Dev Live Sync',
            'npk' => '2100999',
            'email' => 'dev_live_sync@pupukkaltim.com',
            'developer_badge_style' => User::DEVELOPER_BADGE_ELECTRIC,
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertDispatched('pkt-profile-badge-updated', function (string $eventName, array $params): bool {
            $payload = $params['payload'] ?? [];

            return ($payload['has_animated_dev_ring'] ?? false) === true
                && str_contains((string) ($payload['trigger_avatar_html'] ?? ''), 'pkt-dev-avatar-ring--electric')
                && str_contains((string) ($payload['menu_hero_avatar_html'] ?? ''), 'pkt-dev-avatar-ring--electric')
                && ($payload['name'] ?? null) === 'Dev Live Sync';
        });
});
