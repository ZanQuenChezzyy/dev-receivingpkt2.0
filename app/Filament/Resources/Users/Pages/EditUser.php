<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\MemberProfile;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\UserBadgeRenderer;
use App\Services\UserImpersonationService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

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

                    return redirect()->to(Dashboard::getUrl());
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
        $chosen = (string) ($data['developer_badge_style'] ?? User::DEVELOPER_BADGE_NONE);

        if ($isEditorDeveloper) {
            if (User::isExclusiveBadgeStyle($chosen)) {
                $willHaveFullAccess = $user->hasRole('Developer')
                    || (bool) ($data['has_exclusive_badge'] ?? $user->hasFullExclusiveBadgeAccess());

                if (! $willHaveFullAccess && ! in_array($chosen, $user->claimedExclusiveBadges(), true)) {
                    $data['unlocked_exclusive_badges'] = array_values(array_unique([
                        ...$user->claimedExclusiveBadges(),
                        $chosen,
                    ]));
                }
            }
        } elseif (! $user->canUseBadgeStyle($chosen)) {
            $data['developer_badge_style'] = User::DEVELOPER_BADGE_NONE;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        UserBadgeRenderer::flushCache();
    }
}
