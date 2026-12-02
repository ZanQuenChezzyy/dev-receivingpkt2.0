<?php

use App\Filament\Pages\MemberProfile;
use App\Models\User;
use App\Services\ProfileCoverOptimizer;
use App\Services\UserActivityLogService;
use App\Support\ProfileRewardCatalog;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    Cache::flush();
    ProfileCoverOptimizer::flushMemoryCache();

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
            $table->string('developer_badge_style', 30)->nullable()->default('crimson_eclipse');
            $table->boolean('has_exclusive_badge')->nullable()->default(true);
            $table->json('unlocked_exclusive_badges')->nullable();
            $table->json('badge_milestone_notified')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('permissions')) {
        $permissionMigration = include database_path('migrations/2026_05_15_101350_create_permission_tables.php');
        $permissionMigration->up();
    }

    Role::firstOrCreate(['name' => 'Developer', 'guard_name' => 'web']);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

test('ProfileRewardCatalog renders progressive poster + deferred animated cover layer', function (): void {
    $html = ProfileRewardCatalog::renderCoverHtml(
        coverUrl: '/storage/cover_upload/hero.webp',
        coverPreset: null,
        alt: 'Foto Sampul Dev',
        posterUrl: '/storage/cover_upload/hero.poster.webp',
        deferUntilVisible: false,
    );

    expect($html)->toContain('src="/storage/cover_upload/hero.poster.webp"')
        ->and($html)->toContain('data-pkt-animated-cover="/storage/cover_upload/hero.webp"')
        ->and($html)->toContain('fetchpriority="high"')
        ->and($html)->toContain('decoding="async"');

    $dropdownHtml = ProfileRewardCatalog::renderCoverHtml(
        coverUrl: '/storage/cover_upload/hero.webp',
        coverPreset: null,
        alt: 'Cover',
        posterUrl: '/storage/cover_upload/hero.poster.webp',
        deferUntilVisible: true,
    );

    expect($dropdownHtml)->toContain('loading="lazy"')
        ->and($dropdownHtml)->toContain('data-pkt-cover-defer="1"');
});

test('ProfileCoverOptimizer resolves sidecar poster URL and cleans up old poster on replacement', function (): void {
    Storage::fake('public');

    $coverPath = 'cover_upload/sample-hero.webp';
    $posterPath = ProfileCoverOptimizer::posterPathFor($coverPath);
    expect($posterPath)->toBe('cover_upload/sample-hero.poster.webp');

    Storage::disk('public')->put($coverPath, 'fake-webp');
    Storage::disk('public')->put($posterPath, 'fake-poster');

    expect(ProfileCoverOptimizer::resolvePosterUrl($coverPath))->not->toBeNull();

    app(ProfileCoverOptimizer::class)->cleanupOldCoverPoster($coverPath, 'cover_upload/new-hero.webp');
    Storage::disk('public')->assertMissing($posterPath);
    expect(ProfileCoverOptimizer::resolvePosterUrl($coverPath))->toBeNull();
});

test('MemberProfile with all 9 badges and poster cover renders scoped viewport FX and deferred sections', function (): void {
    Storage::fake('public');

    Storage::disk('public')->put('cover_upload/heavy-banner.webp', 'fake-animated-webp');
    Storage::disk('public')->put('cover_upload/heavy-banner.poster.webp', 'fake-poster-webp');

    $dev = User::query()->create([
        'name' => 'Developer Full Badge',
        'npk' => '2100991',
        'email' => 'dev.perf@pupukkaltim.com',
        'password' => bcrypt('password'),
        'cover_photo_url' => 'cover_upload/heavy-banner.webp',
        'developer_badge_style' => User::DEVELOPER_BADGE_CRIMSON_ECLIPSE,
        'has_exclusive_badge' => true,
        'is_active' => true,
    ]);
    $dev->assignRole('Developer');

    Auth::login($dev);

    Livewire::test(MemberProfile::class, ['user' => $dev->id])
        ->assertOk()
        ->assertSee('9/9 Terbuka')
        ->assertSeeHtml('pkt-fx-scope')
        ->assertSeeHtml('pkt-defer-section')
        ->assertSeeHtml('heavy-banner.poster.webp')
        ->assertSeeHtml('data-pkt-animated-cover=');
});

test('UserActivityLogService cache dehydration stays compatible with Laravel serializable_classes=false', function (): void {
    $service = app(UserActivityLogService::class);
    $now = Carbon::parse('2026-12-02 15:30:00');

    $rawFeed = [
        'items' => [
            [
                'id' => 'do-101',
                'category' => UserActivityLogService::CATEGORY_RECEIVING,
                'category_label' => 'Penerimaan DO',
                'accent' => 'orange',
                'icon' => 'heroicon-o-truck',
                'title' => 'Mencatat penerimaan DO-101',
                'subtitle' => 'Dokumen penerimaan barang di Receiving.',
                'meta' => ['Status: Diterima'],
                'timestamp' => $now,
                'url' => null,
            ],
        ],
        'has_more' => false,
        'total_fetched' => 1,
    ];

    $dehydrated = $service->dehydrateFeedForCache($rawFeed);

    // Simulasi persis Laravel 13 cache store dengan allowed_classes => false
    $serialized = serialize($dehydrated);
    $unserialized = unserialize($serialized, ['allowed_classes' => false]);

    expect($unserialized['items'][0]['timestamp'])->toBeString();

    $rehydrated = $service->rehydrateFeedFromCache($unserialized);
    $restoredTs = $rehydrated['items'][0]['timestamp'];

    expect($restoredTs)->toBeInstanceOf(Carbon::class)
        ->and($restoredTs->format('d/m/Y H:i:s'))->toBe('02/12/2026 15:30:00');
});
