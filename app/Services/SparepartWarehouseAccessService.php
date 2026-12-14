<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;

class SparepartWarehouseAccessService
{
    public const GROUP_GS1 = 'GS1';

    public const GROUP_GS2 = 'GS2';

    public const GROUP_GS3 = 'GS3';

    /**
     * @var list<string>
     */
    public const ALL_GROUPS = [
        self::GROUP_GS1,
        self::GROUP_GS2,
        self::GROUP_GS3,
    ];

    /**
     * Pemetaan 6 kode Storage Location SAP ke 3 grup gudang sparepart.
     *
     * @var array<string, string>
     */
    public const SLOC_TO_GROUP = [
        '3B01' => self::GROUP_GS1,
        '3B02' => self::GROUP_GS1,
        '3C01' => self::GROUP_GS2,
        '3H01' => self::GROUP_GS2,
        '3B04' => self::GROUP_GS3,
        '3C02' => self::GROUP_GS3,
    ];

    /**
     * Role yang berhak mengelola (write) seluruh 6 gudang tanpa batasan grup.
     *
     * @var list<string>
     */
    public const FULL_MANAGEMENT_ROLES = [
        PortalAccessService::ROLE_DEVELOPER,
        PortalAccessService::ROLE_VP_PPP,
        PortalAccessService::ROLE_AVP_GUDANG_SP,
        PortalAccessService::ROLE_ADMIN_GUDANG_SP,
    ];

    /**
     * Pemetaan role staf terikat satu grup gudang.
     *
     * @var array<string, string>
     */
    public const STAFF_ROLE_TO_GROUP = [
        PortalAccessService::ROLE_STAFF_GUDANG_SP_1 => self::GROUP_GS1,
        PortalAccessService::ROLE_STAFF_GUDANG_SP_2 => self::GROUP_GS2,
        PortalAccessService::ROLE_STAFF_GUDANG_SP_3 => self::GROUP_GS3,
    ];

    /**
     * Label baku untuk masing-masing grup gudang.
     *
     * @var array<string, string>
     */
    public const GROUP_LABELS = [
        self::GROUP_GS1 => 'Gudang Sparepart 1 (3B01, 3B02)',
        self::GROUP_GS2 => 'Gudang Sparepart 2 (3C01, 3H01)',
        self::GROUP_GS3 => 'Gudang Sparepart 3 (3B04, 3C02)',
    ];

