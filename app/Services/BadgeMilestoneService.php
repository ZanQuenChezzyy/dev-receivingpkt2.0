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
    public const COIN_NAME = 'Mokondo Coin';

    public const COINS_PER_ACTIVITY = 25;

    public const EXCLUSIVE_BADGE_COST = 30000;

    public const MYTHIC_BADGE_COST = 60000;

    public const MILESTONE_EXCLUSIVE_STEP = 5000;

    public const MILESTONE_TIER_1 = 1000;

    public const MILESTONE_TIER_2 = 25000;

    public const MILESTONE_TIER_3 = 50000;

    public static function badgeCost(string $badgeStyle): int
    {
        if (User::isMythicBadgeStyle($badgeStyle)) {
            return self::MYTHIC_BADGE_COST;
        }

        if (User::isStandardExclusiveBadgeStyle($badgeStyle)) {
            return self::EXCLUSIVE_BADGE_COST;
        }

        return 0;
    }

    public static function coinsFromActivities(int $activityCount): int
    {
        return max(0, $activityCount) * self::COINS_PER_ACTIVITY;
    }

    /**
     * Menghitung ringkasan saldo Mokondo Coin seorang pengguna dari total aktivitas.
     *
     * @return array{
     *     activity_count: int,
     *     earned_coins: int,
     *     spent_coins: int,
     *     coin_balance: int,
     *     coins_per_activity: int,
     *     exclusive_badge_cost: int,
     *     mythic_badge_cost: int
     * }
     */
    public function getCoinSummary(User $user, ?int $activityCountOverride = null): array
    {
        $activityCount = $activityCountOverride !== null
            ? max(0, $activityCountOverride)
            : (int) (app(UserActivityLogService::class)->getSummaryCounts($user)['total'] ?? 0);

        $earnedCoins = self::coinsFromActivities($activityCount);
        $spentCoins = max(0, (int) ($user->mokondo_coins_spent ?? 0));
        $coinBalance = max(0, $earnedCoins - $spentCoins);

        return [
            'activity_count' => $activityCount,
            'earned_coins' => $earnedCoins,
            'spent_coins' => $spentCoins,
            'coin_balance' => $coinBalance,
            'coins_per_activity' => self::COINS_PER_ACTIVITY,
            'exclusive_badge_cost' => self::EXCLUSIVE_BADGE_COST,
            'mythic_badge_cost' => self::MYTHIC_BADGE_COST,
        ];
    }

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

        $exclusiveCostLabel = number_format(self::EXCLUSIVE_BADGE_COST, 0, ',', '.');
        $mythicCostLabel = number_format(self::MYTHIC_BADGE_COST, 0, ',', '.');

        return [
            'track' => self::TRACK_TOTAL_ACTIVITY,
            'role_label' => $displayRole,
            'mission_title' => 'Sistem Poin '.self::COIN_NAME,
            'mission_description' => 'Setiap 1 aktivitas operasional bernilai '.self::COINS_PER_ACTIVITY.' '.self::COIN_NAME.'. Tukarkan saldo koin untuk membuka Badge Eksklusif ('.$exclusiveCostLabel.' Coin) atau Badge Tier Tertinggi ('.$mythicCostLabel.' Coin).',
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

        if (($summary['scope'] ?? 'receiving') === 'planning_non_sp') {
            $planningPr = (int) ($summary['planning_pr'] ?? 0);
            $planningMrSr = (int) ($summary['planning_mr_sr'] ?? 0);
            $planningClarifStock = (int) ($summary['planning_clarification_stock'] ?? 0);

            return [
                'total' => $total,
                'receiving_grs_count' => 0,
                'warehouse_mir_count' => 0,
                'invoice_monitoring_count' => 0,
                'do_count' => $planningPr,
                'grs_count' => 0,
                'invoice_count' => $planningClarifStock,
                'warehouse_count' => $planningMrSr,
                'npk_count' => 0,
                'breakdown_text' => number_format($planningPr, 0, ',', '.').' Pusat PR & Approval • '
                    .number_format($planningMrSr, 0, ',', '.').' MR/SR & PI • '
                    .number_format($planningClarifStock, 0, ',', '.').' Klarifikasi & Stok',
            ];
        }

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
                'total' => max(0, $doCountOverride),
                'do_count' => max(0, $doCountOverride),
                'grs_count' => 0,
                'invoice_count' => 0,
                'warehouse_count' => 0,
                'npk_count' => 0,
                'breakdown_text' => null,
            ]
            : $this->calculateMissionCount($user, $profile['track']);

        $missionCount = (int) $metrics['total'];
        $hasFullAccess = $user->hasFullExclusiveBadgeAccess();
        $claimedBadges = $user->claimedExclusiveBadges();

        $earnedCoins = self::coinsFromActivities($missionCount);
        $spentCoins = max(0, (int) ($user->mokondo_coins_spent ?? 0));
        $coinBalance = max(0, $earnedCoins - $spentCoins);

        $standardExclusiveKeys = array_keys(User::standardExclusiveBadgeOptions());
        $totalStandardCount = count($standardExclusiveKeys);
        $claimedStandardBadges = array_values(array_intersect($claimedBadges, $standardExclusiveKeys));
        $claimedStandardCount = count($claimedStandardBadges);
        $unclaimedStandardBadges = array_values(array_diff($standardExclusiveKeys, $claimedStandardBadges));
        $allStandardClaimed = $claimedStandardCount >= $totalStandardCount;

        $mythicKeys = array_keys(User::mythicBadgeOptions());
        $totalMythicCount = count($mythicKeys);
        $claimedMythicBadges = array_values(array_intersect($claimedBadges, $mythicKeys));
        $claimedMythicCount = count($claimedMythicBadges);
        $unclaimedMythicBadges = array_values(array_diff($mythicKeys, $claimedMythicBadges));
        $allMythicClaimed = $claimedMythicCount >= $totalMythicCount;

        $affordableStandardCount = $hasFullAccess
            ? 0
            : min(count($unclaimedStandardBadges), intdiv($coinBalance, self::EXCLUSIVE_BADGE_COST));

        $affordableMythicCount = $hasFullAccess
            ? 0
            : min(count($unclaimedMythicBadges), intdiv($coinBalance, self::MYTHIC_BADGE_COST));

        $claimableChoiceBadges = (! $hasFullAccess && $coinBalance >= self::EXCLUSIVE_BADGE_COST)
            ? $unclaimedStandardBadges
            : [];

        $claimableMythicBadges = (! $hasFullAccess && $coinBalance >= self::MYTHIC_BADGE_COST)
            ? $unclaimedMythicBadges
            : [];

        $canClaimSolarAurora = in_array(User::DEVELOPER_BADGE_PKT_COMBO, $claimableMythicBadges, true);

        $unit = $profile['unit_label'];
        $mythicNames = implode(', ', User::mythicBadgeOptions());

        $standardPercent = ($hasFullAccess || $allStandardClaimed)
            ? 100.0
            : min(100.0, round(($coinBalance / self::EXCLUSIVE_BADGE_COST) * 100, 1));

        $standardPill = match (true) {
            $hasFullAccess || $allStandardClaimed => "Semua Terbuka ({$totalStandardCount}/{$totalStandardCount})",
            $affordableStandardCount > 0 => "Bisa Tukar {$affordableStandardCount} Badge",
            default => number_format($coinBalance, 0, ',', '.').' / '.number_format(self::EXCLUSIVE_BADGE_COST, 0, ',', '.').' Coin',
        };

        $mythicPercent = ($hasFullAccess || $allMythicClaimed)
            ? 100.0
            : min(100.0, round(($coinBalance / self::MYTHIC_BADGE_COST) * 100, 1));

        $mythicPill = match (true) {
            $hasFullAccess || $allMythicClaimed => "Semua Terbuka ({$totalMythicCount}/{$totalMythicCount})",
            $affordableMythicCount > 0 => "Bisa Tukar {$affordableMythicCount} Badge",
            default => number_format($coinBalance, 0, ',', '.').' / '.number_format(self::MYTHIC_BADGE_COST, 0, ',', '.').' Coin',
        };

        $exclusiveCostFormatted = number_format(self::EXCLUSIVE_BADGE_COST, 0, ',', '.');
        $exclusiveActivitiesFormatted = number_format((int) ceil(self::EXCLUSIVE_BADGE_COST / self::COINS_PER_ACTIVITY), 0, ',', '.');
        $mythicCostFormatted = number_format(self::MYTHIC_BADGE_COST, 0, ',', '.');
        $mythicActivitiesFormatted = number_format((int) ceil(self::MYTHIC_BADGE_COST / self::COINS_PER_ACTIVITY), 0, ',', '.');

        $milestones = [
            [
                'key' => 'coin_'.self::EXCLUSIVE_BADGE_COST,
                'target' => self::EXCLUSIVE_BADGE_COST,
                'title' => 'Badge Eksklusif ('.$exclusiveCostFormatted.' '.self::COIN_NAME.')',
                'reward_label' => 'Harga '.$exclusiveCostFormatted.' '.self::COIN_NAME.' per badge (setara '.$exclusiveActivitiesFormatted.' aktivitas) • '.$claimedStandardCount.'/'.$totalStandardCount.' badge terbuka.',
                'reached' => $hasFullAccess || $allStandardClaimed || $coinBalance >= self::EXCLUSIVE_BADGE_COST,
                'completed' => $hasFullAccess || $allStandardClaimed,
                'percent' => $standardPercent,
                'progress_pill' => $standardPill,
            ],
            [
                'key' => 'coin_'.self::MYTHIC_BADGE_COST,
                'target' => self::MYTHIC_BADGE_COST,
                'title' => 'Badge Tier Tertinggi ('.$mythicCostFormatted.' '.self::COIN_NAME.')',
                'reward_label' => 'Harga '.$mythicCostFormatted.' '.self::COIN_NAME.' per badge (setara '.$mythicActivitiesFormatted.' aktivitas): '.$mythicNames.' • '.$claimedMythicCount.'/'.$totalMythicCount.' terbuka.',
                'reached' => $hasFullAccess || $allMythicClaimed || $coinBalance >= self::MYTHIC_BADGE_COST,
                'completed' => $hasFullAccess || $allMythicClaimed,
                'percent' => $mythicPercent,
                'progress_pill' => $mythicPill,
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
            'coin_name' => self::COIN_NAME,
            'coins_per_activity' => self::COINS_PER_ACTIVITY,
            'exclusive_badge_cost' => self::EXCLUSIVE_BADGE_COST,
            'mythic_badge_cost' => self::MYTHIC_BADGE_COST,
            'earned_coins' => $earnedCoins,
            'spent_coins' => $spentCoins,
            'coin_balance' => $coinBalance,
            'affordable_standard_count' => $affordableStandardCount,
            'affordable_mythic_count' => $affordableMythicCount,
            'unclaimed_standard_count' => count($unclaimedStandardBadges),
            'unclaimed_mythic_count' => count($unclaimedMythicBadges),
            'exclusive_step' => self::MILESTONE_EXCLUSIVE_STEP,
            'earned_standard_slots' => $claimedStandardCount + $affordableStandardCount,
            'total_standard_slots' => $totalStandardCount,
            'has_full_access' => $hasFullAccess,
            'claimed_badges' => $claimedBadges,
            'pending_choice_slots' => $affordableStandardCount,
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
     * Memeriksa apakah saldo Mokondo Coin pengguna mencapai ambang penukaran (1.000 / 30.000 Coin) dan mengirim notifikasi sekali per ambang.
     *
     * @return list<string> Daftar key ambang koin yang baru dikirim notifikasinya
     */
    public function syncMilestonesAndNotify(User $user, ?int $doCountOverride = null): array
    {
        if ($user->hasFullExclusiveBadgeAccess()) {
            return [];
        }

        $progress = $this->getProgress($user, $doCountOverride);
        $coinBalance = (int) $progress['coin_balance'];
        $alreadyNotified = is_array($user->badge_milestone_notified)
            ? array_values(array_unique(array_map('strval', $user->badge_milestone_notified)))
            : [];

        $newlyNotified = [];
        $profileUrl = $this->resolveProfileUrl($user);

        $exclusiveCostFormatted = number_format(self::EXCLUSIVE_BADGE_COST, 0, ',', '.');
        $mythicCostFormatted = number_format(self::MYTHIC_BADGE_COST, 0, ',', '.');

        // Ambang Badge Eksklusif: cukup untuk menukar 1 Badge Eksklusif
        $exclusiveKey = 'coin_'.self::EXCLUSIVE_BADGE_COST;
        if (
            $coinBalance >= self::EXCLUSIVE_BADGE_COST
            && (int) $progress['unclaimed_standard_count'] > 0
            && ! in_array($exclusiveKey, $alreadyNotified, true)
        ) {
            $alreadyNotified[] = $exclusiveKey;
            $newlyNotified[] = $exclusiveKey;

            $this->sendGiftNotification(
                user: $user,
                title: 'Saldo '.self::COIN_NAME.' Siap Ditukar ('.$exclusiveCostFormatted.' Coin)',
                body: 'Selamat '.$user->name.'! Saldo Anda saat ini '.number_format($coinBalance, 0, ',', '.').' '.self::COIN_NAME.'. Tukarkan '.$exclusiveCostFormatted.' '.self::COIN_NAME.' di Pengaturan Profil untuk membuka Badge Eksklusif pilihan Anda.',
                profileUrl: $profileUrl,
            );
        }

        // Ambang Badge Tier Tertinggi: cukup untuk menukar 1 Badge Tier Tertinggi
        $mythicKey = 'coin_'.self::MYTHIC_BADGE_COST;
        if (
            $coinBalance >= self::MYTHIC_BADGE_COST
            && (int) $progress['unclaimed_mythic_count'] > 0
            && ! in_array($mythicKey, $alreadyNotified, true)
        ) {
            $alreadyNotified[] = $mythicKey;
            $newlyNotified[] = $mythicKey;
            $mythicList = implode(', ', User::mythicBadgeOptions());

            $this->sendGiftNotification(
                user: $user,
                title: 'Saldo '.self::COIN_NAME.' Mencapai '.$mythicCostFormatted.' Coin',
                body: 'Pencapaian luar biasa, '.$user->name.'! Saldo Anda mencapai '.number_format($coinBalance, 0, ',', '.').' '.self::COIN_NAME.' dan dapat ditukar dengan Badge Tier Tertinggi ('.$mythicList.').',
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
     * Menukarkan saldo Mokondo Coin untuk membuka badge Eksklusif (1.000 Coin) atau Tier Tertinggi (30.000 Coin).
     */
    public function claimGiftBadge(User $user, string $badgeStyle, ?int $doCountOverride = null): bool
    {
        if (! User::isExclusiveBadgeStyle($badgeStyle)) {
            return false;
        }

        if ($user->hasFullExclusiveBadgeAccess()) {
            return false;
        }

        $cost = self::badgeCost($badgeStyle);
        if ($cost <= 0) {
            return false;
        }

        $progress = $this->getProgress($user, $doCountOverride);

        if (in_array($badgeStyle, $progress['claimed_badges'], true)) {
            return false;
        }

        if ((int) $progress['coin_balance'] < $cost) {
            return false;
        }

        $updatedUnlocked = array_values(array_unique([
            ...$progress['claimed_badges'],
            $badgeStyle,
        ]));

        $attributes = [
            'unlocked_exclusive_badges' => $updatedUnlocked,
            'developer_badge_style' => $badgeStyle,
        ];

        if (Schema::hasColumn('users', 'mokondo_coins_spent')) {
            $attributes['mokondo_coins_spent'] = (int) $progress['spent_coins'] + $cost;
        }

        $user->forceFill($attributes)->save();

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
                        ->label('Tukar '.self::COIN_NAME)
                        ->button()
                        ->color('warning')
                        ->url($profileUrl),
                ])
                ->sendToDatabase($user);
        } catch (\Throwable) {
            // Pastikan pengiriman notifikasi tidak pernah memblokir transaksi utama.
        }
    }

    protected function resolveProfileUrl(?User $user = null): string
    {
        try {
            if ($user instanceof User) {
                $portalAccess = app(PortalAccessService::class);
                $isPlanningOnly = $portalAccess->canAccessPanel($user, PortalAccessService::PANEL_PLANNING_NON_SP)
                    && ! $portalAccess->canAccessPanel($user, PortalAccessService::PANEL_RECEIVING);

                if ($isPlanningOnly) {
                    $base = url('/perencanaan-non-sp/profile');

                    return $base.(str_contains($base, '?') ? '&' : '?').'tab=gaya-badge';
                }
            }

            $base = filament()->getProfileUrl() ?? EditProfile::getUrl();
        } catch (\Throwable) {
            $base = url('/receiving/profile');
        }

        return $base.(str_contains($base, '?') ? '&' : '?').'tab=gaya-badge';
    }
}
