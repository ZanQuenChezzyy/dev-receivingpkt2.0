<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\PortalAccessService;
use App\Services\UserImpersonationService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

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

                    if (! $impersonator instanceof User || ! app(UserImpersonationService::class)->start($impersonator, $target, UserResource::getUrl('view', ['record' => $target]))) {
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
            EditAction::make()
                ->label(__('user.edit_user'))
                ->icon(Heroicon::PencilSquare),
        ];
    }
}