    public function canManageAllWarehouses(User $user): bool
    {
        if (! (bool) ($user->is_active ?? true)) {
            return false;
        }

        try {
            return $user->hasAnyRole(self::FULL_MANAGEMENT_ROLES);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Daftar kode grup gudang (`GS1`/`GS2`/`GS3`) yang boleh dikelola (write) oleh pengguna.
     *
     * @return list<string>
     */
    public function assignedGroupCodes(User $user): array
    {
        if (! (bool) ($user->is_active ?? true)) {
            return [];
        }

        if ($this->canManageAllWarehouses($user)) {
            return self::ALL_GROUPS;
        }

        $groups = [];
        try {
            foreach (self::STAFF_ROLE_TO_GROUP as $roleName => $groupCode) {
                if ($user->hasRole($roleName)) {
                    $groups[] = $groupCode;
                }
            }
        } catch (\Throwable) {
            return [];
        }

        return array_values(array_unique($groups));
    }

    /**
     * Mengembalikan kode grup gudang bawaan untuk filter default tabel bila pengguna hanya terikat 1 grup gudang.
     * Mengembalikan `null` untuk pengelola lintas gudang (Developer, VP, AVP, Admin).
     */
    public function defaultWarehouseGroup(User $user): ?string
    {
        if ($this->canManageAllWarehouses($user)) {
            return null;
        }

        $groups = $this->assignedGroupCodes($user);

        return count($groups) === 1 ? $groups[0] : null;
    }

    /**
     * Menormalkan model gudang, kode grup (`GS1`–`GS3`), kode SLoc (`3B01`–`3C02`),
     * atau label nama gudang menjadi kode grup baku (`GS1`/`GS2`/`GS3`).
     */
    public function resolveGroupCode(object|string|null $warehouseOrGroup): ?string
    {
        if ($warehouseOrGroup === null) {
            return null;
        }

        if (is_object($warehouseOrGroup)) {
            $groupCode = $warehouseOrGroup->group_code ?? null;
            if (is_string($groupCode) && $groupCode !== '') {
                return $this->resolveGroupCode($groupCode);
            }

            $sloc = $warehouseOrGroup->storage_location ?? null;
            if (is_string($sloc) && $sloc !== '') {
                return $this->resolveGroupCode($sloc);
            }

            return null;
        }

        $upper = Str::upper(trim($warehouseOrGroup));
        if ($upper === '') {
            return null;
        }

        if (in_array($upper, self::ALL_GROUPS, true)) {
            return $upper;
        }

        if (isset(self::SLOC_TO_GROUP[$upper])) {
            return self::SLOC_TO_GROUP[$upper];
        }

        // Tangani format seperti "3B01 - GD 01 SPARE PART"
        $leadingToken = Str::upper(trim(Str::before($upper, ' ')));
        if (isset(self::SLOC_TO_GROUP[$leadingToken])) {
            return self::SLOC_TO_GROUP[$leadingToken];
        }

        if (str_contains($upper, 'SPAREPART 1') || str_contains($upper, 'GD 01')) {
            return self::GROUP_GS1;
        }

        if (str_contains($upper, 'SPAREPART 2') || str_contains($upper, 'BULK') || str_contains($upper, 'ALAT BERAT')) {
            return self::GROUP_GS2;
        }

        if (str_contains($upper, 'SPAREPART 3') || str_contains($upper, 'EX KPA') || str_contains($upper, 'EX-KPA') || str_contains($upper, 'ROTOR')) {
            return self::GROUP_GS3;
        }

        return null;
    }

    /**
     * Memeriksa apakah pengguna berhak melakukan aksi kelola (write) pada gudang/grup tertentu.
     */
    public function canManageWarehouse(User $user, object|string $warehouseOrGroup): bool
    {
        if (! (bool) ($user->is_active ?? true)) {
            return false;
        }

        if ($this->canManageAllWarehouses($user)) {
            return true;
        }

        $groupCode = $this->resolveGroupCode($warehouseOrGroup);
        if ($groupCode === null) {
            return false;
        }

        return in_array($groupCode, $this->assignedGroupCodes($user), true);
    }

    /**
     * Menegakkan hak kelola gudang di level service/aksi backend.
     *
     * @throws AuthorizationException
     */
    public function assertCanManageWarehouse(User $user, object|string $warehouseOrGroup): void
    {
        if (! $this->canManageWarehouse($user, $warehouseOrGroup)) {
            $groupCode = $this->resolveGroupCode($warehouseOrGroup) ?? (is_string($warehouseOrGroup) ? $warehouseOrGroup : 'gudang tersebut');

            throw new AuthorizationException(
                "Anda tidak memiliki hak kelola untuk {$groupCode}. Petugas yang terikat satu gudang hanya dapat melihat data gudang lain."
            );
        }
    }

    /**
     * Daftar kode SLoc SAP yang boleh dikelola oleh pengguna.
     *
     * @return list<string>
     */
    public function manageableStorageLocations(User $user): array
    {
        $allowedGroups = $this->assignedGroupCodes($user);
        $slocs = [];

        foreach (self::SLOC_TO_GROUP as $sloc => $groupCode) {
            if (in_array($groupCode, $allowedGroups, true)) {
                $slocs[] = $sloc;
            }
        }

        return $slocs;
    }

    public function groupLabel(?string $groupCode): string
    {
        if ($groupCode === null) {
            return 'Semua Gudang Sparepart';
        }

        return self::GROUP_LABELS[$groupCode] ?? $groupCode;
    }
}
