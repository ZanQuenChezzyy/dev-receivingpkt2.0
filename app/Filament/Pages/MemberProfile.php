<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\BadgeMilestoneService;
use App\Services\PortalAccessService;
use App\Services\UserActivityLogService;
use App\Services\UserProfileGamificationService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Computed;

class MemberProfile extends Page
{
    protected static ?string $slug = 'member-profile';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.member-profile';

    protected Width|string|null $maxWidth = Width::FiveExtraLarge;

    public int $profileUserId;

    public string $category = UserActivityLogService::CATEGORY_ALL;

    public string $search = '';

    public int $limit = 25;

    public static function getRoutePath(Panel $panel): string
    {
        return '/'.static::getSlug($panel).'/{user}';
    }

    public function mount(int|string $user): void
    {
        $resolved = User::query()->with('roles')->findOrFail($user);
        $this->profileUserId = (int) $resolved->getKey();
    }

    public function getTitle(): string|Htmlable
    {
        return __('Profil Pengguna');
    }

    public function getHeading(): string|Htmlable
    {
        return '';
    }

    public function setCategory(string $category): void
    {
        if (array_key_exists($category, $this->categoryOptions)) {
            $this->category = $category;
            $this->limit = 25;
            unset($this->activityFeed);
        }
    }

    public function updatedSearch(): void
    {
        $this->limit = 25;
        unset($this->activityFeed);
    }

    public function loadMore(): void
    {
        $this->limit += 25;
        unset($this->activityFeed);
    }

    public function appreciateMember(): void
    {
        /** @var ?User $viewer */
        $viewer = filament()->auth()->user();
        if (! $viewer instanceof User) {
            return;
        }

        $target = $this->profileUser;
        $result = app(UserProfileGamificationService::class)->giveAppreciation($viewer, $target);
        unset($this->appreciationSummary);

        if ($result['ok']) {
            Notification::make()
                ->title('Apresiasi terkirim')
                ->body("Terima kasih! Apresiasi Anda untuk {$target->name} telah dicatat.")
                ->success()
                ->send();

            return;
        }

        $message = match ($result['reason']) {
            'self_appreciation' => 'Anda tidak dapat memberikan apresiasi ke profil sendiri.',
            'already_today' => "Anda sudah memberikan apresiasi untuk {$target->name} hari ini.",
            default => 'Apresiasi belum dapat diproses saat ini.',
        };

        Notification::make()
            ->title('Info Apresiasi')
            ->body($message)
            ->warning()
            ->send();
    }

    #[Computed]
    public function profileUser(): User
    {
        return User::query()->with('roles')->findOrFail($this->profileUserId);
    }

    #[Computed]
    public function activityScope(): string
    {
        return app(PortalAccessService::class)->resolveUserActivityScope($this->profileUser);
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function summaryCounts(): array
    {
        return app(UserActivityLogService::class)->getSummaryCounts($this->profileUser, $this->activityScope);
    }

    /**
     * @return list<array{label: string, value: int, subtitle: string, label_class: string}>
     */
    #[Computed]
    public function summaryCards(): array
    {
        return app(UserActivityLogService::class)->summaryCardsForUser($this->profileUser, $this->activityScope);
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function badgeProgress(): array
    {
        return app(BadgeMilestoneService::class)->getProgress(
            $this->profileUser,
            doCountOverride: (int) ($this->summaryCounts['total'] ?? 0),
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function monthlyStanding(): array
    {
        return app(UserProfileGamificationService::class)->getUserMonthlyStanding($this->profileUser);
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function activityHeatmap(): array
    {
        return app(UserProfileGamificationService::class)->getActivityHeatmap($this->profileUser, 90, $this->activityScope);
    }

    /**
     * @return array{
     *     total: int,
     *     has_appreciated_today: bool,
     *     can_appreciate: bool,
     *     recent_senders: list<array{id: int, name: string, date_label: string}>
     * }
     */
    #[Computed]
    public function appreciationSummary(): array
    {
        /** @var ?User $viewer */
        $viewer = filament()->auth()->user();

        return app(UserProfileGamificationService::class)->getAppreciationSummary($this->profileUser, $viewer);
    }

    /**
     * @return array{
     *     items: list<array<string, mixed>>,
     *     has_more: bool,
     *     total_fetched: int
     * }
     */
    #[Computed]
    public function activityFeed(): array
    {
        return app(UserActivityLogService::class)->getActivities(
            user: $this->profileUser,
            category: $this->category,
            search: $this->search,
            limit: $this->limit,
            scope: $this->activityScope,
        );
    }

    /**
     * @return array<string, string>
     */
    #[Computed]
    public function categoryOptions(): array
    {
        return UserActivityLogService::categoriesForScope($this->activityScope);
    }
}
