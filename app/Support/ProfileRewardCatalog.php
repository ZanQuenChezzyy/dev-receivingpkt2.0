<?php

namespace App\Support;

use App\Models\User;
use App\Services\PortalAccessService;
use App\Services\UserActivityLogService;
use App\Services\UserProfileGamificationService;

class ProfileRewardCatalog
{
    public const COVER_DEFAULT = 'default';

    public const COVER_PKT_BLUEPRINT = 'pkt_blueprint';

    public const COVER_SUNSET_BONTANG = 'sunset_bontang';

    public const COVER_EMERALD_HORIZON = 'emerald_horizon';

    public const COVER_MIDNIGHT_CARBON = 'midnight_carbon';

    public const COVER_ROYAL_GOLD = 'royal_gold';

    public const COVER_AURORA_CHAMPION = 'aurora_champion';

    public const CUSTOM_TITLE_MIN_ACTIVITIES = 1000;

    /**
     * Daftar preset cover profil korporat beserta syarat pembukaannya.
     *
     * @return array<string, array{
     *     label: string,
     *     description: string,
     *     min_activities: int,
     *     top_contributor_unlock: bool,
     *     gradient: string,
     *     pattern_opacity: string
     * }>
     */
    public static function coverPresets(): array
    {
        return [
            self::COVER_DEFAULT => [
                'label' => 'Bawaan Sistem (PKT Biru–Oranye)',
                'description' => 'Gradasi korporat standar Departemen PP&P PKT.',
                'min_activities' => 0,
                'top_contributor_unlock' => false,
                'gradient' => 'linear-gradient(115deg, #0054A6 0%, #0B67C2 55%, #F47920 100%)',
                'pattern_opacity' => '0.10',
            ],
            self::COVER_PKT_BLUEPRINT => [
                'label' => 'Industrial Blueprint',
                'description' => 'Biru industri dalam dengan aksen garis teknis.',
                'min_activities' => 500,
                'top_contributor_unlock' => false,
                'gradient' => 'linear-gradient(125deg, #07192F 0%, #0A3A6B 52%, #0054A6 100%)',
                'pattern_opacity' => '0.14',
            ],
            self::COVER_SUNSET_BONTANG => [
                'label' => 'Senja Bontang',
                'description' => 'Perpaduan biru pesisir dan jingga hangat PKT.',
                'min_activities' => 1000,
                'top_contributor_unlock' => false,
                'gradient' => 'linear-gradient(120deg, #0F2544 0%, #7C2D12 52%, #F47920 100%)',
                'pattern_opacity' => '0.14',
            ],
            self::COVER_EMERALD_HORIZON => [
                'label' => 'Emerald Horizon',
                'description' => 'Hijau zamrud dan teal modern yang tenang.',
                'min_activities' => 2500,
                'top_contributor_unlock' => false,
                'gradient' => 'linear-gradient(120deg, #042F2E 0%, #0F766E 55%, #10B981 100%)',
                'pattern_opacity' => '0.14',
            ],
            self::COVER_MIDNIGHT_CARBON => [
                'label' => 'Midnight Carbon',
                'description' => 'Permukaan gelap obsidian dengan sorotan amber.',
                'min_activities' => 5000,
                'top_contributor_unlock' => false,
                'gradient' => 'linear-gradient(125deg, #090D14 0%, #172133 58%, #3B2412 100%)',
                'pattern_opacity' => '0.16',
            ],
            self::COVER_ROYAL_GOLD => [
                'label' => 'Royal Gold Executive',
                'description' => 'Navy gelap berpadu kilau emas korporat.',
                'min_activities' => 10000,
                'top_contributor_unlock' => true,
                'gradient' => 'linear-gradient(120deg, #0B1426 0%, #1E293B 45%, #B45309 82%, #F59E0B 100%)',
                'pattern_opacity' => '0.16',
            ],
            self::COVER_AURORA_CHAMPION => [
                'label' => 'Aurora Champion',
                'description' => 'Gradasi aurora korporat khusus pencapaian tertinggi & Top Kontributor.',
                'min_activities' => 25000,
                'top_contributor_unlock' => true,
                'gradient' => 'linear-gradient(115deg, #082F49 0%, #0054A6 35%, #6D28D9 68%, #F47920 100%)',
                'pattern_opacity' => '0.18',
            ],
        ];
    }

