<?php

namespace App\Services;

use App\Filament\Pages\EditProfile;
use App\Models\DeliveryOrderReceipt;
use App\Models\GrsRdtv;
use App\Models\InvoicingReceipt;
use App\Models\MonitoringNpk;
use App\Models\User;
use App\Models\WarehouseDeliveryBatch;
use App\Models\WarehouseTransmittal;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Schema;

class BadgeMilestoneService
{
    public const MILESTONE_EXCLUSIVE_STEP = 5000;

    public const MILESTONE_TIER_1 = 1000;

    public const MILESTONE_TIER_2 = 25000;

    public const MILESTONE_TIER_3 = 50000;

    public const TRACK_TOTAL_ACTIVITY = 'total_activity';

    public const TRACK_OPERATOR_DO = 'operator_do';

    public const TRACK_ADMIN_DO_GRS = 'admin_do_grs';

    public const TRACK_ADMIN_BAHAN_BAKU = 'admin_bahan_baku';

    public const TRACK_ADMIN_SPAREPART_WAREHOUSE = 'admin_sparepart_warehouse';

    public const TRACK_SEKRETARIS_DO_WAREHOUSE = self::TRACK_ADMIN_SPAREPART_WAREHOUSE;

    public const TRACK_STAFF_INVOICE = 'staff_invoice';

    /**
     * Daftar role dengan misi Penerimaan DO + GRS/RDTV + Monitoring NPK.
     *
     * @var list<string>
     */
    public const ADMIN_BAHAN_BAKU_ROLES = [
        'Admin Bahan Baku',
        'Staff Bahan Baku',
    ];

    /**
     * Daftar role dengan misi Penerimaan DO + GRS/RDTV + Pengiriman Gudang.
     *
     * @var list<string>
     */
    public const ADMIN_SPAREPART_WAREHOUSE_ROLES = [
        'Admin Sparepart',
        'Staff Sparepart',
        'Sekretaris',
    ];

    /**
     * Daftar role dengan misi Penerimaan DO + Penerbitan GRS/RDTV.
     *
     * @var list<string>
     */
    public const ADMIN_DO_GRS_ROLES = [
        'Admin Chemical',
        'Staff Chemical',
    ];

    /**
     * Menentukan profil misi pengguna berdasarkan role aktifnya.
     *
     * @return array{
     *     track: string,
     *     role_label: string,
     *     mission_title: string,
     *     mission_description: string,
     *     unit_label: string
     * }
     */
    public function resolveMissionProfile(User $user): array
    {
        $roleNames = [];

        try {
            $roleNames = $user->relationLoaded('roles')
                ? $user->roles->pluck('name')->map(fn ($name): string => (string) $name)->all()
                : $user->roles()->pluck('name')->map(fn ($name): string => (string) $name)->all();
        } catch (\Throwable) {
            $roleNames = [];
        }

        $displayRole = $roleNames[0] ?? 'Pengguna';

        return [
            'track' => self::TRACK_TOTAL_ACTIVITY,
            'role_label' => $displayRole,
            'mission_title' => 'Misi Total Aktivitas Sistem',
            'mission_description' => 'Kumpulkan total aktivitas operasional lintas modul (Penerimaan & GRS, Gudang & MIR, serta Invoice & Monitoring) untuk membuka hadiah badge eksklusif dan tier tertinggi.',
            'unit_label' => 'Aktivitas',
        ];
    }

