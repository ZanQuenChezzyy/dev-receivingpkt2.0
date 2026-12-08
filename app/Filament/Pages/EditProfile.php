<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\BadgeMilestoneService;
use App\Services\PortalAccessService;
use App\Services\ProfileCoverOptimizer;
use App\Services\UserBadgeRenderer;
use App\Support\ProfileRewardCatalog;
use App\Support\UserProfileFormSupport;
use Filament\Actions\Action;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema as DatabaseSchema;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Password;

class EditProfile extends BaseEditProfile
{
    protected Width|string|null $maxWidth = Width::FiveExtraLarge;

    public function mount(): void
    {
        parent::mount();

        /** @var ?User $user */
        $user = filament()->auth()->user();
        if ($user) {
            $user->loadMissing('roles');
            app(BadgeMilestoneService::class)->syncMilestonesAndNotify($user);
        }
    }

    public function claimBadgeGiftAction(): Action
    {
        return Action::make('claimBadgeGift')
            ->label('Tukar '.BadgeMilestoneService::COIN_NAME)
            ->requiresConfirmation()
            ->modalIcon('heroicon-o-sparkles')
            ->modalIconColor('warning')
            ->modalHeading('Tukar '.BadgeMilestoneService::COIN_NAME.' untuk Badge?')
            ->modalDescription(function (array $arguments): string {
                $style = (string) ($arguments['badgeStyle'] ?? '');
                $badgeName = User::exclusiveAnimatedBadgeOptions()[$style] ?? 'badge pilihan Anda';
                $cost = BadgeMilestoneService::badgeCost($style);
                $costFormatted = number_format($cost, 0, ',', '.');
                $coinName = BadgeMilestoneService::COIN_NAME;

                /** @var ?User $user */
                $user = filament()->auth()->user();
                $remainingNote = '';
                if ($user && $cost > 0) {
                    $balance = (int) app(BadgeMilestoneService::class)->getCoinSummary($user)['coin_balance'];
                    $after = max(0, $balance - $cost);
                    $remainingNote = ' Sisa saldo Anda setelah penukaran: '.number_format($after, 0, ',', '.')." {$coinName}.";
                }

                return "Apakah Anda yakin ingin menukar {$costFormatted} {$coinName} untuk membuka badge \"{$badgeName}\"? Badge akan langsung terbuka dan aktif pada profil Anda.{$remainingNote}";
            })
            ->modalSubmitActionLabel('Ya, Tukar Coin')
            ->modalCancelActionLabel('Batal')
            ->color('warning')
            ->action(function (array $arguments): void {
                $style = (string) ($arguments['badgeStyle'] ?? '');
                if ($style !== '') {
                    $this->claimBadgeGift($style);
                }
            });
    }

    public function claimBadgeGift(string $badgeStyle): void
    {
        /** @var ?User $user */
        $user = filament()->auth()->user();
        if (! $user) {
            return;
        }

        $cost = BadgeMilestoneService::badgeCost($badgeStyle);
        $claimed = app(BadgeMilestoneService::class)->claimGiftBadge($user, $badgeStyle);

        if (! $claimed) {
            Notification::make()
                ->title('Penukaran belum dapat diproses')
                ->body('Saldo '.BadgeMilestoneService::COIN_NAME.' Anda belum mencukupi untuk menukar badge ini atau badge tersebut sudah terbuka.')
                ->warning()
                ->send();

            return;
        }

        $this->data['developer_badge_style'] = $badgeStyle;
        $badgeName = User::exclusiveAnimatedBadgeOptions()[$badgeStyle] ?? $badgeStyle;
        $costFormatted = number_format($cost, 0, ',', '.');

        UserBadgeRenderer::flushCache();
        $this->dispatch('pkt-profile-badge-updated', payload: UserProfileFormSupport::topbarSyncPayload($user));

        Notification::make()
            ->title('Penukaran Badge Berhasil')
            ->body("Badge {$badgeName} berhasil dibuka menggunakan {$costFormatted} ".BadgeMilestoneService::COIN_NAME.' dan langsung aktif pada profil Anda.')
            ->success()
            ->send();
    }

