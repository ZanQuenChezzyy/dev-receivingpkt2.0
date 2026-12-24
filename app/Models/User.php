<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\PortalAccessService;
use App\Services\ProfileCoverOptimizer;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'avatar_url', 'cover_photo_url', 'cover_preset', 'profile_title', 'npk', 'requesting_unit_id', 'is_active', 'left_rail_shortcuts', 'executive_dashboard_config', 'developer_badge_style', 'has_exclusive_badge', 'unlocked_exclusive_badges', 'badge_milestone_notified', 'mokondo_coins_spent'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAvatar
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    public const DEVELOPER_BADGE_FLAME = 'flame';

    public const DEVELOPER_BADGE_ELECTRIC = 'electric';

    public const DEVELOPER_BADGE_PKT_COMBO = 'pkt_combo';

    public const DEVELOPER_BADGE_OBSIDIAN_GOLD = 'obsidian_gold';

    public const DEVELOPER_BADGE_ARCTIC_PLATINUM = 'arctic_platinum';

    public const DEVELOPER_BADGE_EMERALD_SOVEREIGN = 'emerald_sovereign';

    public const DEVELOPER_BADGE_CRIMSON_ECLIPSE = 'crimson_eclipse';

    public const DEVELOPER_BADGE_AMETHYST_CROWN = 'amethyst_crown';

    public const DEVELOPER_BADGE_ROSE_TITANIUM = 'rose_titanium';

    public const DEVELOPER_BADGE_NONE = 'none';

    public const CLASSIC_BADGE_BLUE = 'classic_blue';

    public const CLASSIC_BADGE_EMERALD = 'classic_emerald';

    public const CLASSIC_BADGE_VIOLET = 'classic_violet';

    public const CLASSIC_BADGE_ROSE = 'classic_rose';

    public const CLASSIC_BADGE_SLATE = 'classic_slate';

    /**
     * Daftar role yang berhak memakai & mengatur animasi badge eksklusif.
     *
     * @var list<string>
     */
    public const ANIMATED_BADGE_ROLES = [
        'Developer',
        'AVP Receiving',
    ];

    /**
     * Pilihan gaya animasi badge eksklusif (6 Eksklusif + 3 Tier Tertinggi).
     *
     * @return array<string, string>
     */
    public static function exclusiveAnimatedBadgeOptions(): array
    {
        return [
            ...self::standardExclusiveBadgeOptions(),
            ...self::mythicBadgeOptions(),
        ];
    }

    /**
     * Pilihan badge Eksklusif (terbuka di Misi 1.000 & 5.000 atau hak eksklusif Developer).
     *
     * @return array<string, string>
     */
    public static function standardExclusiveBadgeOptions(): array
    {
        return [
            self::DEVELOPER_BADGE_ELECTRIC => 'Sparkling Lightning',
            self::DEVELOPER_BADGE_FLAME => 'Blazing Ember',
            self::DEVELOPER_BADGE_OBSIDIAN_GOLD => 'Royal Obsidian',
            self::DEVELOPER_BADGE_ARCTIC_PLATINUM => 'Arctic Platinum',
            self::DEVELOPER_BADGE_AMETHYST_CROWN => 'Amethyst Crown',
            self::DEVELOPER_BADGE_ROSE_TITANIUM => 'Rose Titanium',
        ];
    }

    /**
     * Pilihan badge Tier Tertinggi — tepat 3 badge tertinggi (terbuka di Misi 50.000 atau hak eksklusif Developer).
     *
     * @return array<string, string>
     */
    public static function mythicBadgeOptions(): array
    {
        return [
            self::DEVELOPER_BADGE_PKT_COMBO => 'Solar Aurora',
            self::DEVELOPER_BADGE_EMERALD_SOVEREIGN => 'Emerald Sovereign',
            self::DEVELOPER_BADGE_CRIMSON_ECLIPSE => 'Crimson Eclipse',
        ];
    }

    public static function isMythicBadgeStyle(string $style): bool
    {
        return array_key_exists($style, self::mythicBadgeOptions());
    }

    public static function isStandardExclusiveBadgeStyle(string $style): bool
    {
        return array_key_exists($style, self::standardExclusiveBadgeOptions());
    }

    /**
     * Pilihan gaya Classic Clean yang dapat dikustomisasi oleh seluruh pengguna.
     *
     * @return array<string, string>
     */
    public static function classicCleanBadgeOptions(): array
    {
        return [
            self::DEVELOPER_BADGE_NONE => 'Classic Amber',
            self::CLASSIC_BADGE_BLUE => 'Classic Cobalt',
            self::CLASSIC_BADGE_EMERALD => 'Classic Emerald',
            self::CLASSIC_BADGE_VIOLET => 'Classic Violet',
            self::CLASSIC_BADGE_ROSE => 'Classic Rose',
            self::CLASSIC_BADGE_SLATE => 'Classic Slate',
        ];
    }

    /**
     * Seluruh pilihan gaya badge (eksklusif + Classic Clean).
     *
     * @return array<string, string>
     */
    public static function developerBadgeOptions(): array
    {
        return [
            ...self::exclusiveAnimatedBadgeOptions(),
            ...self::classicCleanBadgeOptions(),
        ];
    }

    /**
     * Memeriksa apakah sebuah gaya badge termasuk kategori animasi eksklusif.
     */
    public static function isExclusiveBadgeStyle(string $style): bool
    {
        return array_key_exists($style, self::exclusiveAnimatedBadgeOptions());
    }

    /**
     * Memeriksa apakah pengguna memiliki hak eksklusif penuh (tanpa perlu menyelesaikan misi DO).
     * - Role Developer selalu memiliki hak eksklusif penuh.
     * - Jika kolom has_exclusive_badge diatur secara eksplisit oleh Developer (true/false), nilai tersebut yang berlaku.
     * - Jika masih null, mengikuti daftar role bawaan (ANIMATED_BADGE_ROLES).
     */
    public function hasFullExclusiveBadgeAccess(): bool
    {
        try {
            if ($this->hasRole('Developer')) {
                return true;
            }

            if (array_key_exists('has_exclusive_badge', $this->attributes) && $this->attributes['has_exclusive_badge'] !== null) {
                return (bool) $this->has_exclusive_badge;
            }

            return $this->hasAnyRole(self::ANIMATED_BADGE_ROLES);
        } catch (\Throwable) {
            return (bool) ($this->attributes['has_exclusive_badge'] ?? false);
        }
    }

    /**
     * Alias kompatibilitas untuk pemeriksaan hak eksklusif penuh dari Developer/role khusus.
     */
    public function canCustomizeAnimatedBadge(): bool
    {
        return $this->hasFullExclusiveBadgeAccess();
    }

    /**
     * Daftar badge eksklusif yang sudah diklaim pengguna melalui hadiah misi DO.
     *
     * @return list<string>
     */
    public function claimedExclusiveBadges(): array
    {
        $raw = $this->unlocked_exclusive_badges;
        if (! is_array($raw)) {
            return [];
        }

        $validKeys = array_keys(self::exclusiveAnimatedBadgeOptions());

        return array_values(array_unique(array_filter(
            array_map('strval', $raw),
            fn (string $key): bool => in_array($key, $validKeys, true)
        )));
    }

    /**
     * Seluruh badge eksklusif yang berhak dipakai pengguna (baik via hak Developer maupun hasil klaim misi DO).
     *
     * @return list<string>
     */
    public function unlockedExclusiveBadges(): array
    {
        if ($this->hasFullExclusiveBadgeAccess()) {
            return array_keys(self::exclusiveAnimatedBadgeOptions());
        }

        return $this->claimedExclusiveBadges();
    }

    /**
     * Memeriksa apakah sebuah gaya badge (Classic Clean atau Eksklusif tertentu) boleh dipakai pengguna ini.
     */
    public function canUseBadgeStyle(string $style): bool
    {
        if (! array_key_exists($style, self::developerBadgeOptions())) {
            return false;
        }

        if (! self::isExclusiveBadgeStyle($style)) {
            return true;
        }

        if ($this->hasFullExclusiveBadgeAccess()) {
            return true;
        }

        return in_array($style, $this->claimedExclusiveBadges(), true);
    }

    /**
     * Daftar opsi gaya badge yang boleh dipilih & disimpan oleh pengguna ini.
     *
     * @return array<string, string>
     */
    public function allowedBadgeOptions(): array
    {
        $options = self::classicCleanBadgeOptions();

        foreach (self::exclusiveAnimatedBadgeOptions() as $key => $label) {
            if ($this->canUseBadgeStyle($key)) {
                $options[$key] = $label;
            }
        }

        return $options;
    }

    /**
     * Mengembalikan nama role prioritas yang memakai animasi badge untuk pengguna ini.
     */
    public function primaryAnimatedBadgeRole(): ?string
    {
        try {
            foreach (self::ANIMATED_BADGE_ROLES as $roleName) {
                if ($this->hasRole($roleName)) {
                    return $roleName;
                }
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /**
     * Mengembalikan gaya badge aktif milik pengguna (mendukung Classic Clean untuk semua user,
     * badge eksklusif hasil klaim misi DO, serta hak eksklusif penuh dari Developer).
     */
    public function resolvedDeveloperBadgeStyle(): string
    {
        $style = trim((string) ($this->developer_badge_style ?? ''));

        if ($style !== '' && $this->canUseBadgeStyle($style)) {
            return $style;
        }

        if ($this->hasFullExclusiveBadgeAccess()) {
            return self::DEVELOPER_BADGE_ELECTRIC;
        }

        return self::DEVELOPER_BADGE_NONE;
    }

    public function isDeveloperBadgeAnimated(): bool
    {
        return self::isExclusiveBadgeStyle($this->resolvedDeveloperBadgeStyle());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'executive_dashboard_config' => 'array',
            'is_active' => 'boolean',
            'has_exclusive_badge' => 'boolean',
            'unlocked_exclusive_badges' => 'array',
            'badge_milestone_notified' => 'array',
            'mokondo_coins_spent' => 'integer',
            'left_rail_shortcuts' => 'array',
        ];
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->avatar_url ? Storage::url($this->avatar_url) : null;
    }

    public function getCoverPhotoUrl(): ?string
    {
        return $this->cover_photo_url ? Storage::url($this->cover_photo_url) : null;
    }

    public function getCoverPosterUrl(): ?string
    {
        return $this->cover_photo_url
            ? ProfileCoverOptimizer::resolvePosterUrl($this->cover_photo_url)
            : null;
    }

    public function isOnline(int $minutes = 5): bool
    {
        if (auth()->check() && auth()->id() === $this->id) {
            return true;
        }

        if (Cache::get('user-is-online-'.$this->id, false)) {
            return true;
        }

        if (config('session.driver') === 'database') {
            try {
                $onlineUserIds = Cache::remember('online_user_ids', 30, function () use ($minutes) {
                    return DB::table('sessions')
                        ->whereNotNull('user_id')
                        ->where('last_activity', '>=', now()->subMinutes($minutes)->timestamp)
                        ->pluck('user_id')
                        ->map(fn ($id): int => (int) $id)
                        ->toArray();
                });

                return in_array((int) $this->id, $onlineUserIds, true);
            } catch (\Throwable) {
                return false;
            }
        }

        return false;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return app(PortalAccessService::class)->canAccessPanel($this, $panel->getId());
    }

    public function requestingUnit(): BelongsTo
    {
        return $this->belongsTo(RequestingUnit::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function invoicingReceipts(): HasMany
    {
        return $this->hasMany(InvoicingReceipt::class, 'pic_id');
    }

    public function picMaterialAssignments(): BelongsToMany
    {
        return $this->belongsToMany(PicMaterialAssignment::class, 'pic_material_assignment_user');
    }

    public function assignedPicMaterialAssignments(): HasMany
    {
        return $this->hasMany(PicMaterialAssignment::class, 'user_id');
    }

    public function receivedAppreciations(): HasMany
    {
        return $this->hasMany(UserAppreciation::class, 'to_user_id');
    }

    public function sentAppreciations(): HasMany
    {
        return $this->hasMany(UserAppreciation::class, 'from_user_id');
    }

    public function chatKey(): HasOne
    {
        return $this->hasOne(UserChatKey::class);
    }
}