    /**
     * Menghitung total penerimaan DO yang diselesaikan oleh seorang pengguna (sebagai pembuat atau penerima).
     */
    public function countUserDeliveryOrderReceipts(User $user): int
    {
        $userId = (int) $user->getKey();
        if ($userId <= 0) {
            return 0;
        }

        try {
            if (! Schema::hasTable('delivery_order_receipts')) {
                return 0;
            }

            return DeliveryOrderReceipt::query()
                ->where(fn ($query) => $query->where('created_by', $userId)->orWhere('received_by', $userId))
                ->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Menghitung total GRS/RDTV yang diterbitkan oleh seorang pengguna.
     */
    public function countUserGrsRdtvs(User $user): int
    {
        $userId = (int) $user->getKey();
        if ($userId <= 0) {
            return 0;
        }

        try {
            if (! Schema::hasTable('grs_rdtvs')) {
                return 0;
            }

            return GrsRdtv::query()->where('created_by', $userId)->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Menghitung total dokumen invoice yang ditangani pengguna sebagai PIC.
     */
    public function countUserHandledInvoices(User $user): int
    {
        $userId = (int) $user->getKey();
        if ($userId <= 0) {
            return 0;
        }

        try {
            if (! Schema::hasTable('invoicing_receipts')) {
                return 0;
            }

            return InvoicingReceipt::query()->where('pic_id', $userId)->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Menghitung total pengiriman gudang yang diproses pengguna (Transmittal Gudang dan Master Pengiriman MB51).
     */
    public function countUserWarehouseDeliveries(User $user): int
    {
        $userId = (int) $user->getKey();
        if ($userId <= 0) {
            return 0;
        }

        $total = 0;

        try {
            if (Schema::hasTable('warehouse_transmittals')) {
                $total += WarehouseTransmittal::query()->where('created_by', $userId)->count();
            }
        } catch (\Throwable) {
            // Abaikan jika tabel belum tersedia pada skema parsial.
        }

        try {
            if (Schema::hasTable('warehouse_delivery_batches')) {
                $total += WarehouseDeliveryBatch::query()->where('uploaded_by', $userId)->count();
            }
        } catch (\Throwable) {
            // Abaikan jika tabel belum tersedia pada skema parsial.
        }

        return $total;
    }

    /**
     * Menghitung total catatan Monitoring NPK yang dibuat oleh seorang pengguna.
     */
    public function countUserMonitoringNpks(User $user): int
    {
        $userId = (int) $user->getKey();
        if ($userId <= 0) {
            return 0;
        }

        try {
            if (! Schema::hasTable('monitoring_npks')) {
                return 0;
            }

            return MonitoringNpk::query()->where('created_by', $userId)->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Menghitung skor misi berdasarkan Total Aktivitas lintas modul (sinkron dengan UserActivityLogService).
     *
     * @return array{
     *     total: int,
     *     receiving_grs_count: int,
     *     warehouse_mir_count: int,
     *     invoice_monitoring_count: int,
     *     do_count: int,
     *     grs_count: int,
     *     invoice_count: int,
     *     warehouse_count: int,
     *     npk_count: int,
     *     breakdown_text: ?string
     * }
     */
    public function calculateMissionCount(User $user, string $track = self::TRACK_TOTAL_ACTIVITY): array
    {
        $summary = app(UserActivityLogService::class)->getSummaryCounts($user);
        $total = (int) ($summary['total'] ?? 0);
        $receivingGrs = (int) ($summary['receiving_grs'] ?? 0);
        $warehouseMir = (int) ($summary['warehouse_mir'] ?? 0);
        $invoiceMonitoring = (int) ($summary['invoice_monitoring'] ?? 0);

        return [
            'total' => $total,
            'receiving_grs_count' => $receivingGrs,
            'warehouse_mir_count' => $warehouseMir,
            'invoice_monitoring_count' => $invoiceMonitoring,
            'do_count' => $receivingGrs,
            'grs_count' => 0,
            'invoice_count' => $invoiceMonitoring,
            'warehouse_count' => $warehouseMir,
            'npk_count' => 0,
            'breakdown_text' => number_format($receivingGrs, 0, ',', '.').' Penerimaan & GRS • '
                .number_format($warehouseMir, 0, ',', '.').' Gudang & MIR • '
                .number_format($invoiceMonitoring, 0, ',', '.').' Invoice & Monitoring',
        ];
    }

    /**
     * Daftar target milestone untuk seluruh 6 badge Eksklusif:
     * Slot 1 pada 1.000, lalu slot 2..6 pada setiap kelipatan 5.000 (5.000, 10.000, 15.000, 20.000, 25.000).
     *
     * @return list<int>
     */
    public function exclusiveMilestoneTargets(): array
    {
        $count = count(User::standardExclusiveBadgeOptions());
        if ($count <= 0) {
            return [];
        }

        $targets = [self::MILESTONE_TIER_1];

        for ($i = 1; $i < $count; $i++) {
            $targets[] = $i * self::MILESTONE_EXCLUSIVE_STEP;
        }

        return $targets;
    }

    /**
     * Mengembalikan status progres misi sesuai role, daftar hadiah yang siap diklaim, serta detail milestone.
     *
     * @return array{
     *     track: string,
     *     role_label: string,
     *     mission_title: string,
     *     mission_description: string,
     *     unit_label: string,
     *     mission_count: int,
     *     do_count: int,
     *     breakdown_text: ?string,
     *     exclusive_step: int,
     *     earned_standard_slots: int,
     *     total_standard_slots: int,
     *     has_full_access: bool,
     *     claimed_badges: list<string>,
     *     pending_choice_slots: int,
     *     claimable_choice_badges: list<string>,
     *     claimable_mythic_badges: list<string>,
     *     can_claim_solar_aurora: bool,
     *     has_any_pending_gift: bool,
     *     milestones: list<array{
     *         key: string,
     *         target: int,
     *         title: string,
     *         reward_label: string,
     *         reached: bool,
     *         completed: bool,
     *         percent: float
     *     }>
     * }
     */
    public function getProgress(User $user, ?int $doCountOverride = null): array
    {
        $profile = $this->resolveMissionProfile($user);
        $metrics = $doCountOverride !== null
            ? [
                'total' => $doCountOverride,
                'do_count' => $doCountOverride,
                'grs_count' => 0,
                'invoice_count' => 0,
                'warehouse_count' => 0,
                'npk_count' => 0,
                'breakdown_text' => null,
            ]
            : $this->calculateMissionCount($user, $profile['track']);

        $missionCount = $metrics['total'];
        $hasFullAccess = $user->hasFullExclusiveBadgeAccess();
        $claimedBadges = $user->claimedExclusiveBadges();

        $standardExclusiveKeys = array_keys(User::standardExclusiveBadgeOptions());
        $exclusiveTargets = $this->exclusiveMilestoneTargets();
        $totalStandardCount = count($standardExclusiveKeys);
        $claimedStandardBadges = array_values(array_intersect($claimedBadges, $standardExclusiveKeys));

        // Slot 1 terbuka di 1.000, lalu slot 2..6 masing-masing di 5.000, 10.000, 15.000, 20.000, 25.000
        $earnedStandardSlots = 0;
        foreach ($exclusiveTargets as $target) {
            if ($missionCount >= $target) {
                $earnedStandardSlots++;
            }
        }

        $pendingChoiceSlots = $hasFullAccess
            ? 0
            : max(0, $earnedStandardSlots - count($claimedStandardBadges));

        $claimableChoiceBadges = $pendingChoiceSlots > 0
            ? array_values(array_diff($standardExclusiveKeys, $claimedStandardBadges))
            : [];

        // Misi 50.000: buka 3 badge Tier Tertinggi (Solar Aurora, Emerald Sovereign, Crimson Eclipse)
        $mythicKeys = array_keys(User::mythicBadgeOptions());
        $claimedMythicBadges = array_values(array_intersect($claimedBadges, $mythicKeys));
        $claimableMythicBadges = (! $hasFullAccess && $missionCount >= self::MILESTONE_TIER_3)
            ? array_values(array_diff($mythicKeys, $claimedMythicBadges))
            : [];
        $canClaimSolarAurora = in_array(User::DEVELOPER_BADGE_PKT_COMBO, $claimableMythicBadges, true);

        $unit = $profile['unit_label'];
        $mythicNames = implode(', ', User::mythicBadgeOptions());

        $claimedStandardCount = count($claimedStandardBadges);
        $tier1Reached = $hasFullAccess || $missionCount >= self::MILESTONE_TIER_1;
        $tier1Completed = $hasFullAccess || $claimedStandardCount >= 1;

        // 5 tahap kelipatan 5.000 (5.000, 10.000, 15.000, 20.000, 25.000) untuk 5 badge Eksklusif berikutnya
        $stepSize = self::MILESTONE_EXCLUSIVE_STEP;
        $totalStepStages = max(1, $totalStandardCount - 1);
        $completedStepStages = $hasFullAccess
            ? $totalStepStages
            : min($totalStepStages, intdiv(max(0, $missionCount), $stepSize));
        $currentStepProgress = $completedStepStages >= $totalStepStages
            ? $stepSize
            : (max(0, $missionCount) % $stepSize);
        $claimedStepStages = max(0, $claimedStandardCount - 1);
        $stepHasUnclaimed = ! $hasFullAccess && $completedStepStages > $claimedStepStages;
        $stepAllCompleted = $hasFullAccess || $claimedStandardCount >= $totalStandardCount;
        $stepProgressPill = number_format($currentStepProgress, 0, ',', '.')
            .'/'.number_format($stepSize, 0, ',', '.')
            .' dari '.$completedStepStages.'/'.$totalStepStages;

        $milestones = [
            [
                'key' => (string) self::MILESTONE_TIER_1,
                'target' => self::MILESTONE_TIER_1,
                'title' => 'Misi '.number_format(self::MILESTONE_TIER_1, 0, ',', '.').' '.$unit,
                'reward_label' => $tier1Completed
                    ? "Hadiah badge Eksklusif pertama (1.000 {$unit}) telah diklaim."
                    : "Hadiah Pilih 1 badge Eksklusif pertama saat mencapai 1.000 {$unit}.",
                'reached' => $tier1Reached,
                'completed' => $tier1Completed,
                'percent' => $hasFullAccess ? 100.0 : min(100.0, round(($missionCount / self::MILESTONE_TIER_1) * 100, 1)),
                'progress_pill' => null,
            ],
            [
                'key' => (string) self::MILESTONE_TIER_2,
                'target' => $stepSize,
                'title' => 'Koleksi Kelipatan 5.000 '.$unit,
                'reward_label' => "Setiap 5.000 {$unit} membuka 1 badge Eksklusif tambahan ({$claimedStandardCount}/{$totalStandardCount} terbuka).",
                'reached' => $stepHasUnclaimed || $stepAllCompleted,
                'completed' => $stepAllCompleted,
                'percent' => ($hasFullAccess || $completedStepStages >= $totalStepStages)
                    ? 100.0
                    : min(100.0, round(($currentStepProgress / $stepSize) * 100, 1)),
                'progress_pill' => $stepProgressPill,
            ],
            [
                'key' => (string) self::MILESTONE_TIER_3,
                'target' => self::MILESTONE_TIER_3,
                'title' => 'Misi Tertinggi 50.000 '.$unit,
                'reward_label' => "Hadiah Tier Tertinggi (3 Badge): {$mythicNames}",
                'reached' => $hasFullAccess || $missionCount >= self::MILESTONE_TIER_3,
                'completed' => $hasFullAccess || count($claimedMythicBadges) >= count($mythicKeys),
                'percent' => $hasFullAccess ? 100.0 : min(100.0, round(($missionCount / self::MILESTONE_TIER_3) * 100, 1)),
                'progress_pill' => null,
            ],
        ];

        return [
            'track' => $profile['track'],
            'role_label' => $profile['role_label'],
            'mission_title' => $profile['mission_title'],
            'mission_description' => $profile['mission_description'],
            'unit_label' => $unit,
            'mission_count' => $missionCount,
            'do_count' => $missionCount,
            'breakdown_text' => $metrics['breakdown_text'],
            'exclusive_step' => self::MILESTONE_EXCLUSIVE_STEP,
            'earned_standard_slots' => $earnedStandardSlots,
            'total_standard_slots' => $totalStandardCount,
            'has_full_access' => $hasFullAccess,
            'claimed_badges' => $claimedBadges,
            'pending_choice_slots' => $pendingChoiceSlots,
            'claimable_choice_badges' => $claimableChoiceBadges,
            'claimable_mythic_badges' => $claimableMythicBadges,
            'can_claim_solar_aurora' => $canClaimSolarAurora,
            'has_any_pending_gift' => $claimableChoiceBadges !== [] || $claimableMythicBadges !== [],
            'milestones' => $milestones,
        ];
    }

    /**
     * Memeriksa pencapaian misi untuk daftar user ID dan mengirim notifikasi hadiah jika baru tercapai.
     *
     * @param  list<int|string|null>  $userIds
     */
    public function syncMilestonesForUsers(array $userIds): void
    {
        $uniqueIds = array_values(array_unique(array_filter(array_map(
            fn ($id): int => is_numeric($id) ? (int) $id : 0,
            $userIds
        ))));

        if ($uniqueIds === []) {
            return;
        }

        try {
            $users = User::query()->with('roles')->whereIn('id', $uniqueIds)->get();
            foreach ($users as $user) {
                $this->syncMilestonesAndNotify($user);
            }
        } catch (\Throwable) {
            // Jangan sampai pengecekan hadiah mengganggu penyimpanan transaksi utama.
        }
    }

    /**
     * Memeriksa apakah user baru mencapai milestone 1.000 / 5.000 / 50.000 sesuai role dan mengirim Gift Notification sekali per tier.
     *
     * @return list<string> Daftar key milestone yang baru dikirim notifikasinya
     */
    public function syncMilestonesAndNotify(User $user, ?int $doCountOverride = null): array
    {
        if ($user->hasFullExclusiveBadgeAccess()) {
            return [];
        }

        $progress = $this->getProgress($user, $doCountOverride);
        $count = $progress['mission_count'];
        $unit = $progress['unit_label'];
        $alreadyNotified = is_array($user->badge_milestone_notified)
            ? array_values(array_unique(array_map('strval', $user->badge_milestone_notified)))
            : [];

        $newlyNotified = [];
        $profileUrl = $this->resolveProfileUrl();

        // Kelipatan 5.000 (5.000, 10.000, 15.000, 20.000, 25.000, 30.000): masing-masing buka 1 badge Eksklusif
        $exclusiveTargets = $this->exclusiveMilestoneTargets();
        $totalExclusiveSlots = count($exclusiveTargets);

        foreach ($exclusiveTargets as $index => $target) {
            $milestoneKey = (string) $target;
            if ($count >= $target && ! in_array($milestoneKey, $alreadyNotified, true)) {
                $alreadyNotified[] = $milestoneKey;
                $newlyNotified[] = $milestoneKey;
                $slotNumber = $index + 1;
                $formattedTarget = number_format($target, 0, ',', '.');

                $this->sendGiftNotification(
                    user: $user,
                    title: "Hadiah Misi {$formattedTarget} {$unit}",
                    body: 'Selamat '.$user->name.'! Anda telah mencapai '.number_format($count, 0, ',', '.')." {$unit}. Ambil hadiah di Pengaturan Profil untuk memilih 1 badge Eksklusif (Slot {$slotNumber} dari {$totalExclusiveSlots}).",
                    profileUrl: $profileUrl,
                );
            }
        }

        // Tier 3: 50.000 (Tier Tertinggi: Solar Aurora, Emerald Sovereign, Crimson Eclipse)
        $tier3Key = (string) self::MILESTONE_TIER_3;
        if ($count >= self::MILESTONE_TIER_3 && ! in_array($tier3Key, $alreadyNotified, true)) {
            $alreadyNotified[] = $tier3Key;
            $newlyNotified[] = $tier3Key;
            $mythicList = implode(', ', User::mythicBadgeOptions());
            $this->sendGiftNotification(
                user: $user,
                title: "Hadiah Tier Tertinggi: 50.000 {$unit}",
                body: 'Pencapaian luar biasa, '.$user->name.'! Anda telah mencapai '.number_format($count, 0, ',', '.')." {$unit} dan berhak mengklaim 3 badge Tier Tertinggi ({$mythicList}).",
                profileUrl: $profileUrl,
            );
        }

        if ($newlyNotified !== []) {
            try {
                if (Schema::hasColumn('users', 'badge_milestone_notified')) {
                    $user->forceFill(['badge_milestone_notified' => array_values(array_unique($alreadyNotified))])->save();
                }
            } catch (\Throwable) {
                // Abaikan jika skema parsial pada test lama belum punya kolom ini.
            }
        }

        return $newlyNotified;
    }

    /**
     * Mengklaim hadiah badge eksklusif atau tier tertinggi berdasarkan pencapaian misi role pengguna.
     */
    public function claimGiftBadge(User $user, string $badgeStyle, ?int $doCountOverride = null): bool
    {
        if (! User::isExclusiveBadgeStyle($badgeStyle)) {
            return false;
        }

        if ($user->hasFullExclusiveBadgeAccess()) {
            return false;
        }

        $progress = $this->getProgress($user, $doCountOverride);

        $isEligible = match (true) {
            User::isStandardExclusiveBadgeStyle($badgeStyle) => in_array($badgeStyle, $progress['claimable_choice_badges'], true),
            User::isMythicBadgeStyle($badgeStyle) => in_array($badgeStyle, $progress['claimable_mythic_badges'], true),
            default => false,
        };

        if (! $isEligible) {
            return false;
        }

        $updatedUnlocked = array_values(array_unique([
            ...$progress['claimed_badges'],
            $badgeStyle,
        ]));

        $user->forceFill([
            'unlocked_exclusive_badges' => $updatedUnlocked,
            'developer_badge_style' => $badgeStyle,
        ])->save();

        UserBadgeRenderer::flushCache();

        return true;
    }

    protected function sendGiftNotification(User $user, string $title, string $body, string $profileUrl): void
    {
        try {
            if (! Schema::hasTable('notifications')) {
                return;
            }

            Notification::make()
                ->title($title)
                ->body($body)
                ->icon('heroicon-o-gift')
                ->iconColor('warning')
                ->actions([
                    Action::make('claim_badge_gift')
                        ->label('Ambil Hadiah Badge')
                        ->button()
                        ->color('warning')
                        ->url($profileUrl),
                ])
                ->sendToDatabase($user);
        } catch (\Throwable) {
            // Pastikan pengiriman notifikasi tidak pernah memblokir transaksi utama.
        }
    }

    protected function resolveProfileUrl(): string
    {
        try {
            $base = filament()->getProfileUrl() ?? EditProfile::getUrl();
        } catch (\Throwable) {
            $base = url('/admin/profile');
        }

        return $base.(str_contains($base, '?') ? '&' : '?').'tab=gaya-badge';
    }
}
