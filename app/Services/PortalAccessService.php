<?php

namespace App\Services;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PortalAccessService
{
    public const PANEL_RECEIVING = 'admin';

    public const PANEL_PLANNING_NON_SP = 'planning_non_sp';

    public const PANEL_PLANNING_SPAREPART = 'planning_sparepart';

    public const PANEL_WAREHOUSE_SPAREPART = 'warehouse_sparepart';

    public const PANEL_EXECUTIVE = 'executive';

    public const PERM_ACCESS_RECEIVING = 'Access Portal Receiving';

    public const PERM_ACCESS_PLANNING_NON_SP = 'Access Portal Planning Non Sp';

    public const PERM_ACCESS_PLANNING_SPAREPART = 'Access Portal Planning Sparepart';

    public const PERM_ACCESS_WAREHOUSE_SPAREPART = 'Access Portal Warehouse Sparepart';

    public const PERM_ACCESS_EXECUTIVE = 'Access Portal Executive';

    public const ROLE_DEVELOPER = 'Developer';

    public const ROLE_VP_PPP = 'VP PP&P';

    public const ROLE_EXECUTIVE_PPP = 'Executive PP&P';

    public const ROLE_AVP_NON_SP = 'AVP Perencanaan Non-SP & Jasa';

    public const ROLE_REVIEWER_NON_SP = 'Reviewer Non-SP & Jasa';

    public const ROLE_DRAFTER_NON_SP = 'Drafter Non-SP & Jasa';

    public const ROLE_PPBJ = 'PPBJ';

    public const ROLE_ADMIN_SURAT = 'Admin Surat Perencanaan';

    public const ROLE_USER_DEPARTEMEN = 'User Departemen';

    public const ROLE_AVP_PERENCANAAN_SP = 'AVP Perencanaan Sparepart';

    public const ROLE_ADMIN_PERENCANAAN_SP = 'Admin Perencanaan Sparepart';

    public const ROLE_PLANNER_PERENCANAAN_SP = 'Planner Perencanaan Sparepart';

    public const ROLE_DRAFTER_PERENCANAAN_SP = 'Drafter Perencanaan Sparepart';

    public const ROLE_AVP_GUDANG_SP = 'AVP Pergudangan Spareparts';

    public const ROLE_ADMIN_GUDANG_SP = 'Admin Pergudangan Spareparts';

    public const ROLE_STAFF_GUDANG_SP_1 = 'Staff Gudang Sparepart 1';

    public const ROLE_STAFF_GUDANG_SP_2 = 'Staff Gudang Sparepart 2';

    public const ROLE_STAFF_GUDANG_SP_3 = 'Staff Gudang Sparepart 3';

    /**
     * Daftar role yang berhak mengakses Portal Perencanaan Non-Sparepart & Jasa.
     *
     * @var list<string>
     */
    public const PLANNING_NON_SP_ROLES = [
        self::ROLE_DEVELOPER,
        self::ROLE_VP_PPP,
        self::ROLE_AVP_NON_SP,
        self::ROLE_REVIEWER_NON_SP,
        self::ROLE_DRAFTER_NON_SP,
        self::ROLE_PPBJ,
        self::ROLE_ADMIN_SURAT,
    ];

    /**
     * Daftar role yang berhak mengakses Portal Perencanaan Sparepart.
     *
     * @var list<string>
     */
    public const PLANNING_SPAREPART_ROLES = [
        self::ROLE_DEVELOPER,
        self::ROLE_VP_PPP,
        self::ROLE_AVP_PERENCANAAN_SP,
        self::ROLE_ADMIN_PERENCANAAN_SP,
        self::ROLE_PLANNER_PERENCANAAN_SP,
        self::ROLE_DRAFTER_PERENCANAAN_SP,
    ];

    /**
     * Daftar role yang berhak mengakses Portal Executive Dashboard PP&P.
     *
     * @var list<string>
     */
    public const EXECUTIVE_ROLES = [
        self::ROLE_DEVELOPER,
        self::ROLE_VP_PPP,
        self::ROLE_EXECUTIVE_PPP,
    ];

    /**
     * Daftar role yang berhak mengakses Portal Unit Pergudangan Sparepart.
     *
     * @var list<string>
     */
    public const WAREHOUSE_SPAREPART_ROLES = [
        self::ROLE_DEVELOPER,
        self::ROLE_VP_PPP,
        self::ROLE_AVP_GUDANG_SP,
        self::ROLE_ADMIN_GUDANG_SP,
        self::ROLE_STAFF_GUDANG_SP_1,
        self::ROLE_STAFF_GUDANG_SP_2,
        self::ROLE_STAFF_GUDANG_SP_3,
    ];

