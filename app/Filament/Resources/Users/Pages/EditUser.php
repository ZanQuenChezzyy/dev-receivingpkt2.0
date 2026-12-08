<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Pages\MemberProfile;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\PortalAccessService;
use App\Services\ProfileCoverOptimizer;
use App\Services\UserBadgeRenderer;
use App\Services\UserImpersonationService;
use App\Support\ProfileRewardCatalog;
use App\Support\UserProfileFormSupport;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema as DatabaseSchema;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected Width|string|null $maxWidth = Width::FiveExtraLarge;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('impersonate')
                ->label('Masuk sebagai Pengguna')
                ->icon(Heroicon::OutlinedArrowRightEndOnRectangle)
                ->color('warning')
                ->visible(fn (): bool => $this->record instanceof User && UserImpersonationService::canImpersonate(Auth::user(), $this->record))
                ->requiresConfirmation()
                ->modalHeading(fn (): string => 'Masuk sebagai '.$this->record->name.'?')
                ->modalDescription(fn (): string => 'Anda akan masuk ke sistem menggunakan akun '.$this->record->name.' ('.$this->record->email.'). Anda dapat kembali ke akun Developer kapan saja melalui bilah mode impersonate.')
                ->modalSubmitActionLabel('Ya, Masuk ke Akun')
                ->action(function () {
                    /** @var ?User $impersonator */
                    $impersonator = Auth::user();
                    /** @var User $target */
                    $target = $this->record;

                    if (! $impersonator instanceof User || ! app(UserImpersonationService::class)->start($impersonator, $target, UserResource::getUrl('edit', ['record' => $target]))) {
                        Notification::make()
                            ->title('Tidak dapat masuk sebagai pengguna ini')
                            ->danger()
                            ->send();

                        return null;
                    }

                    Notification::make()
                        ->title('Mode Impersonate Aktif')
                        ->body("Anda sekarang masuk sebagai {$target->name}.")
                        ->warning()
                        ->send();

                    return redirect()->to(app(PortalAccessService::class)->resolveImpersonationLandingUrl($target));
                }),
            Action::make('view_public_profile')
                ->label('Lihat Profil & Aktivitas')
                ->icon(Heroicon::OutlinedUserCircle)
                ->color('gray')
                ->url(fn (): string => MemberProfile::getUrl(['user' => $this->record->getKey()])),
            ViewAction::make(),
            DeleteAction::make()
                ->label(__('user.delete_user'))
                ->icon(Heroicon::Trash)
                ->visible(fn (): bool => $this->record->id !== Auth::id()),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var User $user */
        $user = $this->record;
        $data['developer_badge_style'] = $user->resolvedDeveloperBadgeStyle();
        $data['cover_preset'] = $user->cover_preset ?: ProfileRewardCatalog::COVER_DEFAULT;
        $data['unlocked_exclusive_badges'] = $user->claimedExclusiveBadges();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var User $user */
        $user = $this->record;
        $isEditorDeveloper = (bool) Auth::user()?->hasRole('Developer');
        $previousStyle = $user->resolvedDeveloperBadgeStyle();
        $chosen = (string) ($data['developer_badge_style'] ?? User::DEVELOPER_BADGE_NONE);

        if ($isEditorDeveloper) {
            $validExclusiveKeys = array_keys(User::exclusiveAnimatedBadgeOptions());
            $submittedUnlocked = array_key_exists('unlocked_exclusive_badges', $data) && is_array($data['unlocked_exclusive_badges'])
                ? array_values(array_unique(array_filter(
                    array_map('strval', $data['unlocked_exclusive_badges']),
                    static fn (string $k): bool => in_array($k, $validExclusiveKeys, true)
                )))
                : $user->claimedExclusiveBadges();

            $willHaveFullAccess = $user->hasRole('Developer')
                || (bool) ($data['has_exclusive_badge'] ?? $user->hasFullExclusiveBadgeAccess());

            if (! $willHaveFullAccess) {
                if (User::isExclusiveBadgeStyle($chosen)) {
                    if ($chosen !== $previousStyle && ! in_array($chosen, $submittedUnlocked, true)) {
                        // Developer secara eksplisit memilih gaya baru pada kartu Radio -> otomatis buka badge tersebut
                        $submittedUnlocked[] = $chosen;
                    } elseif (! in_array($chosen, $submittedUnlocked, true)) {
                        // Developer mencabut badge yang sebelumnya aktif dari daftar koleksi -> fallback ke badge tersisa atau Classic Amber
                        $data['developer_badge_style'] = $submittedUnlocked[0] ?? User::DEVELOPER_BADGE_NONE;
                    }
                }

                $data['unlocked_exclusive_badges'] = array_values(array_unique($submittedUnlocked));
            }
        } elseif (! $user->canUseBadgeStyle($chosen)) {
            $data['developer_badge_style'] = User::DEVELOPER_BADGE_NONE;
        }

        if (! DatabaseSchema::hasColumn('users', 'cover_preset')) {
            unset($data['cover_preset']);
        } elseif (! $isEditorDeveloper) {
            $chosenCover = (string) ($data['cover_preset'] ?? ProfileRewardCatalog::COVER_DEFAULT);
            if (! ProfileRewardCatalog::canUseCoverPreset($user, $chosenCover)) {
                $data['cover_preset'] = $user->cover_preset ?: ProfileRewardCatalog::COVER_DEFAULT;
            }
        }

        if (! DatabaseSchema::hasColumn('users', 'profile_title')) {
            unset($data['profile_title']);
        } elseif (array_key_exists('profile_title', $data)) {
            $data['profile_title'] = ProfileRewardCatalog::sanitizeProfileTitle(
                $user,
                is_string($data['profile_title']) ? $data['profile_title'] : null,
                allowAnyForEditor: $isEditorDeveloper,
            );
        }

        if (array_key_exists('cover_photo_url', $data)) {
            $oldCover = is_string($user->cover_photo_url) ? $user->cover_photo_url : null;
            $newCover = is_string($data['cover_photo_url']) ? $data['cover_photo_url'] : null;

            if ($newCover !== $oldCover) {
                $optimizer = app(ProfileCoverOptimizer::class);
                if (filled($newCover)) {
                    $data['cover_photo_url'] = $optimizer->optimizeStoredCover($newCover);
                }
                $optimizer->cleanupOldCoverPoster($oldCover, is_string($data['cover_photo_url']) ? $data['cover_photo_url'] : null);
            }
        }

        return $data;
    }

    protected function afterSave(): void
    {
        UserBadgeRenderer::flushCache();

        if ($this->record instanceof User && (int) $this->record->getKey() === (int) Auth::id()) {
            $this->dispatch('pkt-profile-badge-updated', payload: UserProfileFormSupport::topbarSyncPayload($this->record));
        }
    }
}
