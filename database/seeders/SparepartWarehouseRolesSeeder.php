<?php

namespace Database\Seeders;

use App\Services\PortalAccessService;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SparepartWarehouseRolesSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $portalPermissions = [
            PortalAccessService::PERM_ACCESS_WAREHOUSE_SPAREPART,
        ];

        $crudModules = [
            'Sparepart Warehouse',
            'Sparepart Stock',
            'Sparepart Stock Card',
            'Sparepart Receipt',
            'Sparepart Loan Receipt',
            'Sparepart Issue',
            'Sparepart Master',
        ];

        $crudPermissions = [];
        foreach ($crudModules as $module) {
            foreach (['View Any', 'View', 'Create', 'Update', 'Delete'] as $verb) {
                $crudPermissions[] = "{$verb} {$module}";
            }
        }

        $operationalPermissions = [
            'Scan Receive Transmittal',
            'Inspect Sparepart Issue',
            'Adjust Sparepart Stock',
            'Import Sparepart Stock',
        ];

        $allPermissions = array_values(array_unique([
            ...$portalPermissions,
            ...$crudPermissions,
            ...$operationalPermissions,
        ]));

        foreach ($allPermissions as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        // 1. Developer — penuh seluruh izin sistem
        $developer = Role::firstOrCreate(['name' => PortalAccessService::ROLE_DEVELOPER, 'guard_name' => 'web']);
        $developer->syncPermissions(
            Permission::query()->where('guard_name', 'web')->pluck('name')->all()
        );

        // 2. VP PP&P — tambahkan akses Portal Pergudangan Sparepart tanpa menghapus izin Receiving & Planning
        $vp = Role::firstOrCreate(['name' => PortalAccessService::ROLE_VP_PPP, 'guard_name' => 'web']);
        $vp->givePermissionTo($allPermissions);

        // 3. AVP Pergudangan Spareparts & Admin Pergudangan Spareparts — pengelola penuh seluruh 6 gudang
        $avp = Role::firstOrCreate(['name' => PortalAccessService::ROLE_AVP_GUDANG_SP, 'guard_name' => 'web']);
        $avp->syncPermissions($allPermissions);

        $adminSp = Role::firstOrCreate(['name' => PortalAccessService::ROLE_ADMIN_GUDANG_SP, 'guard_name' => 'web']);
        $adminSp->syncPermissions($allPermissions);

        // 4. Staff Gudang Sparepart 1/2/3 — Read-All / Write-Scoped (dibatasi per grup gudang di Policy & Service)
        $staffPermissions = [
            PortalAccessService::PERM_ACCESS_WAREHOUSE_SPAREPART,
            'View Any Sparepart Warehouse',
            'View Sparepart Warehouse',
            'View Any Sparepart Stock',
            'View Sparepart Stock',
            'Create Sparepart Stock',
            'Update Sparepart Stock',
            'View Any Sparepart Stock Card',
            'View Sparepart Stock Card',
            'View Any Sparepart Receipt',
            'View Sparepart Receipt',
            'Create Sparepart Receipt',
            'Update Sparepart Receipt',
            'View Any Sparepart Loan Receipt',
            'View Sparepart Loan Receipt',
            'Create Sparepart Loan Receipt',
            'Update Sparepart Loan Receipt',
            'View Any Sparepart Issue',
            'View Sparepart Issue',
            'Create Sparepart Issue',
            'Update Sparepart Issue',
            'View Any Sparepart Master',
            'View Sparepart Master',
            'Scan Receive Transmittal',
            'Inspect Sparepart Issue',
            'Adjust Sparepart Stock',
        ];

        foreach ([
            PortalAccessService::ROLE_STAFF_GUDANG_SP_1,
            PortalAccessService::ROLE_STAFF_GUDANG_SP_2,
            PortalAccessService::ROLE_STAFF_GUDANG_SP_3,
        ] as $staffRoleName) {
            $role = Role::firstOrCreate(['name' => $staffRoleName, 'guard_name' => 'web']);
            $role->syncPermissions($staffPermissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
