<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Pages\MemberProfile;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\UserProfileGamificationService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected string $view = 'filament.resources.users.pages.list-users';

    protected Width|string|null $maxWidth = Width::Full;

    public string $viewMode = 'cards';

    public string $directorySearch = '';

    public string $roleFilter = 'all';

    public string $statusFilter = 'active';

    public string $sortBy = 'online';

    public bool $onlyOnline = false;

    public int $directoryPage = 1;

    public int $perPage = 12;

    public function getTitle(): string|Htmlable
    {
        return __('Daftar Pengguna');
    }

    public function getHeading(): string|Htmlable
    {
        return '';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('user.create_user'))
                ->icon(Heroicon::UserPlus),
        ];
    }

    public function setViewMode(string $mode): void
    {
        if ($mode === 'table' && $this->canManageUsers) {
            $this->viewMode = 'table';

            return;
        }

        $this->viewMode = 'cards';
    }

    public function setStatusFilter(string $status): void
    {
        if (! $this->canManageUsers) {
            $this->statusFilter = 'active';

            return;
        }

        if (in_array($status, ['active', 'all', 'inactive'], true)) {
            $this->statusFilter = $status;
            $this->directoryPage = 1;
            unset($this->filteredMembers, $this->roleCounts);
        }
    }

    public function setRoleFilter(string $role): void
    {
        $this->roleFilter = $role;
        $this->directoryPage = 1;
        unset($this->filteredMembers);
    }

    public function updatedDirectorySearch(): void
    {
        $this->directoryPage = 1;
        unset($this->filteredMembers);
    }

    public function updatedSortBy(): void
    {
        $this->directoryPage = 1;
        unset($this->filteredMembers);
    }

    public function updatedStatusFilter(): void
    {
        if (! $this->canManageUsers) {
            $this->statusFilter = 'active';
        }

        $this->directoryPage = 1;
        unset($this->filteredMembers, $this->roleCounts);
    }

    public function toggleOnlyOnline(): void
    {
        $this->onlyOnline = ! $this->onlyOnline;
        $this->directoryPage = 1;
        unset($this->filteredMembers);
    }

    public function resetDirectoryFilters(): void
    {
        $this->directorySearch = '';
        $this->roleFilter = 'all';
        $this->statusFilter = 'active';
        $this->sortBy = 'online';
        $this->onlyOnline = false;
        $this->directoryPage = 1;
        unset($this->filteredMembers, $this->roleCounts);
    }

    public function previousDirectoryPage(): void
    {
        if ($this->directoryPage > 1) {
            $this->directoryPage--;
            unset($this->filteredMembers);
        }
    }

    public function nextDirectoryPage(): void
    {
        $lastPage = (int) ($this->filteredMembers['last_page'] ?? 1);
        if ($this->directoryPage < $lastPage) {
            $this->directoryPage++;
            unset($this->filteredMembers);
        }
    }

    #[Computed]
    public function canManageUsers(): bool
    {
        return UserResource::canManageUsers();
    }

    #[Computed]
    public function canCreateUser(): bool
    {
        return UserResource::canCreate();
    }

    #[Computed]
    public function resolvedViewMode(): string
    {
        return ($this->viewMode === 'table' && $this->canManageUsers) ? 'table' : 'cards';
    }

    /**
     * Seluruh pengguna yang boleh dilihat beserta metrik ringkas (batch query tanpa N+1).
     * Pengguna biasa hanya melihat akun aktif; pengelola dapat menyaring akun aktif & nonaktif.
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
     *     is_active: bool,
     *     is_online: bool,
     *     is_self: bool,
     *     can_edit: bool,
     *     edit_url: ?string,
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
        $canManage = $this->canManageUsers;

        $query = User::query()->with('roles');
        if (! $canManage && Schema::hasColumn('users', 'is_active')) {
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
            $canEdit = $canManage && UserResource::canEdit($member);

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
                'is_active' => (bool) ($member->is_active ?? true),
                'is_online' => $member->isOnline(),
                'is_self' => $currentUserId > 0 && $currentUserId === $uid,
                'can_edit' => $canEdit,
                'edit_url' => $canEdit ? UserResource::getUrl('edit', ['record' => $member]) : null,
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
     * Daftar opsi role beserta jumlah pengguna pada filter status saat ini.
     *
     * @return array<string, int>
     */
    #[Computed]
    public function roleCounts(): array
    {
        $counts = [];
        foreach ($this->statusScopedMembers() as $entry) {
            foreach ($entry['roles'] as $role) {
                $counts[$role] = ($counts[$role] ?? 0) + 1;
            }
        }

        arsort($counts);

        return $counts;
    }

    /**
     * @return array{
     *     total_active: int,
     *     total_inactive: int,
     *     online: int,
     *     scoped_total: int
     * }
     */
    #[Computed]
    public function directoryStats(): array
    {
        $active = 0;
        $inactive = 0;
        $online = 0;

        foreach ($this->allMembers as $entry) {
            if ($entry['is_active']) {
                $active++;
                if ($entry['is_online']) {
                    $online++;
                }
            } else {
                $inactive++;
            }
        }

        return [
            'total_active' => $active,
            'total_inactive' => $inactive,
            'online' => $online,
            'scoped_total' => count($this->statusScopedMembers()),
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
        $list = $this->statusScopedMembers();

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

        $cleanSearch = Str::lower(trim($this->directorySearch));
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
        $currentPage = min(max(1, $this->directoryPage), $lastPage);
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

    /**
     * @return list<array<string, mixed>>
     */
    protected function statusScopedMembers(): array
    {
        $effectiveStatus = $this->canManageUsers ? $this->statusFilter : 'active';

        return match ($effectiveStatus) {
            'all' => $this->allMembers,
            'inactive' => array_values(array_filter($this->allMembers, static fn (array $row): bool => ! $row['is_active'])),
            default => array_values(array_filter($this->allMembers, static fn (array $row): bool => $row['is_active'])),
        };
    }
}
