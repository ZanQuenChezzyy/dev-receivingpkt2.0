<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Pages\MemberProfile;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\PortalAccessService;
use App\Services\UserBadgeRenderer;
use App\Services\UserImpersonationService;
use App\Support\DeveloperBadgeRenderer;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('user.user'))
                    ->formatStateUsing(function (User $record) {

                        $nameParts = explode(' ', trim($record->name));
                        $initials = isset($nameParts[1])
                            ? strtoupper(substr($nameParts[0], 0, 1).substr($nameParts[1], 0, 1))
                            : strtoupper(substr($nameParts[0], 0, 1));

                        $avatarUrl = $record->avatar_url
                            ? asset('storage/'.$record->avatar_url)
                            : 'https://ui-avatars.com/api/?name='.urlencode($initials).'&color=FFFFFF&background=030712';
                        $badgeStyle = $record->resolvedDeveloperBadgeStyle();
                        $avatarHtml = DeveloperBadgeRenderer::renderAvatar(
                            avatarUrl: $avatarUrl,
                            alt: $record->name,
                            style: $badgeStyle,
                            imgClasses: 'w-10 h-10',
                            size: 'md',
                            fallbackRingClasses: 'ring-1 ring-gray-300/40 dark:ring-white/20 rounded-full shadow-sm',
                        );

                        return '
                            <div class="flex items-center gap-3 min-w-[16rem] py-0.5">
                                <!-- Avatar -->
                                <div class="shrink-0">
                                    '.$avatarHtml.'
                                </div>

                                <!-- User Info -->
                                <div class="flex flex-col leading-tight">
                                    <span class="text-sm font-semibold text-gray-900 dark:text-gray-100 group-hover:text-[#F47920] transition-colors">
                                        '.e($record->name).'
                                    </span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400">
                                        '.e($record->email).'
                                    </span>
                                </div>
                            </div>
                            ';
                    })
                    ->html()
                    ->url(fn (User $record): string => MemberProfile::getUrl(['user' => $record->getKey()]))
                    ->searchable(['name', 'email']),

                TextColumn::make('roles.name')
                    ->label(__('user.role'))
                    ->state(fn (User $record) => DeveloperBadgeRenderer::renderUserRoles($record))
                    ->url(fn (User $record): string => MemberProfile::getUrl(['user' => $record->getKey()]))
                    ->html()
                    ->wrap(),

                ToggleColumn::make('has_exclusive_badge')
                    ->label('Badge Eksklusif')
                    ->onColor('warning')
                    ->visible(fn (): bool => (bool) Auth::user()?->hasRole('Developer'))
                    ->getStateUsing(fn (User $record): bool => $record->canCustomizeAnimatedBadge())
                    ->disabled(fn (User $record): bool => $record->hasRole('Developer'))
                    ->updateStateUsing(function (User $record, bool $state): void {
                        if ($record->hasRole('Developer')) {
                            return;
                        }

                        $record->forceFill(['has_exclusive_badge' => $state])->save();
                        UserBadgeRenderer::flushCache();
                    })
                    ->tooltip(fn (User $record): string => $record->hasRole('Developer')
                        ? 'Role Developer selalu memiliki hak badge eksklusif.'
                        : 'Aktifkan agar pengguna ini dapat memakai 6 badge Eksklusif dan 3 badge Tier Tertinggi tanpa syarat misi.'),

                ToggleColumn::make('is_active')
                    ->label('Status Aktif')
                    ->visible(fn (): bool => UserResource::canManageUsers())
                    ->disabled(fn (User $record): bool => $record->id === Auth::id() || ! UserResource::canEdit($record)),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status Akun')
                    ->placeholder('Semua Status')
                    ->trueLabel('Hanya Aktif')
                    ->falseLabel('Hanya Nonaktif'),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('view_profile')
                        ->label('Lihat Profil & Aktivitas')
                        ->icon(Heroicon::UserCircle)
                        ->url(fn (User $record): string => MemberProfile::getUrl(['user' => $record->getKey()]))
                        ->outlined(),
                    Action::make('impersonate')
                        ->label('Masuk sebagai Pengguna')
                        ->icon(Heroicon::OutlinedArrowRightEndOnRectangle)
                        ->color('warning')
                        ->visible(fn (User $record): bool => UserImpersonationService::canImpersonate(Auth::user(), $record))
                        ->requiresConfirmation()
                        ->modalHeading(fn (User $record): string => 'Masuk sebagai '.$record->name.'?')
                        ->modalDescription(fn (User $record): string => 'Anda akan masuk ke sistem menggunakan akun '.$record->name.' ('.$record->email.'). Anda dapat kembali ke akun Developer kapan saja melalui bilah mode impersonate.')
                        ->modalSubmitActionLabel('Ya, Masuk ke Akun')
                        ->action(function (User $record) {
                            /** @var ?User $impersonator */
                            $impersonator = Auth::user();

                            if (! $impersonator instanceof User || ! app(UserImpersonationService::class)->start($impersonator, $record, UserResource::getUrl('index'))) {
                                Notification::make()
                                    ->title('Tidak dapat masuk sebagai pengguna ini')
                                    ->body('Pastikan Anda memiliki role Developer dan akun tujuan dalam keadaan aktif serta memiliki role.')
                                    ->danger()
                                    ->send();

                                return null;
                            }

                            Notification::make()
                                ->title('Mode Impersonate Aktif')
                                ->body("Anda sekarang masuk sebagai {$record->name}.")
                                ->warning()
                                ->send();

                            return redirect()->to(app(PortalAccessService::class)->resolveImpersonationLandingUrl($record));
                        }),
                    EditAction::make()
                        ->label(__('user.edit_user'))
                        ->icon(Heroicon::PencilSquare)
                        ->outlined(),
                    DeleteAction::make()
                        ->label(__('user.delete_user'))
                        ->icon(Heroicon::Trash)
                        ->visible(fn (User $record): bool => $record->id !== Auth::id()),
                ])
                    ->label('')
                    ->icon('heroicon-m-ellipsis-horizontal')
                    ->size(Size::Small)
                    ->color('info')
                    ->outlined()
                    ->button(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