    public function getTitle(): string|Htmlable
    {
        return __('Pengaturan Profil');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('Kelola foto sampul, informasi akun, kata sandi, dan tampilan identitas Anda.');
    }

    public function getFormActionsAlignment(): string|Alignment
    {
        return Alignment::End;
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema
            ->inlineLabel(false)
            ->model($this->getUser())
            ->operation('edit')
            ->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->inlineLabel(false)
            ->schema([
                // 1. Full-Width Modern Hero Profile Card (Cover Photo + Avatar + Identity + Live Table Pill Preview)
                Section::make()
                    ->extraAttributes(['class' => 'pkt-profile-hero-card pkt-fx-scope overflow-hidden !p-0'])
                    ->schema([
                        TextEntry::make('profile_hero_banner')
                            ->hiddenLabel()
                            ->columnSpanFull()
                            ->state(function (Get $get): HtmlString {
                                /** @var ?User $user */
                                $user = filament()->auth()->user();
                                if (! $user) {
                                    return new HtmlString('');
                                }

                                return UserProfileFormSupport::renderHeroBanner($user, $get);
                            }),
                    ]),

                // 2. Clean Full-Width Tabbed Settings Panel (Profil & Keamanan in 1 View + Gaya Badge)
                Tabs::make('EditProfile')
                    ->contained()
                    ->persistTabInQueryString('tab')
                    ->extraAttributes(['class' => 'pkt-profile-tabs'])
                    ->tabs([
                        Tab::make('Profil & Keamanan')
                            ->id('profil-keamanan')
                            ->icon('heroicon-o-user-circle')
                            ->schema([
                                Grid::make(['default' => 1, 'md' => 12])
                                    ->extraAttributes(['class' => 'gap-6 items-start'])
                                    ->schema([
                                        FileUpload::make('avatar_url')
                                            ->label(__('user.avatar'))
                                            ->helperText('Rasio 1:1 (JPG, PNG, atau WEBP).')
                                            ->image()
                                            ->avatar()
                                            ->imageAspectRatio('1:1')
                                            ->automaticallyCropImagesToAspectRatio()
                                            ->automaticallyResizeImagesMode('cover')
                                            ->automaticallyResizeImagesToWidth('1000')
                                            ->automaticallyResizeImagesToHeight('1000')
                                            ->automaticallyUpscaleImagesWhenResizing(false)
                                            ->imageEditor()
                                            ->imageEditorMode(1)
                                            ->imageEditorViewportWidth(1000)
                                            ->imageEditorViewportHeight(1000)
                                            ->imageEditorAspectRatioOptions(['1:1'])
                                            ->disk('public')
                                            ->directory('avatar_upload')
                                            ->visibility('public')
                                            ->live()
                                            ->alignCenter()
                                            ->columnSpan(['default' => 1, 'md' => 4]),

                                        FileUpload::make('cover_photo_url')
                                            ->label('Foto Sampul (Cover Photo / GIF)')
                                            ->helperText('Mendukung JPG, PNG, WEBP, dan GIF bergerak (maks. 20 MB, otomatis dioptimalkan agar profil tetap ringan). Untuk GIF bergerak, langsung simpan tanpa memakai tombol crop agar animasi tetap aktif.')
                                            ->acceptedFileTypes([
                                                'image/jpeg',
                                                'image/png',
                                                'image/webp',
                                                'image/gif',
                                            ])
                                            ->maxSize(20480)
                                            ->imageEditor()
                                            ->imageEditorAspectRatioOptions(['16:5', '3:1', '16:9'])
                                            ->imagePreviewHeight('150')
                                            ->disk('public')
                                            ->directory('cover_upload')
                                            ->visibility('public')
                                            ->live()
                                            ->columnSpan(['default' => 1, 'md' => 8]),
                                    ]),

                                Grid::make(['default' => 1, 'md' => 3])
                                    ->extraAttributes(['class' => 'gap-5 pt-5 border-t border-black/[0.06] dark:border-white/[0.08]'])
                                    ->schema([
                                        TextInput::make('name')
                                            ->label(__('filament-panels::pages/auth/edit-profile.form.name.label'))
                                            ->placeholder(__('filament-panels::pages/auth/edit-profile.form.name.placeholder'))
                                            ->prefixIcon('heroicon-o-user')
                                            ->required()
                                            ->maxLength(255)
                                            ->live(onBlur: true),

                                        TextInput::make('npk')
                                            ->label('NPK')
                                            ->placeholder('Masukkan NPK Anda')
                                            ->prefixIcon('heroicon-o-identification')
                                            ->required()
                                            ->maxLength(255)
                                            ->live(onBlur: true),

                                        TextInput::make('email')
                                            ->label(__('filament-panels::pages/auth/edit-profile.form.email.label'))
                                            ->placeholder(__('filament-panels::pages/auth/edit-profile.form.email.placeholder'))
                                            ->prefixIcon('heroicon-o-envelope')
                                            ->email()
                                            ->required()
                                            ->maxLength(255)
                                            ->unique(ignoreRecord: true)
                                            ->live(onBlur: true),
                                    ]),

                                Grid::make(['default' => 1, 'md' => 2])
                                    ->extraAttributes(['class' => 'gap-5 pt-5 border-t border-black/[0.06] dark:border-white/[0.08]'])
                                    ->schema([
                                        Select::make('cover_preset')
                                            ->label('Preset Cover Profil Eksklusif')
                                            ->helperText('Dipakai otomatis saat Foto Sampul unggahan kosong. Preset tambahan terbuka sesuai pencapaian aktivitas atau Top Kontributor Bulanan.')
                                            ->prefixIcon('heroicon-o-photo')
                                            ->native(false)
                                            ->selectablePlaceholder(false)
                                            ->default(ProfileRewardCatalog::COVER_DEFAULT)
                                            ->options(function (): array {
                                                /** @var ?User $user */
                                                $user = filament()->auth()->user();

                                                return ProfileRewardCatalog::coverSelectOptions($user);
                                            })
                                            ->disableOptionWhen(function (string $value): bool {
                                                /** @var ?User $user */
                                                $user = filament()->auth()->user();

                                                return ! ProfileRewardCatalog::canUseCoverPreset($user, $value);
                                            })
                                            ->in(function (): array {
                                                /** @var ?User $user */
                                                $user = filament()->auth()->user();

                                                return ProfileRewardCatalog::allowedCoverPresetKeys($user);
                                            })
                                            ->live(),

                                        TextInput::make('profile_title')
                                            ->label('Judul / Gelar Singkat')
                                            ->placeholder(function (): string {
                                                /** @var ?User $user */
                                                $user = filament()->auth()->user();
                                                $scope = $user instanceof User
                                                    ? app(PortalAccessService::class)->resolveUserActivityScope($user)
                                                    : 'receiving';

                                                return $scope === 'planning_non_sp'
                                                    ? 'Contoh: Senior Perencanaan Non-SP atau motto kerja singkat'
                                                    : 'Contoh: Senior Receiving atau motto kerja singkat';
                                            })
                                            ->prefixIcon('heroicon-o-sparkles')
                                            ->maxLength(60)
                                            ->datalist(function (): array {
                                                /** @var ?User $user */
                                                $user = filament()->auth()->user();

                                                return ProfileRewardCatalog::unlockedTitlePresets($user);
                                            })
                                            ->helperText(function (): string {
                                                /** @var ?User $user */
                                                $user = filament()->auth()->user();

                                                if (ProfileRewardCatalog::canUseCustomTitle($user)) {
                                                    return 'Tampil di bawah nama pada halaman Profil. Anda bebas menulis judul/motto singkat sendiri atau memilih saran preset.';
                                                }

                                                return 'Pilih dari daftar saran preset. Teks kustom bebas terbuka mulai 1.000 Aktivitas atau sebagai Top Kontributor Bulanan.';
                                            })
                                            ->live(onBlur: true),
                                    ]),

                                TextEntry::make('password_section_header')
                                    ->hiddenLabel()
                                    ->state(new HtmlString(
                                        '<div class="pt-5 border-t border-black/[0.06] dark:border-white/[0.08] flex flex-col sm:flex-row sm:items-center justify-between gap-2">'
                                        .'<div class="flex items-center gap-2">'
                                        .'<span class="w-7 h-7 rounded-xl bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#83A2DB] inline-flex items-center justify-center shrink-0">'
                                        .'<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>'
                                        .'</span>'
                                        .'<span class="text-sm font-bold text-[#10141A] dark:text-white">Ubah Kata Sandi</span>'
                                        .'</div>'
                                        .'<span class="text-xs text-slate-500 dark:text-slate-400">Kosongkan jika tidak ingin mengubah kata sandi saat ini.</span>'
                                        .'</div>'
                                    )),

                                Grid::make(['default' => 1, 'sm' => 2])
                                    ->extraAttributes(['class' => 'gap-5'])
                                    ->schema([
                                        TextInput::make('password')
                                            ->label(__('filament-panels::pages/auth/edit-profile.form.password.label'))
                                            ->placeholder(__('filament-panels::pages/auth/edit-profile.form.password.placeholder'))
                                            ->prefixIcon('heroicon-o-key')
                                            ->password()
                                            ->revealable(filament()->arePasswordsRevealable())
                                            ->rule(Password::default())
                                            ->autocomplete('new-password')
                                            ->dehydrated(fn ($state): bool => filled($state))
                                            ->dehydrateStateUsing(fn ($state): string => Hash::make($state))
                                            ->live(debounce: 500)
                                            ->same('passwordConfirmation'),

                                        TextInput::make('passwordConfirmation')
                                            ->label(__('filament-panels::pages/auth/edit-profile.form.password_confirmation.label'))
                                            ->placeholder(__('filament-panels::pages/auth/edit-profile.form.password_confirmation.placeholder'))
                                            ->prefixIcon('heroicon-o-shield-check')
                                            ->password()
                                            ->revealable(filament()->arePasswordsRevealable())
                                            ->required()
                                            ->visible(fn (Get $get): bool => filled($get('password')))
                                            ->dehydrated(false),
                                    ]),
                            ]),

                        Tab::make('Gaya Badge')
                            ->id('gaya-badge')
                            ->icon('heroicon-o-swatch')
                            ->badge(function (): ?string {
                                /** @var ?User $user */
                                $user = filament()->auth()->user();
                                if (! $user || $user->hasFullExclusiveBadgeAccess()) {
                                    return null;
                                }

                                $progress = app(BadgeMilestoneService::class)->getProgress($user);

                                return $progress['has_any_pending_gift'] ? 'Tukar Coin' : null;
                            })
                            ->badgeColor('warning')
                            ->schema([
                                TextEntry::make('badge_mission_progress')
                                    ->hiddenLabel()
                                    ->columnSpanFull()
                                    ->state(function (): HtmlString {
                                        /** @var ?User $user */
                                        $user = filament()->auth()->user();
                                        if (! $user) {
                                            return new HtmlString('');
                                        }

                                        return UserProfileFormSupport::renderMissionProgressHtml($user, allowClaimButtons: true);
                                    }),

                                Radio::make('developer_badge_style')
                                    ->label('Pilih Gaya Badge Profil & Tabel')
                                    ->helperText(function (): string {
                                        /** @var ?User $user */
                                        $user = filament()->auth()->user();
                                        if ($user?->hasFullExclusiveBadgeAccess()) {
                                            return 'Anda memiliki hak eksklusif penuh untuk seluruh tema Classic Clean, 6 badge Eksklusif, dan 3 badge Tier Tertinggi tanpa memotong saldo '.BadgeMilestoneService::COIN_NAME.'. Perubahan langsung terlihat pada pratinjau di atas.';
                                        }

                                        return 'Pilih tema warna Classic Clean kapan saja. Setiap 1 aktivitas menghasilkan '.BadgeMilestoneService::COINS_PER_ACTIVITY.' '.BadgeMilestoneService::COIN_NAME.'. Tukarkan '.number_format(BadgeMilestoneService::EXCLUSIVE_BADGE_COST, 0, ',', '.').' '.BadgeMilestoneService::COIN_NAME.' untuk setiap Badge Eksklusif atau '.number_format(BadgeMilestoneService::MYTHIC_BADGE_COST, 0, ',', '.').' '.BadgeMilestoneService::COIN_NAME.' untuk setiap Badge Tier Tertinggi.';
                                    })
                                    ->default(function (): string {
                                        /** @var ?User $user */
                                        $user = filament()->auth()->user();

                                        return $user?->resolvedDeveloperBadgeStyle() ?? User::DEVELOPER_BADGE_NONE;
                                    })
                                    ->live()
                                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                                    ->extraAttributes(['class' => 'pkt-profile-radio-grid pkt-fx-scope'])
                                    ->disableOptionWhen(function (string $value): bool {
                                        /** @var ?User $user */
                                        $user = filament()->auth()->user();

                                        return ! (bool) $user?->canUseBadgeStyle($value);
                                    })
                                    ->options(function (): array {
                                        /** @var ?User $user */
                                        $user = filament()->auth()->user();

                                        return UserProfileFormSupport::badgeStyleRadioOptions($user, allowInlineClaimButtons: true);
                                    })
                                    ->in(function (): array {
                                        /** @var ?User $user */
                                        $user = filament()->auth()->user();

                                        return array_keys($user?->allowedBadgeOptions() ?? User::classicCleanBadgeOptions());
                                    }),
                            ]),
                    ]),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var ?User $user */
        $user = $this->getUser();
        if ($user) {
            $data['developer_badge_style'] = $user->resolvedDeveloperBadgeStyle();
            $data['cover_preset'] = $user->cover_preset ?: ProfileRewardCatalog::COVER_DEFAULT;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var ?User $user */
        $user = $this->getUser();
        if ($user) {
            $chosen = (string) ($data['developer_badge_style'] ?? User::DEVELOPER_BADGE_NONE);
            if (! $user->canUseBadgeStyle($chosen)) {
                $data['developer_badge_style'] = User::DEVELOPER_BADGE_NONE;
            }

            if (DatabaseSchema::hasColumn('users', 'cover_preset')) {
                $chosenCover = (string) ($data['cover_preset'] ?? ProfileRewardCatalog::COVER_DEFAULT);
                if (! ProfileRewardCatalog::canUseCoverPreset($user, $chosenCover)) {
                    $data['cover_preset'] = $user->cover_preset ?: ProfileRewardCatalog::COVER_DEFAULT;
                }
            } else {
                unset($data['cover_preset']);
            }

            if (DatabaseSchema::hasColumn('users', 'profile_title')) {
                if (array_key_exists('profile_title', $data)) {
                    $data['profile_title'] = ProfileRewardCatalog::sanitizeProfileTitle(
                        $user,
                        is_string($data['profile_title']) ? $data['profile_title'] : null,
                    );
                }
            } else {
                unset($data['profile_title']);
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
        }

        UserBadgeRenderer::flushCache();

        return $data;
    }

    protected function afterSave(): void
    {
        UserBadgeRenderer::flushCache();

        /** @var ?User $user */
        $user = $this->getUser();
        if ($user instanceof User) {
            $this->dispatch('pkt-profile-badge-updated', payload: UserProfileFormSupport::topbarSyncPayload($user));
        }
    }
}
