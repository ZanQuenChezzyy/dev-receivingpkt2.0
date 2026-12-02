<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\UserProfileGamificationService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use UnitEnum;

class MemberDirectory extends Page
{
    protected static ?string $slug = 'daftar-anggota';

    protected static string|UnitEnum|null $navigationGroup = 'Kelola Pengguna';

    protected static ?int $navigationSort = 100;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::UserGroup;

    protected string $view = 'filament.pages.member-directory';

    protected Width|string|null $maxWidth = Width::Full;

    public string $search = '';

    public string $roleFilter = 'all';

    public string $sortBy = 'online';

    public bool $onlyOnline = false;

    public int $page = 1;

    public int $perPage = 12;

    public static function canAccess(): bool
    {
        return filament()->auth()->check();
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Kelola Pengguna');
    }

    public static function getNavigationLabel(): string
    {
        return __('Daftar Pengguna');
    }

    public function getTitle(): string|Htmlable
    {
        return __('Daftar Pengguna');
    }

    public function getHeading(): string|Htmlable
    {
        return '';
    }

    public function setRoleFilter(string $role): void
    {
        $this->roleFilter = $role;
        $this->page = 1;
        unset($this->filteredMembers);
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
        unset($this->filteredMembers);
    }

    public function updatedSortBy(): void
    {
        $this->page = 1;
        unset($this->filteredMembers);
    }

    public function toggleOnlyOnline(): void
    {
        $this->onlyOnline = ! $this->onlyOnline;
        $this->page = 1;
        unset($this->filteredMembers);
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->roleFilter = 'all';
        $this->sortBy = 'online';
        $this->onlyOnline = false;
        $this->page = 1;
        unset($this->filteredMembers);
    }

    public function previousPage(): void
    {
        if ($this->page > 1) {
            $this->page--;
            unset($this->filteredMembers);
        }
    }

    public function nextPage(): void
    {
        $lastPage = (int) ($this->filteredMembers['last_page'] ?? 1);
        if ($this->page < $lastPage) {
            $this->page++;
            unset($this->filteredMembers);
        }
    }

    /**
     * Seluruh pengguna aktif beserta metrik ringkas (batch query tanpa N+1).
     *
     * @return list<array{
     *     user: User,
     *     id: int,
     *     name: string,
     *     npk: string,
     *     email: string,
     *     profile_title: ?string,
     *     roles: list<string>,
     *     primary_role: string,
     *     badge_style: string,
     *     unlocked_badge_count: int,
     *     total_badge_count: int,
     *     today_activity_count: int,
     *     activity_count: int,
     *     appreciation_count: int,
     *     is_online: bool,
     *     is_self: bool,
     *     avatar_url: string,
     *     cover_url: ?string,
     *     cover_poster_url: ?string,
     *     cover_preset: ?string,
     *     profile_url: string,
     *     haystack: string
     * }>
     */
    #[Computed]
    public function allMembers(): array
    {
        $gamification = app(UserProfileGamificationService::class);
        $todayTotals = $gamification->getTodayActivityTotalsByUser();
        $activityTotals = $gamification->getAllTimeActivityTotalsByUser();
        $appreciationTotals = $gamification->getAppreciationTotalsByUser();
        $currentUserId = (int) (filament()->auth()->id() ?? 0);
        $totalBadgeCount = count(User::exclusiveAnimatedBadgeOptions());

        $query = User::query()->with('roles');
        if (Schema::hasColumn('users', 'is_active')) {
            $query->where('is_active', true);
        }

        $users = $query->orderBy('name')->get();
        $members = [];

        foreach ($users as $member) {
            $uid = (int) $member->getKey();
            $roleNames = $member->roles->pluck('name')->filter()->map(static fn ($r): string => (string) $r)->values()->all();
            $primaryRole = $roleNames[0] ?? 'Pengguna';
            $todayActivityCount = (int) ($todayTotals[$uid] ?? 0);
            $activityCount = (int) ($activityTotals[$uid] ?? 0);

            $profileTitle = filled($member->profile_title) ? trim((string) $member->profile_title) : null;
            $avatarUrl = $member->getFilamentAvatarUrl()
                ?? 'https://ui-avatars.com/api/?name='.urlencode((string) $member->name).'&color=FFFFFF&background=F47920';

            $members[] = [
                'user' => $member,
                'id' => $uid,
                'name' => (string) $member->name,
                'npk' => trim((string) ($member->npk ?? '')),
                'email' => (string) $member->email,
                'profile_title' => $profileTitle,
                'roles' => $roleNames,
                'primary_role' => $primaryRole,
                'badge_style' => $member->resolvedDeveloperBadgeStyle(),
                'unlocked_badge_count' => count($member->unlockedExclusiveBadges()),
                'total_badge_count' => $totalBadgeCount,
                'today_activity_count' => $todayActivityCount,
                'activity_count' => $activityCount,
                'appreciation_count' => (int) ($appreciationTotals[$uid] ?? 0),
                'is_online' => $member->isOnline(),
                'is_self' => $currentUserId > 0 && $currentUserId === $uid,
                'avatar_url' => $avatarUrl,
                'cover_url' => $member->getCoverPhotoUrl(),
                'cover_poster_url' => $member->getCoverPosterUrl(),
                'cover_preset' => is_string($member->cover_preset ?? null) ? $member->cover_preset : null,
                'profile_url' => MemberProfile::getUrl(['user' => $uid]),
                'haystack' => Str::lower(implode(' ', array_filter([
                    $member->name,
                    $member->npk,
                    $member->email,
                    $profileTitle,
                    implode(' ', $roleNames),
                ]))),
            ];
        }

        return $members;
    }