    /**
     * Daftar role yang khusus bekerja di luar Portal Receiving (tidak boleh masuk /receiving kecuali memiliki izin eksplisit).
     *
     * @var list<string>
     */
    public const NON_RECEIVING_EXCLUSIVE_ROLES = [
        self::ROLE_AVP_NON_SP,
        self::ROLE_REVIEWER_NON_SP,
        self::ROLE_DRAFTER_NON_SP,
        self::ROLE_PPBJ,
        self::ROLE_ADMIN_SURAT,
        self::ROLE_USER_DEPARTEMEN,
        self::ROLE_EXECUTIVE_PPP,
        self::ROLE_AVP_PERENCANAAN_SP,
        self::ROLE_ADMIN_PERENCANAAN_SP,
        self::ROLE_PLANNER_PERENCANAAN_SP,
        self::ROLE_DRAFTER_PERENCANAAN_SP,
        self::ROLE_AVP_GUDANG_SP,
        self::ROLE_ADMIN_GUDANG_SP,
        self::ROLE_STAFF_GUDANG_SP_1,
        self::ROLE_STAFF_GUDANG_SP_2,
        self::ROLE_STAFF_GUDANG_SP_3,
    ];

    /**
     * Memeriksa hak masuk pengguna ke panel Filament tertentu (Lapisan 1 — Portal Gate).
     */
    public function canAccessPanel(User $user, string $panelId): bool
    {
        if (! (bool) ($user->is_active ?? true)) {
            return false;
        }

        try {
            if (! $user->roles()->exists()) {
                return false;
            }

            if ($user->hasRole(self::ROLE_DEVELOPER)) {
                return true;
            }

            if ($panelId === self::PANEL_PLANNING_NON_SP) {
                return $this->hasDirectOrRolePermission($user, self::PERM_ACCESS_PLANNING_NON_SP)
                    || $user->hasAnyRole(self::PLANNING_NON_SP_ROLES);
            }

            if ($panelId === self::PANEL_PLANNING_SPAREPART) {
                return $this->hasDirectOrRolePermission($user, self::PERM_ACCESS_PLANNING_SPAREPART)
                    || $user->hasAnyRole(self::PLANNING_SPAREPART_ROLES);
            }

            if ($panelId === self::PANEL_WAREHOUSE_SPAREPART) {
                return $this->hasDirectOrRolePermission($user, self::PERM_ACCESS_WAREHOUSE_SPAREPART)
                    || $user->hasAnyRole(self::WAREHOUSE_SPAREPART_ROLES);
            }

            if ($panelId === self::PANEL_EXECUTIVE) {
                return $this->hasDirectOrRolePermission($user, self::PERM_ACCESS_EXECUTIVE)
                    || $user->hasAnyRole(self::EXECUTIVE_ROLES);
            }

            if ($panelId === self::PANEL_RECEIVING) {
                if ($this->hasDirectOrRolePermission($user, self::PERM_ACCESS_RECEIVING)) {
                    return true;
                }

                if ($user->hasRole(self::ROLE_VP_PPP)) {
                    return true;
                }

                return $user->roles()
                    ->whereNotIn('name', self::NON_RECEIVING_EXCLUSIVE_ROLES)
                    ->exists();
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }

    /**
     * Mengembalikan daftar portal internal yang berhak diakses oleh pengguna saat ini.
     *
     * @return list<array{
     *     id: string,
     *     key: string,
     *     label: string,
     *     short_label: string,
     *     description: string,
     *     url: string,
     *     icon: string,
     *     is_current: bool,
     *     pending_badge: ?int
     * }>
     */
    public function accessiblePortals(?User $user, ?string $currentPanelId = null): array
    {
        if (! $user instanceof User) {
            return [];
        }

        $activePanelId = $currentPanelId ?? Filament::getCurrentPanel()?->getId();
        $catalog = [
            [
                'id' => self::PANEL_RECEIVING,
                'key' => 'receiving',
                'label' => 'Penerimaan (Receiving)',
                'short_label' => 'Receiving',
                'description' => 'Penerimaan DO, QC, GRS/RDTV, Gudang & Invoicing',
                'url' => url('/receiving'),
                'icon' => 'heroicon-o-inbox-arrow-down',
                'pending_badge' => null,
            ],
            [
                'id' => self::PANEL_PLANNING_NON_SP,
                'key' => 'planning_non_sp',
                'label' => 'Perencanaan Non-SP & Jasa',
                'short_label' => 'Non-SP & Jasa',
                'description' => 'Pusat PR, Evaluasi Stok 6 Komoditas, MR/SR & Klarifikasi',
                'url' => url('/perencanaan-non-sp'),
                'icon' => 'heroicon-o-clipboard-document-check',
                'pending_badge' => $this->resolvePlanningPendingBadge($user),
            ],
            [
                'id' => self::PANEL_PLANNING_SPAREPART,
                'key' => 'planning_sparepart',
                'label' => 'Perencanaan Sparepart',
                'short_label' => 'Perencanaan SP',
                'description' => 'ROL Mingguan, MMM, Investasi Rutin & Laporan Kinerja',
                'url' => url('/perencanaan-sparepart'),
                'icon' => 'heroicon-o-wrench-screwdriver',
                'pending_badge' => $this->resolvePlanningSparepartPendingBadge(),
            ],
            [
                'id' => self::PANEL_WAREHOUSE_SPAREPART,
                'key' => 'warehouse_sparepart',
                'label' => 'Pergudangan Sparepart',
                'short_label' => 'Gudang SP',
                'description' => 'Stok 6 SLoc, Scan Terima Transmittal, Peminjaman & MIR',
                'url' => url('/pergudangan-sparepart'),
                'icon' => 'heroicon-o-building-storefront',
                'pending_badge' => $this->resolveWarehousePendingBadge(),
            ],
            [
                'id' => self::PANEL_EXECUTIVE,
                'key' => 'executive',
                'label' => 'Executive Dashboard PP&P',
                'short_label' => 'Executive',
                'description' => 'Ringkasan Kinerja Eksekutif Lintas 4 Unit Departemen PP&P',
                'url' => url('/executive'),
                'icon' => 'heroicon-o-presentation-chart-line',
                'pending_badge' => null,
            ],
        ];

        $accessible = [];
        foreach ($catalog as $portal) {
            if ($this->canAccessPanel($user, $portal['id'])) {
                $portal['is_current'] = $activePanelId === $portal['id'];
                $accessible[] = $portal;
            }
        }

        return $accessible;
    }

    /**
     * Menentukan apakah tombol Portal Switcher perlu ditampilkan pada Topbar.
     */
    public function shouldShowPortalSwitcher(?User $user): bool
    {
        return count($this->accessiblePortals($user)) > 1;
    }

    /**
     * Menentukan apakah akun merupakan User Departemen (User Luar PP&P) tanpa akses portal internal.
     */
    public function isExternalDepartmentUser(?User $user): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        try {
            return $user->hasRole(self::ROLE_USER_DEPARTEMEN)
                && $this->accessiblePortals($user) === [];
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Menentukan ruang lingkup aktivitas profil pengguna ('planning_non_sp', 'receiving', atau 'all')
     * agar pengguna Perencanaan Non-SP hanya menampilkan aktivitas & kategori kerjanya sendiri (tanpa bocor data Receiving).
     */
    public function resolveUserActivityScope(User $user, ?string $activePanelId = null): string
    {
        $canReceiving = $this->canAccessPanel($user, self::PANEL_RECEIVING);
        $canPlanning = $this->canAccessPanel($user, self::PANEL_PLANNING_NON_SP);
        $canPlanningSp = $this->canAccessPanel($user, self::PANEL_PLANNING_SPAREPART);
        $canWarehouse = $this->canAccessPanel($user, self::PANEL_WAREHOUSE_SPAREPART);

        if ($canPlanning && ! $canReceiving && ! $canWarehouse && ! $canPlanningSp) {
            return 'planning_non_sp';
        }

        if ($canPlanningSp && ! $canReceiving && ! $canWarehouse && ! $canPlanning) {
            return 'planning_sparepart';
        }

        if ($canWarehouse && ! $canReceiving && ! $canPlanning && ! $canPlanningSp) {
            return 'warehouse_sparepart';
        }

        if ($canReceiving && ! $canPlanning && ! $canWarehouse && ! $canPlanningSp) {
            return 'receiving';
        }

        $panelId = $activePanelId ?? Filament::getCurrentPanel()?->getId();
        if ($panelId === self::PANEL_PLANNING_NON_SP && $canPlanning) {
            return 'planning_non_sp';
        }

        if ($panelId === self::PANEL_PLANNING_SPAREPART && $canPlanningSp) {
            return 'planning_sparepart';
        }

        if ($panelId === self::PANEL_WAREHOUSE_SPAREPART && $canWarehouse) {
            return 'warehouse_sparepart';
        }

        if ($canReceiving) {
            return 'receiving';
        }

        if ($canPlanning) {
            return 'planning_non_sp';
        }

        if ($canPlanningSp) {
            return 'planning_sparepart';
        }

        if ($canWarehouse) {
            return 'warehouse_sparepart';
        }

        return $this->isExternalDepartmentUser($user) ? 'planning_non_sp' : 'receiving';
    }

    /**
     * Menentukan apakah akun berhak menyelesaikan proses autentikasi tunggal
     * untuk diarahkan ke salah satu portal PP&P atau layanan User Departemen.
     */
    public function canAuthenticateAcrossPortals(User $user): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return $this->accessiblePortals($user) !== []
            || $this->isExternalDepartmentUser($user);
    }

    /**
     * Menentukan alamat tujuan otomatis setelah login tunggal berhasil.
     */
    public function resolvePostLoginUrl(
        User $user,
        ?string $intendedUrl = null,
        ?string $preferredPanelId = null,
    ): string {
        if ($this->isExternalDepartmentUser($user)) {
            return route('frontend.planning.clarifications');
        }

        $portals = $this->accessiblePortals($user);

        if ($intendedUrl !== null && $this->isUrlAllowedForUser($user, $intendedUrl)) {
            return $intendedUrl;
        }

        if ($preferredPanelId !== null) {
            foreach ($portals as $portal) {
                if ($portal['id'] === $preferredPanelId) {
                    return $portal['url'];
                }
            }
        }

        if (
            $user->hasRole(self::ROLE_VP_PPP)
            && ! $user->hasRole(self::ROLE_DEVELOPER)
            && $this->canAccessPanel($user, self::PANEL_EXECUTIVE)
        ) {
            return url('/executive');
        }

        if (count($portals) === 1) {
            return $portals[0]['url'];
        }

        if ($portals !== []) {
            return $portals[0]['url'];
        }

        return route('home');
    }

    /**
     * Menentukan halaman pendaratan saat Developer melakukan Impersonate ke akun tertentu.
     */
    public function resolveImpersonationLandingUrl(User $target): string
    {
        if ($this->isExternalDepartmentUser($target)) {
            return route('frontend.planning.clarifications');
        }

        if (
            $target->hasRole(self::ROLE_VP_PPP)
            && ! $target->hasRole(self::ROLE_DEVELOPER)
            && $this->canAccessPanel($target, self::PANEL_EXECUTIVE)
        ) {
            return url('/executive');
        }

        if (
            $this->canAccessPanel($target, self::PANEL_EXECUTIVE)
            && ! $this->canAccessPanel($target, self::PANEL_RECEIVING)
            && ! $this->canAccessPanel($target, self::PANEL_PLANNING_NON_SP)
            && ! $this->canAccessPanel($target, self::PANEL_PLANNING_SPAREPART)
            && ! $this->canAccessPanel($target, self::PANEL_WAREHOUSE_SPAREPART)
        ) {
            return url('/executive');
        }

        if (
            $this->canAccessPanel($target, self::PANEL_PLANNING_NON_SP)
            && ! $this->canAccessPanel($target, self::PANEL_RECEIVING)
            && ! $this->canAccessPanel($target, self::PANEL_WAREHOUSE_SPAREPART)
            && ! $this->canAccessPanel($target, self::PANEL_PLANNING_SPAREPART)
        ) {
            return url('/perencanaan-non-sp');
        }

        if (
            $this->canAccessPanel($target, self::PANEL_PLANNING_SPAREPART)
            && ! $this->canAccessPanel($target, self::PANEL_RECEIVING)
            && ! $this->canAccessPanel($target, self::PANEL_WAREHOUSE_SPAREPART)
        ) {
            return url('/perencanaan-sparepart');
        }

        if (
            $this->canAccessPanel($target, self::PANEL_WAREHOUSE_SPAREPART)
            && ! $this->canAccessPanel($target, self::PANEL_RECEIVING)
        ) {
            return url('/pergudangan-sparepart');
        }

        if ($this->canAccessPanel($target, self::PANEL_RECEIVING)) {
            return url('/receiving');
        }

        $portals = $this->accessiblePortals($target);

        return $portals[0]['url'] ?? route('home');
    }

    /**
     * Memvalidasi apakah sebuah URL lokal merupakan URL portal internal yang aman.
     */
    public static function isSafeInternalPortalUrl(string $url): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '' || Str::startsWith($trimmed, '//')) {
            return false;
        }

        $allowedPrefixes = ['/receiving', '/perencanaan-non-sp', '/perencanaan-sparepart', '/pergudangan-sparepart', '/executive', '/admin'];

        foreach ($allowedPrefixes as $prefix) {
            if ($trimmed === $prefix || Str::startsWith($trimmed, $prefix.'/') || Str::startsWith($trimmed, $prefix.'?')) {
                return true;
            }
        }

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $urlHost = parse_url($trimmed, PHP_URL_HOST);
        $urlPath = (string) parse_url($trimmed, PHP_URL_PATH);

        if ($urlHost !== null && $appHost !== null && strcasecmp($urlHost, $appHost) !== 0) {
            return false;
        }

        foreach ($allowedPrefixes as $prefix) {
            if ($urlPath === $prefix || Str::startsWith($urlPath, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }

    protected function isUrlAllowedForUser(User $user, string $url): bool
    {
        if (! self::isSafeInternalPortalUrl($url)) {
            return false;
        }

        $path = (string) (parse_url($url, PHP_URL_PATH) ?: $url);

        if (Str::startsWith($path, '/perencanaan-non-sp')) {
            return $this->canAccessPanel($user, self::PANEL_PLANNING_NON_SP);
        }

        if (Str::startsWith($path, '/perencanaan-sparepart')) {
            return $this->canAccessPanel($user, self::PANEL_PLANNING_SPAREPART);
        }

        if (Str::startsWith($path, '/pergudangan-sparepart')) {
            return $this->canAccessPanel($user, self::PANEL_WAREHOUSE_SPAREPART);
        }

        if (Str::startsWith($path, '/executive')) {
            return $this->canAccessPanel($user, self::PANEL_EXECUTIVE);
        }

        if (Str::startsWith($path, '/receiving') || Str::startsWith($path, '/admin')) {
            return $this->canAccessPanel($user, self::PANEL_RECEIVING);
        }

        return false;
    }

    protected function hasDirectOrRolePermission(User $user, string $permissionName): bool
    {
        try {
            return $user->hasPermissionTo($permissionName);
        } catch (\Throwable) {
            return false;
        }
    }

    protected function resolvePlanningPendingBadge(User $user): ?int
    {
        try {
            if (! Schema::hasTable('planning_purchase_requisitions')) {
                return null;
            }

            if ($user->hasAnyRole([self::ROLE_VP_PPP, self::ROLE_DEVELOPER])) {
                $count = DB::table('planning_purchase_requisitions')
                    ->where('current_stage', 5)
                    ->where('is_on_hold', false)
                    ->count();

                return $count > 0 ? $count : null;
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    protected function resolvePlanningSparepartPendingBadge(): ?int
    {
        try {
            if (! Schema::hasTable('sp_plan_rol_periods') || ! Schema::hasTable('sp_plan_rol_items')) {
                return null;
            }

            $activePeriodId = DB::table('sp_plan_rol_periods')
                ->where('is_active', true)
                ->value('id');

            if (! $activePeriodId) {
                return null;
            }

            $count = DB::table('sp_plan_rol_items')
                ->where('period_id', $activePeriodId)
                ->where('priority', 1)
                ->where('is_critical', true)
                ->where(function ($query): void {
                    $query->whereNull('created_pr_number')
                        ->orWhere('created_pr_number', '');
                })
                ->count();

            return $count > 0 ? $count : null;
        } catch (\Throwable) {
            return null;
        }
    }

    protected function resolveWarehousePendingBadge(): ?int
    {
        try {
            if (! Schema::hasTable('warehouse_transmittals') || ! Schema::hasColumn('warehouse_transmittals', 'handover_status')) {
                return null;
            }

            $count = DB::table('warehouse_transmittals')
                ->whereIn('handover_status', ['sent', 'partially_received', 'discrepancy'])
                ->count();

            return $count > 0 ? $count : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
