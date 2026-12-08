<?php

namespace App\Services;

use App\Filament\Pages\MemberProfile;
use App\Models\User;
use App\Models\UserAppreciation;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UserProfileGamificationService
{
    /**
     * Sumber tabel aktivitas unit Receiving.
     *
     * @var list<array{table: string, columns: list<string>}>
     */
    private const RECEIVING_ACTIVITY_SOURCES = [
        ['table' => 'delivery_order_receipts', 'columns' => ['created_by', 'received_by']],
        ['table' => 'grs_rdtvs', 'columns' => ['created_by']],
        ['table' => 'qc_histories', 'columns' => ['created_by']],
        ['table' => 'delivery_order_receipt_delay_logs', 'columns' => ['created_by']],
        ['table' => 'rdtv_compliances', 'columns' => ['reviewed_by']],
        ['table' => 'warehouse_transmittals', 'columns' => ['created_by']],
        ['table' => 'warehouse_delivery_batches', 'columns' => ['uploaded_by']],
        ['table' => 'transmittals', 'columns' => ['created_by']],
        ['table' => 'material_issues', 'columns' => ['created_by']],
        ['table' => 'invoicing_receipts', 'columns' => ['pic_id']],
        ['table' => 'invoicing_email_logs', 'columns' => ['sent_by']],
        ['table' => 'cashier_transmittals', 'columns' => ['created_by']],
        ['table' => 'monitoring_karungs', 'columns' => ['created_by', 'updated_by']],
        ['table' => 'monitoring_chemicals', 'columns' => ['created_by', 'received_by']],
        ['table' => 'monitoring_npks', 'columns' => ['created_by']],
        ['table' => 'nonstock_aging_logs', 'columns' => ['created_by']],
    ];

    /**
     * Sumber tabel aktivitas unit Perencanaan Non-Sparepart & Jasa.
     *
     * @var list<array{table: string, columns: list<string>}>
     */
    private const PLANNING_ACTIVITY_SOURCES = [
        ['table' => 'planning_pr_histories', 'columns' => ['actor_id']],
        ['table' => 'planning_mr_sr_requests', 'columns' => ['registered_by', 'pic_user_id']],
        ['table' => 'planning_clarifications', 'columns' => ['responded_by', 'reviewed_by']],
        ['table' => 'planning_clarifications', 'columns' => ['sap_processed_by', 'sap_checked_by']],
        ['table' => 'planning_clarifications', 'columns' => ['avp_signed_by', 'avp_initialed_by']],
        ['table' => 'planning_materials', 'columns' => ['pic_user_id']],
    ];

    /**
     * @return list<array{table: string, columns: list<string>}>
     */
    private function activitySourcesForScope(?string $scope = null): array
    {
        return match ($scope) {
            'planning_non_sp' => self::PLANNING_ACTIVITY_SOURCES,
            'receiving' => self::RECEIVING_ACTIVITY_SOURCES,
            default => [...self::RECEIVING_ACTIVITY_SOURCES, ...self::PLANNING_ACTIVITY_SOURCES],
        };
    }

    /**
     * Cache per-request keberadaan tabel & kolom.
     *
     * @var array<string, bool>
     */
    private array $tableCache = [];

    /**
     * Cache per-request untuk Top Kontributor Bulan Lalu agar render tabel cepat (tanpa query berulang).
     *
     * @var array<string, array{user_id: int, name: string, count: int, month_label: string, short_month: string}|null>
     */
    private static array $lastMonthWinnerMemo = [];

    public static function flushMemoryCache(): void
    {
        self::$lastMonthWinnerMemo = [];
    }

    /**
     * Mengambil total aktivitas sepanjang waktu untuk seluruh pengguna sekaligus (batch query, cache 2 menit)
     * agar halaman Daftar Anggota tidak mengalami N+1 query.
     *
     * @return array<int, int>
     */
    public function getAllTimeActivityTotalsByUser(int $cacheSeconds = 120): array
    {
        $builder = function (): array {
            $totals = [];

            foreach ($this->activitySourcesForScope() as $source) {
                $table = $source['table'];
                if (! $this->hasTable($table)) {
                    continue;
                }

                $columns = $source['columns'];

                try {
                    if (count($columns) === 1) {
                        $col = $columns[0];
                        $rows = DB::table($table)
                            ->select($col, DB::raw('COUNT(*) as cnt'))
                            ->whereNotNull($col)
                            ->groupBy($col)
                            ->get();

                        foreach ($rows as $row) {
                            $uid = (int) ($row->{$col} ?? 0);
                            if ($uid > 0) {
                                $totals[$uid] = ($totals[$uid] ?? 0) + (int) $row->cnt;
                            }
                        }
                    } else {
                        $colA = $columns[0];
                        $colB = $columns[1];

                        $rowsA = DB::table($table)
                            ->select($colA, DB::raw('COUNT(*) as cnt'))
                            ->whereNotNull($colA)
                            ->groupBy($colA)
                            ->get();

                        foreach ($rowsA as $row) {
                            $uid = (int) ($row->{$colA} ?? 0);
                            if ($uid > 0) {
                                $totals[$uid] = ($totals[$uid] ?? 0) + (int) $row->cnt;
                            }
                        }

                        $rowsB = DB::table($table)
                            ->select($colB, DB::raw('COUNT(*) as cnt'))
                            ->whereNotNull($colB)
                            ->where(function ($q) use ($colA, $colB): void {
                                $q->whereNull($colA)->orWhereColumn($colB, '!=', $colA);
                            })
                            ->groupBy($colB)
                            ->get();

                        foreach ($rowsB as $row) {
                            $uid = (int) ($row->{$colB} ?? 0);
                            if ($uid > 0) {
                                $totals[$uid] = ($totals[$uid] ?? 0) + (int) $row->cnt;
                            }
                        }
                    }
                } catch (\Throwable) {
                    continue;
                }
            }

            return $totals;
        };

        if ($cacheSeconds <= 0 || app()->runningUnitTests()) {
            return $builder();
        }

        return Cache::remember('pkt_all_time_activity_totals_v2', $cacheSeconds, $builder);
    }

    /**
     * Mengambil total aktivitas hari ini (WITA / timezone aplikasi) untuk seluruh pengguna sekaligus
     * dalam batch query ter-cache 1 menit agar halaman Daftar Pengguna tetap cepat tanpa N+1 query.
     *
     * @return array<int, int>
     */
    public function getTodayActivityTotalsByUser(int $cacheSeconds = 60): array
    {
        $tz = config('app.timezone', 'Asia/Makassar');
        $today = now()->timezone($tz);
        $cacheKey = 'pkt_today_activity_totals_v2_'.$today->toDateString();

        $builder = function () use ($today): array {
            $start = (clone $today)->startOfDay();
            $end = (clone $today)->endOfDay();

            return $this->aggregateMonthlyCountsByUser($start, $end);
        };

        if ($cacheSeconds <= 0 || app()->runningUnitTests()) {
            return $builder();
        }

        return Cache::remember($cacheKey, $cacheSeconds, $builder);
    }

    /**
     * Mengambil total apresiasi yang diterima setiap pengguna dalam satu query agregat.
     *
     * @return array<int, int>
     */
    public function getAppreciationTotalsByUser(): array
    {
        if (! $this->hasTable('user_appreciations')) {
            return [];
        }

        try {
            return UserAppreciation::query()
                ->select('to_user_id', DB::raw('COUNT(*) as cnt'))
                ->groupBy('to_user_id')
                ->pluck('cnt', 'to_user_id')
                ->mapWithKeys(static fn ($cnt, $uid): array => [(int) $uid => (int) $cnt])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Mengambil peringkat kontributor untuk bulan tertentu (di-cache 5 menit).
     *
     * @return array{
     *     year: int,
     *     month: int,
     *     month_label: string,
     *     short_month: string,
     *     entries: list<array{
     *         user_id: int,
     *         name: string,
     *         avatar_url: ?string,
     *         role: string,
     *         count: int,
     *         rank: int
     *     }>,
     *     by_user: array<int, array{
     *         user_id: int,
     *         name: string,
     *         avatar_url: ?string,
     *         role: string,
     *         count: int,
     *         rank: int
     *     }>
     * }
     */
    public function getMonthlyLeaderboard(int $year, int $month, int $cacheSeconds = 300): array
    {
        $tz = config('app.timezone', 'Asia/Makassar');
        $cacheKey = sprintf('pkt_monthly_leaderboard_v2_%04d_%02d', $year, $month);

        $builder = function () use ($year, $month, $tz): array {
            $start = Carbon::create($year, $month, 1, 0, 0, 0, $tz)->startOfMonth();
            $end = (clone $start)->endOfMonth();

            $monthNames = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];
            $shortMonths = [
                1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
                5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
                9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
            ];

            $monthLabel = ($monthNames[$month] ?? $start->format('F')).' '.$year;
            $shortMonth = ($shortMonths[$month] ?? $start->format('M')).' '.$year;

            /** @var array<int, int> $counts */
            $counts = $this->aggregateMonthlyCountsByUser($start, $end);

            $users = collect();
            if ($this->hasTable('users')) {
                $query = User::query()->with('roles');
                if (Schema::hasColumn('users', 'is_active')) {
                    $query->where('is_active', true);
                }
                $users = $query->get(['id', 'name', 'avatar_url', 'is_active']);
            }

            $entries = [];
            foreach ($users as $user) {
                $uid = (int) $user->getKey();
                $primaryRole = $user->roles->first()?->name ?? 'Pengguna';
                $entries[] = [
                    'user_id' => $uid,
                    'name' => (string) $user->name,
                    'avatar_url' => $user->getFilamentAvatarUrl(),
                    'role' => (string) $primaryRole,
                    'count' => (int) ($counts[$uid] ?? 0),
                    'rank' => 0,
                ];
            }

            usort($entries, static function (array $a, array $b): int {
                if ($a['count'] !== $b['count']) {
                    return $b['count'] <=> $a['count'];
                }

                return $a['user_id'] <=> $b['user_id'];
            });

            $byUser = [];
            foreach ($entries as $idx => &$entry) {
                $entry['rank'] = $idx + 1;
                $byUser[$entry['user_id']] = $entry;
            }
            unset($entry);

            return [
                'year' => $year,
                'month' => $month,
                'month_label' => $monthLabel,
                'short_month' => $shortMonth,
                'entries' => $entries,
                'by_user' => $byUser,
            ];
        };

        if ($cacheSeconds <= 0 || app()->runningUnitTests()) {
            return $builder();
        }

        return Cache::remember($cacheKey, $cacheSeconds, $builder);
    }

    /**
     * Mengambil posisi peringkat seorang pengguna pada bulan berjalan (keseluruhan & per role) serta Top 3 bulan ini.
     *
     * @return array{
     *     month_label: string,
     *     monthly_count: int,
     *     overall_rank: ?int,
     *     overall_total: int,
     *     role_name: string,
     *     role_rank: ?int,
     *     role_total: int,
     *     top_three: list<array{user_id: int, name: string, avatar_url: ?string, role: string, count: int, rank: int}>,
     *     last_month_top: ?array{user_id: int, name: string, count: int, month_label: string, short_month: string},
     *     is_last_month_champion: bool
     * }
     */
    public function getUserMonthlyStanding(User $user): array
    {
        $tz = config('app.timezone', 'Asia/Makassar');
        $now = now()->timezone($tz);
        $board = $this->getMonthlyLeaderboard((int) $now->year, (int) $now->month);

        $uid = (int) $user->getKey();
        $me = $board['by_user'][$uid] ?? null;
        $roleName = $me['role'] ?? ($user->roles->first()?->name ?? 'Pengguna');

        $sameRoleEntries = array_values(array_filter(
            $board['entries'],
            static fn (array $row): bool => $row['role'] === $roleName
        ));

        $roleRank = null;
        foreach ($sameRoleEntries as $idx => $row) {
            if ($row['user_id'] === $uid) {
                $roleRank = $idx + 1;
                break;
            }
        }

        $topThree = array_values(array_filter(
            array_slice($board['entries'], 0, 3),
            static fn (array $row): bool => $row['count'] > 0
        ));

        $lastMonthTop = $this->getLastMonthTopContributor();

        return [
            'month_label' => $board['month_label'],
            'monthly_count' => (int) ($me['count'] ?? 0),
            'overall_rank' => $me !== null && $me['count'] > 0 ? (int) $me['rank'] : null,
            'overall_total' => count($board['entries']),
            'role_name' => $roleName,
            'role_rank' => $roleRank !== null && ($me['count'] ?? 0) > 0 ? $roleRank : null,
            'role_total' => count($sameRoleEntries),
            'top_three' => $topThree,
            'last_month_top' => $lastMonthTop,
            'is_last_month_champion' => $lastMonthTop !== null && $lastMonthTop['user_id'] === $uid,
        ];
    }

    /**
     * Mengembalikan peraih #1 Top Kontributor pada bulan lalu (otomatis berlaku sepanjang bulan berjalan).
     *
     * @return array{user_id: int, name: string, count: int, month_label: string, short_month: string}|null
     */
    public function getLastMonthTopContributor(): ?array
    {
        $tz = config('app.timezone', 'Asia/Makassar');
        $prev = now()->timezone($tz)->subMonthNoOverflow();
        $memoKey = sprintf('%04d-%02d', $prev->year, $prev->month);

        if (array_key_exists($memoKey, self::$lastMonthWinnerMemo)) {
            return self::$lastMonthWinnerMemo[$memoKey];
        }

        $cacheKey = 'pkt_last_month_top_contributor_v2_'.$memoKey;

        $winner = Cache::remember($cacheKey, 3600, function () use ($prev): ?array {
            $board = $this->getMonthlyLeaderboard((int) $prev->year, (int) $prev->month, cacheSeconds: 3600);
            $first = $board['entries'][0] ?? null;

            if (! is_array($first) || ($first['count'] ?? 0) <= 0) {
                return null;
            }

            return [
                'user_id' => (int) $first['user_id'],
                'name' => (string) $first['name'],
                'count' => (int) $first['count'],
                'month_label' => $board['month_label'],
                'short_month' => $board['short_month'],
            ];
        });

        self::$lastMonthWinnerMemo[$memoKey] = $winner;

        return $winner;
    }

    /**
     * Memeriksa apakah user tertentu adalah Top Kontributor Bulan Lalu.
     *
     * @return array{user_id: int, name: string, count: int, month_label: string, short_month: string}|null
     */
    public function isLastMonthTopContributor(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        $winner = $this->getLastMonthTopContributor();

        return ($winner !== null && $winner['user_id'] === $userId) ? $winner : null;
    }

    /**
     * Membangun data Heatmap Aktivitas 90 Hari (13 minggu penuh Senin–Minggu) untuk profil pengguna.
     *
     * @return array{
     *     weeks: list<list<array{date: string, date_label: string, count: int, level: int, is_today: bool, in_range: bool}>>,
     *     month_markers: list<string>,
     *     total_90d: int,
     *     active_days: int,
     *     current_streak: int,
     *     best_day_count: int,
     *     best_day_label: ?string
     * }
     */
    public function getActivityHeatmap(User $user, int $days = 90, ?string $scope = null): array
    {
        $uid = (int) $user->getKey();
        $resolvedScope = $scope ?? app(PortalAccessService::class)->resolveUserActivityScope($user);
        $tz = config('app.timezone', 'Asia/Makassar');
        $today = now()->timezone($tz)->startOfDay();
        $cacheKey = sprintf('pkt_activity_heatmap_v2_%d_%s_%s_%d', $uid, $resolvedScope, $today->toDateString(), $days);

        $builder = function () use ($uid, $today, $days, $resolvedScope): array {
            $rangeStart = (clone $today)->subDays($days - 1)->startOfDay();
            $gridStart = (clone $rangeStart)->startOfWeek(Carbon::MONDAY);
            $gridEnd = (clone $today)->endOfWeek(Carbon::SUNDAY);

            $dailyCounts = $this->aggregateDailyCountsForUser($uid, $rangeStart, (clone $today)->endOfDay(), $resolvedScope);

            $shortMonths = [
                1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
                5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
                9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
            ];

            $total90d = 0;
            $activeDays = 0;
            $bestCount = 0;
            $bestDateLabel = null;
            $maxForScale = 0;

            foreach ($dailyCounts as $dateStr => $cnt) {
                if ($cnt <= 0) {
                    continue;
                }
                $total90d += $cnt;
                $activeDays++;
                if ($cnt > $maxForScale) {
                    $maxForScale = $cnt;
                }
                if ($cnt > $bestCount) {
                    $bestCount = $cnt;
                    try {
                        $c = Carbon::parse($dateStr);
                        $bestDateLabel = $c->day.' '.($shortMonths[(int) $c->month] ?? $c->format('M')).' '.$c->year;
                    } catch (\Throwable) {
                        $bestDateLabel = $dateStr;
                    }
                }
            }

            // Hitung streak hari aktif beruntun hingga hari ini / kemarin
            $streak = 0;
            $cursorStreak = (clone $today);
            if (($dailyCounts[$cursorStreak->toDateString()] ?? 0) === 0) {
                $cursorStreak->subDay();
            }
            while ($cursorStreak->gte($rangeStart) && ($dailyCounts[$cursorStreak->toDateString()] ?? 0) > 0) {
                $streak++;
                $cursorStreak->subDay();
            }

            $weeks = [];
            $monthMarkers = [];
            $lastSeenMonth = null;
            $cursor = (clone $gridStart);
            $todayStr = $today->toDateString();

            while ($cursor->lte($gridEnd)) {
                $weekCells = [];
                $weekFirstInRangeMonth = null;

                for ($d = 0; $d < 7; $d++) {
                    $dateStr = $cursor->toDateString();
                    $inRange = $cursor->gte($rangeStart) && $cursor->lte($today);
                    $cnt = $inRange ? (int) ($dailyCounts[$dateStr] ?? 0) : 0;

                    if ($inRange && $weekFirstInRangeMonth === null) {
                        $weekFirstInRangeMonth = (int) $cursor->month;
                    }

                    $level = $this->resolveHeatmapLevel($cnt, $maxForScale);
                    $dateLabel = $cursor->day.' '.($shortMonths[(int) $cursor->month] ?? $cursor->format('M')).' '.$cursor->year;

                    $weekCells[] = [
                        'date' => $dateStr,
                        'date_label' => $dateLabel,
                        'count' => $cnt,
                        'level' => $inRange ? $level : -1,
                        'is_today' => $dateStr === $todayStr,
                        'in_range' => $inRange,
                    ];

                    $cursor->addDay();
                }

                $weeks[] = $weekCells;

                if ($weekFirstInRangeMonth !== null && $weekFirstInRangeMonth !== $lastSeenMonth) {
                    $monthMarkers[] = $shortMonths[$weekFirstInRangeMonth] ?? '';
                    $lastSeenMonth = $weekFirstInRangeMonth;
                } else {
                    $monthMarkers[] = '';
                }
            }

            return [
                'weeks' => $weeks,
                'month_markers' => $monthMarkers,
                'total_90d' => $total90d,
                'active_days' => $activeDays,
                'current_streak' => $streak,
                'best_day_count' => $bestCount,
                'best_day_label' => $bestDateLabel,
            ];
        };

        if (app()->runningUnitTests()) {
            return $builder();
        }

        return Cache::remember($cacheKey, 300, $builder);
    }

    /**
     * Ringkasan apresiasi rekan kerja untuk sebuah profil.
     *
     * @return array{
     *     total: int,
     *     has_appreciated_today: bool,
     *     can_appreciate: bool,
     *     recent_senders: list<array{id: int, name: string, date_label: string}>
     * }
     */
    public function getAppreciationSummary(User $target, ?User $viewer): array
    {
        if (! $this->hasTable('user_appreciations')) {
            return [
                'total' => 0,
                'has_appreciated_today' => false,
                'can_appreciate' => false,
                'recent_senders' => [],
            ];
        }

        $targetId = (int) $target->getKey();
        $viewerId = $viewer instanceof User ? (int) $viewer->getKey() : 0;
        $todayStr = now()->timezone(config('app.timezone', 'Asia/Makassar'))->toDateString();

        $total = UserAppreciation::query()->where('to_user_id', $targetId)->count();
        $hasAppreciatedToday = $viewerId > 0 && $viewerId !== $targetId
            ? UserAppreciation::query()
                ->where('from_user_id', $viewerId)
                ->where('to_user_id', $targetId)
                ->whereDate('appreciation_date', $todayStr)
                ->exists()
            : false;

        $recent = UserAppreciation::query()
            ->with('sender:id,name')
            ->where('to_user_id', $targetId)
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->filter(fn (UserAppreciation $row): bool => $row->sender !== null)
            ->map(fn (UserAppreciation $row): array => [
                'id' => (int) $row->sender->getKey(),
                'name' => (string) $row->sender->name,
                'date_label' => $row->created_at ? $row->created_at->diffForHumans() : '',
            ])
            ->values()
            ->all();

        return [
            'total' => $total,
            'has_appreciated_today' => $hasAppreciatedToday,
            'can_appreciate' => $viewerId > 0 && $viewerId !== $targetId && ! $hasAppreciatedToday,
            'recent_senders' => $recent,
        ];
    }

    /**
     * Mencatat 1 apresiasi harian dari rekan kerja ke penerima.
     *
     * @return array{ok: bool, reason: string}
     */
    public function giveAppreciation(User $sender, User $recipient, ?string $message = null): array
    {
        if (! $this->hasTable('user_appreciations')) {
            return ['ok' => false, 'reason' => 'table_missing'];
        }

        if ((int) $sender->getKey() === (int) $recipient->getKey()) {
            return ['ok' => false, 'reason' => 'self_appreciation'];
        }

        $todayStr = now()->timezone(config('app.timezone', 'Asia/Makassar'))->toDateString();

        $exists = UserAppreciation::query()
            ->where('from_user_id', $sender->getKey())
            ->where('to_user_id', $recipient->getKey())
            ->whereDate('appreciation_date', $todayStr)
            ->exists();

        if ($exists) {
            return ['ok' => false, 'reason' => 'already_today'];
        }

        UserAppreciation::query()->create([
            'from_user_id' => $sender->getKey(),
            'to_user_id' => $recipient->getKey(),
            'appreciation_date' => $todayStr,
            'message' => filled($message) ? mb_substr(trim((string) $message), 0, 140) : null,
        ]);

        try {
            if ($this->hasTable('notifications')) {
                $targetPanel = app(PortalAccessService::class)->canAccessPanel($recipient, PortalAccessService::PANEL_PLANNING_NON_SP)
                    && ! app(PortalAccessService::class)->canAccessPanel($recipient, PortalAccessService::PANEL_RECEIVING)
                    ? PortalAccessService::PANEL_PLANNING_NON_SP
                    : PortalAccessService::PANEL_RECEIVING;

                $profileUrl = MemberProfile::getUrl(['user' => $recipient->getKey()], panel: $targetPanel);

                Notification::make()
                    ->title('Apresiasi Rekan Kerja')
                    ->body("{$sender->name} memberikan apresiasi terima kasih pada profil Anda.")
                    ->icon('heroicon-o-hand-thumb-up')
                    ->iconColor('success')
                    ->actions([
                        Action::make('view_my_profile')
                            ->label('Lihat Profil')
                            ->button()
                            ->color('primary')
                            ->url($profileUrl),
                    ])
                    ->sendToDatabase($recipient);
            }
        } catch (\Throwable) {
            // Jangan gagalkan penyimpanan apresiasi bila notifikasi gagal.
        }

        return ['ok' => true, 'reason' => 'created'];
    }

    /**
     * @return array<int, int>
     */
    private function aggregateMonthlyCountsByUser(Carbon $start, Carbon $end): array
    {
        $totals = [];
        $startStr = $start->toDateTimeString();
        $endStr = $end->toDateTimeString();

        foreach ($this->activitySourcesForScope() as $source) {
            $table = $source['table'];
            if (! $this->hasTable($table)) {
                continue;
            }

            $columns = $source['columns'];

            try {
                if (count($columns) === 1) {
                    $col = $columns[0];
                    $rows = DB::table($table)
                        ->select($col, DB::raw('COUNT(*) as cnt'))
                        ->whereNotNull($col)
                        ->whereBetween('created_at', [$startStr, $endStr])
                        ->groupBy($col)
                        ->get();

                    foreach ($rows as $row) {
                        $uid = (int) ($row->{$col} ?? 0);
                        if ($uid > 0) {
                            $totals[$uid] = ($totals[$uid] ?? 0) + (int) $row->cnt;
                        }
                    }
                } else {
                    // Untuk tabel dengan 2 kolom user (misal created_by / received_by), hindari hitung ganda baris yang sama
                    $colA = $columns[0];
                    $colB = $columns[1];

                    $rowsA = DB::table($table)
                        ->select($colA, DB::raw('COUNT(*) as cnt'))
                        ->whereNotNull($colA)
                        ->whereBetween('created_at', [$startStr, $endStr])
                        ->groupBy($colA)
                        ->get();

                    foreach ($rowsA as $row) {
                        $uid = (int) ($row->{$colA} ?? 0);
                        if ($uid > 0) {
                            $totals[$uid] = ($totals[$uid] ?? 0) + (int) $row->cnt;
                        }
                    }

                    $rowsB = DB::table($table)
                        ->select($colB, DB::raw('COUNT(*) as cnt'))
                        ->whereNotNull($colB)
                        ->where(function ($q) use ($colA, $colB): void {
                            $q->whereNull($colA)->orWhereColumn($colB, '!=', $colA);
                        })
                        ->whereBetween('created_at', [$startStr, $endStr])
                        ->groupBy($colB)
                        ->get();

                    foreach ($rowsB as $row) {
                        $uid = (int) ($row->{$colB} ?? 0);
                        if ($uid > 0) {
                            $totals[$uid] = ($totals[$uid] ?? 0) + (int) $row->cnt;
                        }
                    }
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return $totals;
    }

    /**
     * @return array<string, int>
     */
    private function aggregateDailyCountsForUser(int $userId, Carbon $start, Carbon $end, ?string $scope = null): array
    {
        if ($userId <= 0) {
            return [];
        }

        $daily = [];
        $startStr = $start->toDateTimeString();
        $endStr = $end->toDateTimeString();

        foreach ($this->activitySourcesForScope($scope) as $source) {
            $table = $source['table'];
            if (! $this->hasTable($table)) {
                continue;
            }

            $columns = $source['columns'];

            try {
                $rows = DB::table($table)
                    ->select(DB::raw('DATE(created_at) as d'), DB::raw('COUNT(*) as cnt'))
                    ->where(function ($q) use ($columns, $userId): void {
                        foreach ($columns as $idx => $col) {
                            if ($idx === 0) {
                                $q->where($col, $userId);
                            } else {
                                $q->orWhere($col, $userId);
                            }
                        }
                    })
                    ->whereBetween('created_at', [$startStr, $endStr])
                    ->groupBy(DB::raw('DATE(created_at)'))
                    ->get();

                foreach ($rows as $row) {
                    $d = (string) ($row->d ?? '');
                    if ($d !== '') {
                        $daily[$d] = ($daily[$d] ?? 0) + (int) $row->cnt;
                    }
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return $daily;
    }

    private function resolveHeatmapLevel(int $count, int $maxCount): int
    {
        if ($count <= 0) {
            return 0;
        }

        if ($maxCount <= 4) {
            return min(4, $count);
        }

        $ratio = $count / $maxCount;

        return match (true) {
            $ratio >= 0.75 => 4,
            $ratio >= 0.45 => 3,
            $ratio >= 0.20 => 2,
            default => 1,
        };
    }

    private function hasTable(string $table): bool
    {
        if (! array_key_exists($table, $this->tableCache)) {
            try {
                $this->tableCache[$table] = Schema::hasTable($table);
            } catch (\Throwable) {
                $this->tableCache[$table] = false;
            }
        }

        return $this->tableCache[$table];
    }
}
