<?php

namespace App\Support;

use App\Models\Role;
use App\Models\User;
use App\Services\BadgeMilestoneService;
use App\Services\ProfileCoverOptimizer;
use App\Services\UserBadgeRenderer;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class UserProfileFormSupport
{
    /**
     * Merender Hero Profile Card (Cover Photo + Avatar + Identitas + Live Table Pill Preview)
     * yang digunakan secara konsisten pada halaman EditProfile dan EditUser.
     */
    public static function renderHeroBanner(
        User $user,
        Get $get,
        bool $allowAnyStylePreview = false,
        ?bool $isActiveOverride = null,
    ): HtmlString {
        $roleLabel = static::resolvePreviewRoleLabel($user, $get('roles'));

        $rawSelected = (string) ($get('developer_badge_style') ?: $user->resolvedDeveloperBadgeStyle());
        $hasFullAccessState = $get('has_exclusive_badge');
        $effectiveFullAccess = is_bool($hasFullAccessState)
            ? ($user->hasRole('Developer') || $hasFullAccessState)
            : $user->hasFullExclusiveBadgeAccess();

        $canPreviewSelected = $allowAnyStylePreview
            || $effectiveFullAccess
            || $user->canUseBadgeStyle($rawSelected);

        $selected = $canPreviewSelected
            ? $rawSelected
            : $user->resolvedDeveloperBadgeStyle();

        $isExclusiveSelected = User::isExclusiveBadgeStyle($selected);

        $displayName = trim((string) ($get('name') ?: ($user->name ?? 'Pengguna')));
        $displayNpk = trim((string) ($get('npk') ?: ($user->npk ?? '-')));
        $displayEmail = trim((string) ($get('email') ?: ($user->email ?? '-')));

        $avatarUrl = static::resolvePreviewAvatarUrl($get('avatar_url'), $user, $displayName);
        $rawCoverState = $get('cover_photo_url');
        $coverUrl = static::resolvePreviewCoverUrl($rawCoverState, $user);
        $coverPosterUrl = static::resolvePreviewCoverPosterUrl($rawCoverState, $user);
        $selectedCoverPreset = (string) ($get('cover_preset') ?? $user->cover_preset ?? ProfileRewardCatalog::COVER_DEFAULT);
        if (! $allowAnyStylePreview && ! ProfileRewardCatalog::canUseCoverPreset($user, $selectedCoverPreset)) {
            $selectedCoverPreset = (string) ($user->cover_preset ?? ProfileRewardCatalog::COVER_DEFAULT);
        }
        $displayProfileTitle = trim((string) ($get('profile_title') ?? $user->profile_title ?? ''));

        $avatarHtml = DeveloperBadgeRenderer::renderAvatar(
            avatarUrl: $avatarUrl,
            alt: $displayName,
            style: $selected,
            imgClasses: 'w-24 h-24',
            size: 'lg',
            fallbackRingClasses: 'ring-4 ring-white dark:ring-[#151B24] rounded-full shadow-lg',
        );

        $roleBadgeHtml = DeveloperBadgeRenderer::render($selected, $roleLabel, 'md');

        $previewUser = clone $user;
        $previewUser->name = $displayName;
        $previewUser->npk = $displayNpk !== '-' ? $displayNpk : null;
        $userPillHtml = UserBadgeRenderer::render($previewUser, $roleLabel, $selected, clickable: false);

        $isActive = $isActiveOverride ?? (bool) ($get('is_active') ?? $user->is_active);
        $statusBadge = $isActive
            ? '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Aktif</span>'
            : '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-500/12 text-rose-600 dark:text-rose-400 border border-rose-500/25"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Nonaktif</span>';

        $coverHtml = ProfileRewardCatalog::renderCoverHtml($coverUrl, $selectedCoverPreset, 'Foto Sampul', $coverPosterUrl);
        $profileTitleHtml = $displayProfileTitle !== ''
            ? '<div class="text-xs font-semibold text-[#0054A6] dark:text-[#93C5FD]">'.e($displayProfileTitle).'</div>'
            : '';

        return new HtmlString(
            '<div class="w-full flex flex-col">'
            .'<div class="relative w-full h-36 sm:h-48 overflow-hidden bg-slate-900">'
            .$coverHtml
            .'</div>'
            .'<div class="px-5 sm:px-7 pt-4 pb-6 flex flex-col md:flex-row md:items-center justify-between gap-5">'
            .'<div class="flex flex-col sm:flex-row items-center sm:items-center gap-4 sm:gap-5 min-w-0">'
            .'<div class="relative shrink-0 -mt-14 sm:-mt-16 z-10">'
            .$avatarHtml
            .'<span class="absolute bottom-2 right-2 z-20 flex h-3.5 w-3.5 items-center justify-center">'
            .'<span class="animate-ping absolute inline-flex h-full w-full rounded-full '.($isActive ? 'bg-emerald-400' : 'bg-rose-400').' opacity-75"></span>'
            .'<span class="relative inline-flex rounded-full h-3.5 w-3.5 '.($isActive ? 'bg-emerald-500' : 'bg-rose-500').' ring-2 ring-white dark:ring-[#151B24]"></span>'
            .'</span>'
            .'</div>'
            .'<div class="flex flex-col items-center sm:items-start text-center sm:text-left min-w-0 gap-1.5">'
            .'<div class="flex flex-wrap items-center justify-center sm:justify-start gap-2.5">'
            .'<h2 class="text-lg sm:text-xl font-bold text-[#10141A] dark:text-white tracking-tight leading-tight">'.e($displayName).'</h2>'
            .$roleBadgeHtml
            .'</div>'
            .$profileTitleHtml
            .'<div class="flex flex-wrap items-center justify-center sm:justify-start gap-x-2.5 gap-y-1 text-xs text-slate-500 dark:text-slate-400">'
            .'<span class="font-mono font-semibold text-slate-700 dark:text-slate-300">NPK '.e($displayNpk).'</span>'
            .'<span class="text-slate-300 dark:text-slate-600">&bull;</span>'
            .'<span class="break-all">'.e($displayEmail).'</span>'
            .'<span class="text-slate-300 dark:text-slate-600">&bull;</span>'
            .$statusBadge
            .'</div>'
            .'</div>'
            .'</div>'
            .'<div class="flex flex-col items-center md:items-end gap-1.5 shrink-0 px-3.5 py-2.5 rounded-2xl bg-slate-100/80 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07]">'
            .'<span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tampilan di Tabel Sistem</span>'
            .$userPillHtml
            .'</div>'
            .'</div>'
            .'</div>'
        );
    }

    /**
     * Merender kartu progres misi sesuai role pengguna (dengan tombol klaim opsional pada halaman EditProfile).
     */
    public static function renderMissionProgressHtml(
        User $user,
        bool $allowClaimButtons = true,
        ?bool $hasFullAccessOverride = null,
    ): HtmlString {
        $progress = app(BadgeMilestoneService::class)->getProgress($user);
        $hasFullAccess = $hasFullAccessOverride ?? $progress['has_full_access'];
        $coinName = (string) ($progress['coin_name'] ?? BadgeMilestoneService::COIN_NAME);
        $coinBalance = (int) ($progress['coin_balance'] ?? 0);
        $earnedCoins = (int) ($progress['earned_coins'] ?? 0);
        $spentCoins = (int) ($progress['spent_coins'] ?? 0);
        $coinsPerActivity = (int) ($progress['coins_per_activity'] ?? BadgeMilestoneService::COINS_PER_ACTIVITY);

        $coinIcon = '<svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">'
            .'<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm.31-8.86c-1.77-.45-2.34-.94-2.34-1.67 0-.84.79-1.43 2.1-1.43 1.38 0 1.9.66 1.94 1.64h1.71c-.05-1.34-.87-2.57-2.49-2.97V5H10.9v1.69c-1.51.32-2.72 1.3-2.72 2.81 0 1.79 1.49 2.69 3.66 3.21 1.95.46 2.34 1.15 2.34 1.87 0 .53-.39 1.39-2.1 1.39-1.6 0-2.23-.72-2.32-1.64H8.04c.1 1.7 1.36 2.66 2.86 2.97V19h2.34v-1.67c1.52-.29 2.72-1.16 2.73-2.77-.01-2.2-1.9-2.96-3.66-3.42z" />'
            .'</svg>';

        if ($hasFullAccess) {
            return new HtmlString(
                '<div class="rounded-2xl px-4 py-3.5 bg-[#0054A6]/8 dark:bg-[#83A2DB]/10 border border-[#0054A6]/20 dark:border-[#83A2DB]/20 flex flex-wrap items-center justify-between gap-3">'
                .'<div class="flex items-center gap-2.5">'
                .'<span class="w-8 h-8 rounded-xl bg-[#F47920]/15 text-[#F47920] inline-flex items-center justify-center shrink-0">'
                .'<svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 1.5l2.35 6.15L20.5 10l-6.15 2.35L12 18.5l-2.35-6.15L3.5 10l6.15-2.35L12 1.5z" /></svg>'
                .'</span>'
                .'<div>'
                .'<div class="text-xs font-bold text-[#10141A] dark:text-white">Hak Badge Eksklusif Aktif</div>'
                .'<div class="text-[11px] text-slate-500 dark:text-slate-400">Seluruh 6 badge Eksklusif dan 3 badge Tier Tertinggi (Solar Aurora, Emerald Sovereign, Crimson Eclipse) terbuka penuh tanpa memotong saldo '.e($coinName).'.</div>'
                .'</div>'
                .'</div>'
                .'<div class="flex flex-wrap items-center gap-2">'
                .'<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30 tabular-nums">'.$coinIcon.number_format($earnedCoins, 0, ',', '.').' '.e($coinName).'</span>'
                .'<span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25">Akses Penuh</span>'
                .'</div>'
                .'</div>'
            );
        }

        $giftBanner = '';

        if ($allowClaimButtons && $progress['has_any_pending_gift']) {
            $giftSubtitle = 'Saldo Anda saat ini '.number_format($coinBalance, 0, ',', '.').' '.$coinName.'. Klik tombol Tukar Coin langsung pada kartu badge yang ingin Anda buka di bawah ini.';

            $giftBanner = '<div class="mb-4 rounded-2xl p-3.5 bg-gradient-to-r from-[#F47920]/12 via-amber-500/8 to-[#0054A6]/10 border border-[#F47920]/35 dark:border-[#F47920]/40">'
                .'<div class="flex items-center justify-between gap-3">'
                .'<div class="flex items-center gap-3 min-w-0">'
                .'<span class="w-9 h-9 rounded-2xl bg-[#F47920] text-white inline-flex items-center justify-center shrink-0 shadow-sm">'
                .$coinIcon
                .'</span>'
                .'<div class="min-w-0">'
                .'<div class="text-sm font-bold text-[#10141A] dark:text-white">Saldo '.e($coinName).' Siap Ditukar</div>'
                .'<div class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">'.e($giftSubtitle).'</div>'
                .'</div>'
                .'</div>'
                .'<span class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#F47920] text-white shrink-0">Pilih di Bawah</span>'
                .'</div>'
                .'</div>';
        }

        $cards = [];
        foreach ($progress['milestones'] as $milestone) {
            $customPill = $milestone['progress_pill'] ?? null;

            if (is_string($customPill) && $customPill !== '') {
                $pillColor = match (true) {
                    $milestone['completed'] => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 font-bold',
                    $milestone['reached'] => 'bg-[#F47920]/15 text-[#F47920] dark:text-orange-300 font-bold',
                    default => 'bg-slate-200/75 dark:bg-white/[0.08] text-slate-600 dark:text-slate-300 font-semibold',
                };
                $statusPill = '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] tabular-nums '.$pillColor.'">'.e($customPill).'</span>';
            } else {
                $statusPill = match (true) {
                    $milestone['completed'] => '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300">Selesai</span>',
                    $milestone['reached'] => '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#F47920]/15 text-[#F47920] dark:text-orange-300">Siap Ditukar</span>',
                    default => '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-200/75 dark:bg-white/[0.08] text-slate-600 dark:text-slate-300 tabular-nums">'.number_format(min($coinBalance, (int) $milestone['target']), 0, ',', '.').' / '.number_format((int) $milestone['target'], 0, ',', '.').'</span>',
                };
            }

            $barColor = match (true) {
                $milestone['completed'] => 'bg-emerald-500',
                $milestone['reached'] => 'bg-[#F47920]',
                default => 'bg-[#0054A6] dark:bg-[#60A5FA]',
            };

            $cards[] = '<div class="rounded-2xl p-3.5 bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.06] dark:border-white/[0.08] flex flex-col gap-2">'
                .'<div class="flex items-center justify-between gap-2">'
                .'<span class="text-xs font-bold text-[#10141A] dark:text-white">'.e($milestone['title']).'</span>'
                .$statusPill
                .'</div>'
                .'<div class="text-[11px] text-slate-500 dark:text-slate-400 leading-snug">'.e($milestone['reward_label']).'</div>'
                .'<div class="w-full h-1.5 rounded-full bg-slate-200/80 dark:bg-white/[0.08] overflow-hidden mt-auto">'
                .'<div class="h-full rounded-full '.$barColor.' transition-all duration-300" style="width: '.$milestone['percent'].'%"></div>'
                .'</div>'
                .'</div>';
        }

        $walletStrip = '<div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 mb-3">'
            .'<div class="rounded-xl px-3.5 py-2.5 bg-amber-500/10 dark:bg-amber-400/10 border border-amber-500/25">'
            .'<div class="text-[10px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-300">Saldo '.e($coinName).'</div>'
            .'<div class="mt-0.5 text-lg font-extrabold text-[#10141A] dark:text-white tabular-nums flex items-center gap-1.5"><span class="text-amber-500">'.$coinIcon.'</span>'.number_format($coinBalance, 0, ',', '.').'</div>'
            .'</div>'
            .'<div class="rounded-xl px-3.5 py-2.5 bg-slate-50 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07]">'
            .'<div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Diperoleh</div>'
            .'<div class="mt-0.5 text-sm font-bold text-[#10141A] dark:text-white tabular-nums">'.number_format($earnedCoins, 0, ',', '.').' Coin <span class="text-[11px] font-normal text-slate-500 dark:text-slate-400">('.number_format($progress['mission_count'], 0, ',', '.').' &times; '.$coinsPerActivity.')</span></div>'
            .'</div>'
            .'<div class="rounded-xl px-3.5 py-2.5 bg-slate-50 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07]">'
            .'<div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Telah Ditukar</div>'
            .'<div class="mt-0.5 text-sm font-bold text-[#10141A] dark:text-white tabular-nums">'.number_format($spentCoins, 0, ',', '.').' Coin</div>'
            .'</div>'
            .'</div>';

        return new HtmlString(
            '<div class="space-y-3">'
            .$giftBanner
            .'<div class="rounded-2xl p-4 bg-white dark:bg-[#111722] border border-black/[0.06] dark:border-white/[0.08]">'
            .'<div class="flex flex-wrap items-center justify-between gap-2 mb-3">'
            .'<div>'
            .'<div class="text-xs font-bold text-[#10141A] dark:text-white">'.e($progress['mission_title']).'</div>'
            .'<div class="text-[11px] text-slate-500 dark:text-slate-400">'.e($progress['mission_description']).'</div>'
            .'</div>'
            .'<span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] tabular-nums">1 Aktivitas = '.$coinsPerActivity.' '.e($coinName).'</span>'
            .'</div>'
            .$walletStrip
            .'<div class="grid grid-cols-1 md:grid-cols-2 gap-3">'.implode('', $cards).'</div>'
            .'</div>'
            .'</div>'
        );
    }

    /**
     * Membangun daftar opsi kartu Radio untuk 6 tema Classic Clean, 6 badge Eksklusif, dan 3 badge Tier Tertinggi.
     *
     * @return array<string, HtmlString>
     */
    public static function badgeStyleRadioOptions(
        ?User $user,
        bool $unlockAllForEditor = false,
        ?bool $hasFullAccessOverride = null,
        bool $allowInlineClaimButtons = false,
    ): array {
        $hasFullAccess = $hasFullAccessOverride ?? (bool) $user?->hasFullExclusiveBadgeAccess();
        $roleLabel = $user?->primaryAnimatedBadgeRole()
            ?? ($user?->roles->first()?->name ?? 'User');

        $claimableBadgeKeys = [];
        $coinBalance = 0;
        if ($user && ! $hasFullAccess) {
            $missionProgress = app(BadgeMilestoneService::class)->getProgress($user);
            $coinBalance = (int) ($missionProgress['coin_balance'] ?? 0);
            if ($allowInlineClaimButtons) {
                $claimableBadgeKeys = array_values(array_unique([
                    ...$missionProgress['claimable_choice_badges'],
                    ...$missionProgress['claimable_mythic_badges'],
                ]));
            }
        }

        $lockIcon = '<svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">'
            .'<path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd" />'
            .'</svg>';

        $coinChipIcon = '<svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">'
            .'<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm.31-8.86c-1.77-.45-2.34-.94-2.34-1.67 0-.84.79-1.43 2.1-1.43 1.38 0 1.9.66 1.94 1.64h1.71c-.05-1.34-.87-2.57-2.49-2.97V5H10.9v1.69c-1.51.32-2.72 1.3-2.72 2.81 0 1.79 1.49 2.69 3.66 3.21 1.95.46 2.34 1.15 2.34 1.87 0 .53-.39 1.39-2.1 1.39-1.6 0-2.23-.72-2.32-1.64H8.04c.1 1.7 1.36 2.66 2.86 2.97V19h2.34v-1.67c1.52-.29 2.72-1.16 2.73-2.77-.01-2.2-1.9-2.96-3.66-3.42z" />'
            .'</svg>';

        $classicDefinitions = [
            User::DEVELOPER_BADGE_NONE => [
                'title' => 'Classic Amber',
                'desc' => 'Nuansa oranye-amber hangat bawaan sistem.',
            ],
            User::CLASSIC_BADGE_BLUE => [
                'title' => 'Classic Cobalt',
                'desc' => 'Biru korporat PKT yang tegas dan rapi.',
            ],
            User::CLASSIC_BADGE_EMERALD => [
                'title' => 'Classic Emerald',
                'desc' => 'Hijau zamrud lembut yang sejuk di mata.',
            ],
            User::CLASSIC_BADGE_VIOLET => [
                'title' => 'Classic Violet',
                'desc' => 'Aksen ungu-indigo modern untuk tampilan bersih.',
            ],
            User::CLASSIC_BADGE_ROSE => [
                'title' => 'Classic Rose',
                'desc' => 'Sentuhan koral-merah muda yang halus.',
            ],
            User::CLASSIC_BADGE_SLATE => [
                'title' => 'Classic Slate',
                'desc' => 'Minimalis monokrom abu-abu netral.',
            ],
        ];

        $exclusiveCostFormatted = number_format(BadgeMilestoneService::EXCLUSIVE_BADGE_COST, 0, ',', '.');
        $mythicCostFormatted = number_format(BadgeMilestoneService::MYTHIC_BADGE_COST, 0, ',', '.');
        $exclusiveHint = 'Harga '.$exclusiveCostFormatted.' '.BadgeMilestoneService::COIN_NAME.' (1 aktivitas = '.BadgeMilestoneService::COINS_PER_ACTIVITY.' Coin) atau hak eksklusif Developer';
        $mythicHint = 'Harga '.$mythicCostFormatted.' '.BadgeMilestoneService::COIN_NAME.' (1 aktivitas = '.BadgeMilestoneService::COINS_PER_ACTIVITY.' Coin) atau hak eksklusif Developer';

        $exclusiveDefinitions = [
            User::DEVELOPER_BADGE_ELECTRIC => [
                'title' => 'Sparkling Lightning',
                'desc' => 'Sengatan busur petir biru-cyan menyambar dengan percikan listrik.',
                'tier_chip' => 'Eksklusif',
                'unlock_hint' => $exclusiveHint,
            ],
            User::DEVELOPER_BADGE_FLAME => [
                'title' => 'Blazing Ember',
                'desc' => 'Lidah api oranye berkobar dengan percikan bara naik berulang.',
                'tier_chip' => 'Eksklusif',
                'unlock_hint' => $exclusiveHint,
            ],
            User::DEVELOPER_BADGE_OBSIDIAN_GOLD => [
                'title' => 'Royal Obsidian',
                'desc' => 'Gradasi perunggu & emas 24K cair dengan kilatan berlian empat sudut.',
                'tier_chip' => 'Eksklusif',
                'unlock_hint' => $exclusiveHint,
            ],
            User::DEVELOPER_BADGE_ARCTIC_PLATINUM => [
                'title' => 'Arctic Platinum',
                'desc' => 'Gradasi biru gletser & perak beku dengan taburan kristal salju turun.',
                'tier_chip' => 'Eksklusif',
                'unlock_hint' => $exclusiveHint,
            ],
            User::DEVELOPER_BADGE_AMETHYST_CROWN => [
                'title' => 'Amethyst Crown',
                'desc' => 'Gradasi indigo & ungu ametis dengan distorsi gelombang warp dan kilau kristal.',
                'tier_chip' => 'Eksklusif',
                'unlock_hint' => $exclusiveHint,
            ],
            User::DEVELOPER_BADGE_ROSE_TITANIUM => [
                'title' => 'Rose Titanium',
                'desc' => 'Gradasi rose gold & sampanye dengan gelombang sutra dan kelopak kilau melayang.',
                'tier_chip' => 'Eksklusif',
                'unlock_hint' => $exclusiveHint,
            ],
            User::DEVELOPER_BADGE_PKT_COMBO => [
                'title' => 'Solar Aurora',
                'desc' => 'Aurora biru & oranye PKT dengan jilatan korona surya dan bintang pijar yang memancar keluar badge.',
                'tier_chip' => 'Tier Tertinggi',
                'unlock_hint' => $mythicHint,
            ],
            User::DEVELOPER_BADGE_EMERALD_SOVEREIGN => [
                'title' => 'Emerald Sovereign',
                'desc' => 'Zamrud & giok teal dengan gelombang perisai energi mengembang dan kristal melayang di luar badge.',
                'tier_chip' => 'Tier Tertinggi',
                'unlock_hint' => $mythicHint,
            ],
            User::DEVELOPER_BADGE_CRIMSON_ECLIPSE => [
                'title' => 'Crimson Eclipse',
                'desc' => 'Merah rubi gerhana dengan distorsi glitch intens, scanline kromatik, gelombang kejut keluar badge, hingga efek glitch pada foto profil.',
                'tier_chip' => 'Tier Tertinggi',
                'unlock_hint' => $mythicHint,
            ],
        ];

        $options = [];

        foreach ($classicDefinitions as $key => $meta) {
            $options[$key] = new HtmlString(
                '<div class="flex flex-col gap-2 py-0.5">'
                .'<div class="flex items-center justify-between gap-2">'
                .'<span class="font-bold text-sm text-[#10141A] dark:text-white">'.e($meta['title']).'</span>'
                .'<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-200/70 dark:bg-white/[0.08] text-slate-600 dark:text-slate-300">Classic Clean</span>'
                .'</div>'
                .'<span class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">'.e($meta['desc']).'</span>'
                .'<div class="pt-1">'.DeveloperBadgeRenderer::render($key, $roleLabel).'</div>'
                .'</div>'
            );
        }

        foreach ($exclusiveDefinitions as $key => $meta) {
            $userUnlocked = $hasFullAccess || (bool) $user?->canUseBadgeStyle($key);
            $isSelectable = $unlockAllForEditor || $userUnlocked;
            $isMythic = User::isMythicBadgeStyle($key);

            $badgeCost = BadgeMilestoneService::badgeCost($key);
            $badgeCostFormatted = number_format($badgeCost, 0, ',', '.');

            if ($userUnlocked) {
                $chipColor = match ($key) {
                    User::DEVELOPER_BADGE_EMERALD_SOVEREIGN => 'bg-gradient-to-r from-[#065F46] via-[#0D9488] to-[#10B981] text-emerald-50 shadow-xs',
                    User::DEVELOPER_BADGE_CRIMSON_ECLIPSE => 'bg-gradient-to-r from-[#881337] via-[#DC2626] to-[#FB7185] text-rose-50 shadow-xs',
                    User::DEVELOPER_BADGE_PKT_COMBO => 'bg-gradient-to-r from-[#0054A6] via-[#0B67C2] to-[#F47920] text-white shadow-xs',
                    default => 'bg-[#F47920]/15 text-[#F47920] dark:text-orange-300',
                };
                $chipText = $hasFullAccess ? $meta['tier_chip'] : ($isMythic ? 'Tier Tertinggi • Terbuka' : 'Terbuka');
                $statusChip = '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold '.$chipColor.'">'.$chipText.'</span>';
                $lockedNote = '';
            } elseif ($isSelectable) {
                $chipColor = $isMythic
                    ? 'bg-gradient-to-r from-[#0054A6] via-[#0B67C2] to-[#F47920] text-white shadow-xs'
                    : 'bg-amber-500/15 text-amber-700 dark:text-amber-300';
                $statusChip = '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold '.$chipColor.'">'.$meta['tier_chip'].' • Pilih Developer</span>';
                $lockedNote = '<span class="inline-flex items-center gap-1 text-[11px] font-medium text-slate-500 dark:text-slate-400 mt-0.5">Memilih badge ini otomatis membukanya untuk pengguna.</span>';
            } elseif (in_array($key, $claimableBadgeKeys, true)) {
                $claimBtnStyle = match ($key) {
                    User::DEVELOPER_BADGE_EMERALD_SOVEREIGN => 'bg-gradient-to-r from-[#065F46] via-[#0D9488] to-[#10B981] text-white shadow-xs',
                    User::DEVELOPER_BADGE_CRIMSON_ECLIPSE => 'bg-gradient-to-r from-[#881337] via-[#DC2626] to-[#FB7185] text-white shadow-xs',
                    User::DEVELOPER_BADGE_PKT_COMBO => 'bg-gradient-to-r from-[#0054A6] via-[#0B67C2] to-[#F47920] text-white shadow-xs',
                    default => 'bg-[#F47920] hover:bg-[#e06512] text-white shadow-xs',
                };
                $statusChip = '<button type="button" '
                    .'x-on:click.prevent.stop="$wire.mountAction(\'claimBadgeGift\', { badgeStyle: \''.e($key).'\' })" '
                    .'class="pkt-badge-claim-btn inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold transition-all cursor-pointer tabular-nums '.$claimBtnStyle.'">'
                    .$coinChipIcon.'Tukar '.$badgeCostFormatted.' Coin</button>';
                $lockedNote = '<span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#F47920] dark:text-orange-300 mt-0.5">'.$coinChipIcon.'Saldo cukup — klik Tukar '.$badgeCostFormatted.' Coin di atas untuk membuka badge.</span>';
            } else {
                $shortage = max(0, $badgeCost - $coinBalance);
                $neededActivities = (int) ceil($shortage / BadgeMilestoneService::COINS_PER_ACTIVITY);
                $shortageText = ($user && ! $hasFullAccess && $shortage > 0)
                    ? 'Harga '.$badgeCostFormatted.' '.BadgeMilestoneService::COIN_NAME.' (kurang '.number_format($shortage, 0, ',', '.').' Coin / '.number_format($neededActivities, 0, ',', '.').' aktivitas lagi).'
                    : $meta['unlock_hint'];
                $statusChip = '<span class="pkt-badge-locked-chip inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-200/90 dark:bg-white/[0.1] text-slate-600 dark:text-slate-300 tabular-nums" title="'.e($meta['unlock_hint']).'">'.$lockIcon.$badgeCostFormatted.' Coin</span>';
                $lockedNote = '<span class="inline-flex items-center gap-1 text-[11px] font-medium text-slate-500 dark:text-slate-400 mt-0.5">'.$lockIcon.e($shortageText).'</span>';
            }

            $previewLabel = $isSelectable ? $roleLabel : ($isMythic ? 'Tier Tertinggi' : 'Eksklusif');

            $options[$key] = new HtmlString(
                '<div class="flex flex-col gap-2 py-0.5">'
                .'<div class="flex items-center justify-between gap-2">'
                .'<span class="font-bold text-sm text-[#10141A] dark:text-white">'.e($meta['title']).'</span>'
                .$statusChip
                .'</div>'
                .'<span class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">'.e($meta['desc']).'</span>'
                .'<div class="'.($isMythic ? 'py-2.5 px-2' : 'pt-1').' flex items-center gap-2 overflow-visible">'.DeveloperBadgeRenderer::render($key, $previewLabel).'</div>'
                .$lockedNote
                .'</div>'
            );
        }

        return $options;
    }

    public static function resolvePreviewCoverUrl(mixed $coverState, ?User $user): ?string
    {
        if (is_array($coverState)) {
            if ($coverState === []) {
                return null;
            }

            $coverState = reset($coverState);
        }

        if ($coverState instanceof TemporaryUploadedFile) {
            try {
                return $coverState->temporaryUrl();
            } catch (\Throwable) {
                return $user?->getCoverPhotoUrl();
            }
        }

        if (is_string($coverState) && trim($coverState) !== '') {
            if (str_starts_with($coverState, 'http://') || str_starts_with($coverState, 'https://')) {
                return $coverState;
            }

            return Storage::disk('public')->url($coverState);
        }

        return $user?->getCoverPhotoUrl();
    }

    public static function resolvePreviewCoverPosterUrl(mixed $coverState, ?User $user): ?string
    {
        if (is_array($coverState)) {
            if ($coverState === []) {
                return null;
            }

            $coverState = reset($coverState);
        }

        if ($coverState instanceof TemporaryUploadedFile) {
            return null;
        }

        if (is_string($coverState) && trim($coverState) !== '') {
            return ProfileCoverOptimizer::resolvePosterUrl($coverState);
        }

        return $user?->getCoverPosterUrl();
    }

    public static function resolvePreviewAvatarUrl(mixed $avatarState, ?User $user, string $displayName): string
    {
        if (is_array($avatarState)) {
            $avatarState = $avatarState === [] ? null : reset($avatarState);
        }

        if ($avatarState instanceof TemporaryUploadedFile) {
            try {
                return $avatarState->temporaryUrl();
            } catch (\Throwable) {
                // Fall back to persisted avatar
            }
        }

        if (is_string($avatarState) && trim($avatarState) !== '') {
            if (str_starts_with($avatarState, 'http://') || str_starts_with($avatarState, 'https://')) {
                return $avatarState;
            }

            return Storage::disk('public')->url($avatarState);
        }

        return $user?->getFilamentAvatarUrl()
            ?? 'https://ui-avatars.com/api/?name='.urlencode($displayName).'&color=FFFFFF&background=F47920';
    }

    protected static function resolvePreviewRoleLabel(User $user, mixed $rolesState): string
    {
        if (is_array($rolesState) && $rolesState !== []) {
            $roleIds = array_values(array_filter(array_map(
                fn ($id): int => is_numeric($id) ? (int) $id : 0,
                $rolesState
            )));

            if ($roleIds !== []) {
                try {
                    $firstRole = Role::query()->whereIn('id', $roleIds)->value('name');
                    if (is_string($firstRole) && $firstRole !== '') {
                        return $firstRole;
                    }
                } catch (\Throwable) {
                    // Fallback to loaded user roles
                }
            }
        }

        return $user->primaryAnimatedBadgeRole()
            ?? ($user->roles->first()?->name ?? 'User');
    }

    /**
     * Membangun payload HTML segar untuk menyinkronkan avatar topbar dan kartu user menu
     * secara langsung setelah perubahan profil atau badge disimpan tanpa perlu muat ulang halaman.
     *
     * @return array{
     *     user_id: int,
     *     name: string,
     *     npk: string,
     *     has_animated_dev_ring: bool,
     *     trigger_avatar_html: string,
     *     menu_hero_avatar_html: string,
     *     menu_roles_html: string,
     *     menu_cover_html: string
     * }
     */
    public static function topbarSyncPayload(User $user): array
    {
        $freshUser = $user->fresh(['roles']) ?? $user;
        $displayName = (string) ($freshUser->name ?? 'User');
        $avatarUrl = $freshUser->getFilamentAvatarUrl()
            ?? 'https://ui-avatars.com/api/?name='.urlencode($displayName).'&color=FFFFFF&background=F47920';
        $style = $freshUser->resolvedDeveloperBadgeStyle();
        $coverUrl = method_exists($freshUser, 'getCoverPhotoUrl') ? $freshUser->getCoverPhotoUrl() : null;
        $coverPosterUrl = method_exists($freshUser, 'getCoverPosterUrl') ? $freshUser->getCoverPosterUrl() : null;
        $coverPreset = is_string($freshUser->cover_preset ?? null) ? $freshUser->cover_preset : ProfileRewardCatalog::COVER_DEFAULT;

        return [
            'user_id' => (int) $freshUser->getKey(),
            'name' => $displayName,
            'npk' => trim((string) ($freshUser->npk ?? '')),
            'has_animated_dev_ring' => User::isExclusiveBadgeStyle($style),
            'trigger_avatar_html' => DeveloperBadgeRenderer::renderAvatar(
                avatarUrl: $avatarUrl,
                alt: $displayName,
                style: $style,
                imgClasses: 'w-9 h-9 shadow-xs',
                size: 'sm',
                fallbackRingClasses: 'ring-2 ring-slate-200 dark:ring-white/10 rounded-full',
            ),
            'menu_hero_avatar_html' => DeveloperBadgeRenderer::renderAvatar(
                avatarUrl: $avatarUrl,
                alt: $displayName,
                style: $style,
                imgClasses: 'w-12 h-12',
                size: 'md',
                fallbackRingClasses: 'ring-[3px] ring-white dark:ring-[#151B24] rounded-full shadow-md',
            ),
            'menu_roles_html' => DeveloperBadgeRenderer::renderUserRoles($freshUser, 'sm'),
            'menu_cover_html' => ProfileRewardCatalog::renderCoverHtml($coverUrl, $coverPreset, 'Cover', $coverPosterUrl, deferUntilVisible: true),
        ];
    }
}