    /**
     * Daftar opsi role beserta jumlah pengguna aktifnya.
     *
     * @return array<string, int>
     */
    #[Computed]
    public function roleCounts(): array
    {
        $counts = [];
        foreach ($this->allMembers as $entry) {
            foreach ($entry['roles'] as $role) {
                $counts[$role] = ($counts[$role] ?? 0) + 1;
            }
        }

        arsort($counts);

        return $counts;
    }

    /**
     * @return array{
     *     total: int,
     *     online: int
     * }
     */
    #[Computed]
    public function directoryStats(): array
    {
        $online = 0;
        foreach ($this->allMembers as $entry) {
            if ($entry['is_online']) {
                $online++;
            }
        }

        return [
            'total' => count($this->allMembers),
            'online' => $online,
        ];
    }

    /**
     * @return array{
     *     items: list<array<string, mixed>>,
     *     total_matched: int,
     *     current_page: int,
     *     last_page: int,
     *     from: int,
     *     to: int,
     *     has_prev: bool,
     *     has_next: bool
     * }
     */
    #[Computed]
    public function filteredMembers(): array
    {
        $list = $this->allMembers;

        if ($this->onlyOnline) {
            $list = array_values(array_filter($list, static fn (array $row): bool => $row['is_online']));
        }

        if ($this->roleFilter !== 'all') {
            $targetRole = $this->roleFilter;
            $list = array_values(array_filter(
                $list,
                static fn (array $row): bool => in_array($targetRole, $row['roles'], true),
            ));
        }

        $cleanSearch = Str::lower(trim($this->search));
        if ($cleanSearch !== '') {
            $terms = array_values(array_filter(explode(' ', preg_replace('/\s+/u', ' ', $cleanSearch) ?? $cleanSearch)));
            $list = array_values(array_filter($list, static function (array $row) use ($terms): bool {
                foreach ($terms as $term) {
                    if (! str_contains($row['haystack'], $term)) {
                        return false;
                    }
                }

                return true;
            }));
        }

        $sortBy = $this->sortBy;
        usort($list, static function (array $a, array $b) use ($sortBy): int {
            return match ($sortBy) {
                'today' => ($b['today_activity_count'] <=> $a['today_activity_count'])
                    ?: ($b['activity_count'] <=> $a['activity_count'])
                    ?: strcasecmp($a['name'], $b['name']),
                'activity' => ($b['activity_count'] <=> $a['activity_count'])
                    ?: ($b['today_activity_count'] <=> $a['today_activity_count'])
                    ?: strcasecmp($a['name'], $b['name']),
                'badges' => ($b['unlocked_badge_count'] <=> $a['unlocked_badge_count'])
                    ?: ($b['activity_count'] <=> $a['activity_count'])
                    ?: strcasecmp($a['name'], $b['name']),
                'name' => strcasecmp($a['name'], $b['name']),
                default => ($b['is_online'] <=> $a['is_online'])
                    ?: ($b['today_activity_count'] <=> $a['today_activity_count'])
                    ?: ($b['activity_count'] <=> $a['activity_count'])
                    ?: strcasecmp($a['name'], $b['name']),
            };
        });

        $totalMatched = count($list);
        $perPage = max(1, $this->perPage);
        $lastPage = max(1, (int) ceil($totalMatched / $perPage));
        $currentPage = min(max(1, $this->page), $lastPage);
        $offset = ($currentPage - 1) * $perPage;
        $pageItems = array_slice($list, $offset, $perPage);

        return [
            'items' => $pageItems,
            'total_matched' => $totalMatched,
            'current_page' => $currentPage,
            'last_page' => $lastPage,
            'from' => $totalMatched > 0 ? $offset + 1 : 0,
            'to' => $totalMatched > 0 ? $offset + count($pageItems) : 0,
            'has_prev' => $currentPage > 1,
            'has_next' => $currentPage < $lastPage,
        ];
    }
}