    /**
     * Daftar preset judul/gelar singkat sesuai unit kerja pengguna beserta syarat pembukaannya.
     *
     * @return list<array{label: string, min_activities: int, top_contributor_unlock: bool}>
     */
    public static function titlePresets(?User $user = null): array
    {
        $scope = $user instanceof User
            ? app(PortalAccessService::class)->resolveUserActivityScope($user)
            : 'receiving';

        if ($scope === 'planning_non_sp') {
            return [
                ['label' => 'Tim Perencanaan Non-SP PKT', 'min_activities' => 0, 'top_contributor_unlock' => false],
                ['label' => 'Fokus Akurasi & Ketepatan OE', 'min_activities' => 0, 'top_contributor_unlock' => false],
                ['label' => 'Penggerak Perencanaan Pengadaan', 'min_activities' => 500, 'top_contributor_unlock' => false],
                ['label' => 'Senior Perencanaan Non-SP', 'min_activities' => 1000, 'top_contributor_unlock' => false],
                ['label' => 'Andalan Evaluasi Stok & PR', 'min_activities' => 2500, 'top_contributor_unlock' => false],
                ['label' => 'Pilar Kinerja Perencanaan', 'min_activities' => 5000, 'top_contributor_unlock' => false],
                ['label' => 'Top Kontributor PP&P', 'min_activities' => 10000, 'top_contributor_unlock' => true],
            ];
        }

        return [
            ['label' => 'Tim Receiving PKT', 'min_activities' => 0, 'top_contributor_unlock' => false],
            ['label' => 'Fokus Akurasi & Ketepatan', 'min_activities' => 0, 'top_contributor_unlock' => false],
            ['label' => 'Penggerak Operasional', 'min_activities' => 500, 'top_contributor_unlock' => false],
            ['label' => 'Senior Receiving', 'min_activities' => 1000, 'top_contributor_unlock' => false],
            ['label' => 'Andalan Penerimaan Material', 'min_activities' => 2500, 'top_contributor_unlock' => false],
            ['label' => 'Pilar Kinerja Receiving', 'min_activities' => 5000, 'top_contributor_unlock' => false],
            ['label' => 'Top Kontributor Receiving', 'min_activities' => 10000, 'top_contributor_unlock' => true],
        ];
    }

    public static function canUseCoverPreset(
        ?User $user,
        string $preset,
        ?int $activityCount = null,
        ?bool $isTopContributor = null,
    ): bool {
        $presets = self::coverPresets();
        if (! array_key_exists($preset, $presets)) {
            return false;
        }

        $meta = $presets[$preset];
        if ($meta['min_activities'] <= 0) {
            return true;
        }

        if (! $user instanceof User) {
            return false;
        }

        if ($user->hasFullExclusiveBadgeAccess()) {
            return true;
        }

        $top = $isTopContributor ?? (app(UserProfileGamificationService::class)->isLastMonthTopContributor((int) $user->getKey()) !== null);
        if ($meta['top_contributor_unlock'] && $top) {
            return true;
        }

        $count = $activityCount ?? (int) (app(UserActivityLogService::class)->getSummaryCounts($user)['total'] ?? 0);

        return $count >= $meta['min_activities'];
    }

    /**
     * @return array<string, string>
     */
    public static function coverSelectOptions(?User $user, bool $unlockAllForEditor = false): array
    {
        $hasFullAccess = $unlockAllForEditor || (bool) $user?->hasFullExclusiveBadgeAccess();
        $activityCount = (! $hasFullAccess && $user) ? (int) (app(UserActivityLogService::class)->getSummaryCounts($user)['total'] ?? 0) : 0;
        $isTop = (! $hasFullAccess && $user) ? (app(UserProfileGamificationService::class)->isLastMonthTopContributor((int) $user->getKey()) !== null) : false;

        $options = [];
        foreach (self::coverPresets() as $key => $meta) {
            $unlocked = $hasFullAccess || self::canUseCoverPreset($user, $key, $activityCount, $isTop);
            if ($unlocked) {
                $options[$key] = $meta['label'];
            } else {
                $req = number_format($meta['min_activities'], 0, ',', '.').' Aktivitas';
                if ($meta['top_contributor_unlock']) {
                    $req .= ' / Top Bulanan';
                }
                $options[$key] = "{$meta['label']} (Terkunci — {$req})";
            }
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public static function allowedCoverPresetKeys(?User $user, bool $unlockAllForEditor = false): array
    {
        $hasFullAccess = $unlockAllForEditor || (bool) $user?->hasFullExclusiveBadgeAccess();
        if ($hasFullAccess) {
            return array_keys(self::coverPresets());
        }

        $activityCount = $user ? (int) (app(UserActivityLogService::class)->getSummaryCounts($user)['total'] ?? 0) : 0;
        $isTop = $user ? (app(UserProfileGamificationService::class)->isLastMonthTopContributor((int) $user->getKey()) !== null) : false;

        $allowed = [];
        foreach (array_keys(self::coverPresets()) as $key) {
            if (self::canUseCoverPreset($user, $key, $activityCount, $isTop)) {
                $allowed[] = $key;
            }
        }

        return $allowed;
    }

    public static function canUseCustomTitle(?User $user, ?int $activityCount = null, ?bool $isTopContributor = null): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if ($user->hasFullExclusiveBadgeAccess()) {
            return true;
        }

        $top = $isTopContributor ?? (app(UserProfileGamificationService::class)->isLastMonthTopContributor((int) $user->getKey()) !== null);
        if ($top) {
            return true;
        }

        $count = $activityCount ?? (int) (app(UserActivityLogService::class)->getSummaryCounts($user)['total'] ?? 0);

        return $count >= self::CUSTOM_TITLE_MIN_ACTIVITIES;
    }

    /**
     * Daftar preset judul/gelar yang boleh dipilih pengguna.
     *
     * @return list<string>
     */
    public static function unlockedTitlePresets(?User $user, ?int $activityCount = null, ?bool $isTopContributor = null): array
    {
        $presets = self::titlePresets($user);
        $fullAccess = (bool) $user?->hasFullExclusiveBadgeAccess();
        if ($fullAccess) {
            return array_values(array_map(static fn (array $item): string => $item['label'], $presets));
        }

        $top = $isTopContributor ?? ($user ? (app(UserProfileGamificationService::class)->isLastMonthTopContributor((int) $user->getKey()) !== null) : false);
        $count = $activityCount ?? ($user ? (int) (app(UserActivityLogService::class)->getSummaryCounts($user)['total'] ?? 0) : 0);

        $unlocked = [];
        foreach ($presets as $item) {
            if ($item['min_activities'] <= 0 || $count >= $item['min_activities'] || ($item['top_contributor_unlock'] && $top)) {
                $unlocked[] = $item['label'];
            }
        }

        return $unlocked;
    }

    public static function sanitizeProfileTitle(?User $user, ?string $rawTitle, bool $allowAnyForEditor = false): ?string
    {
        $clean = trim((string) $rawTitle);
        if ($clean === '') {
            return null;
        }

        $clean = mb_substr($clean, 0, 60);

        if ($allowAnyForEditor || self::canUseCustomTitle($user)) {
            return $clean;
        }

        $allowedPresets = self::unlockedTitlePresets($user);

        return in_array($clean, $allowedPresets, true) ? $clean : null;
    }

    /**
     * Merender HTML cover profil (foto unggahan prioritas dengan poster instan untuk cover animasi,
     * fallback preset cover korporat).
     */
    public static function renderCoverHtml(
        ?string $coverUrl,
        ?string $coverPreset,
        string $alt = 'Foto Sampul',
        ?string $posterUrl = null,
        bool $deferUntilVisible = false,
        bool $staticPosterOnly = false,
    ): string {
        if (filled($coverUrl)) {
            $safeUrl = e($coverUrl);
            $safeAlt = e($alt);

            if (filled($posterUrl) && $staticPosterOnly) {
                $safePoster = e($posterUrl);

                return '<img src="'.$safePoster.'" alt="'.$safeAlt.'" loading="lazy" decoding="async" class="w-full h-full object-cover" />'
                    .'<div class="absolute inset-0 bg-gradient-to-t from-slate-950/60 via-slate-950/15 to-transparent pointer-events-none"></div>';
            }

            if (filled($posterUrl)) {
                $safePoster = e($posterUrl);
                $loadingAttr = $deferUntilVisible ? 'loading="lazy"' : 'fetchpriority="high"';
                $deferAttr = $deferUntilVisible ? '1' : '0';
                $blankPixel = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

                return '<img src="'.$safePoster.'" alt="'.$safeAlt.'" '.$loadingAttr.' decoding="async" class="w-full h-full object-cover" />'
                    .'<img src="'.$blankPixel.'" data-pkt-animated-cover="'.$safeUrl.'" data-pkt-cover-defer="'.$deferAttr.'" alt="" aria-hidden="true" decoding="async" class="pkt-cover-animated-layer absolute inset-0 w-full h-full object-cover opacity-0 transition-opacity duration-300 pointer-events-none" />'
                    .'<div class="absolute inset-0 bg-gradient-to-t from-slate-950/60 via-slate-950/15 to-transparent pointer-events-none"></div>';
            }

            if ($deferUntilVisible) {
                $blankPixel = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

                return '<img src="'.$blankPixel.'" data-pkt-animated-cover="'.$safeUrl.'" data-pkt-cover-defer="1" alt="'.$safeAlt.'" decoding="async" class="pkt-cover-animated-layer w-full h-full object-cover opacity-0 transition-opacity duration-200" />'
                    .'<div class="absolute inset-0 bg-gradient-to-t from-slate-950/60 via-slate-950/15 to-transparent pointer-events-none"></div>';
            }

            return '<img src="'.$safeUrl.'" alt="'.$safeAlt.'" decoding="async" fetchpriority="high" class="w-full h-full object-cover" />'
                .'<div class="absolute inset-0 bg-gradient-to-t from-slate-950/60 via-slate-950/15 to-transparent pointer-events-none"></div>';
        }

        $presets = self::coverPresets();
        $key = ($coverPreset !== null && array_key_exists($coverPreset, $presets))
            ? $coverPreset
            : self::COVER_DEFAULT;
        $meta = $presets[$key];
        $patternUrl = asset('images/pattern/pkt-pattern-white.png');

        return '<div class="w-full h-full" style="background: '.$meta['gradient'].';"></div>'
            .'<div class="pointer-events-none absolute inset-0" style="background-image: url(\''.e($patternUrl).'\'); background-size: 240px auto; background-repeat: repeat; opacity: '.$meta['pattern_opacity'].';"></div>'
            .'<div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_85%_20%,rgba(255,255,255,0.16),transparent_48%)]"></div>'
            .'<div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950/40 via-transparent to-transparent"></div>';
    }
}
