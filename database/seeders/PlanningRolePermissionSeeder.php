<?php

namespace Database\Seeders;

use App\Services\PortalAccessService;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PlanningRolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $portalPermissions = [
            PortalAccessService::PERM_ACCESS_RECEIVING,
            PortalAccessService::PERM_ACCESS_PLANNING_NON_SP,
        ];

        $crudModules = [
            'Planning Material',
            'Planning Pr',
            'Planning Mr Sr',
            'Planning Clarification',
        ];

        $crudPermissions = [];
        foreach ($crudModules as $module) {
            foreach (['View Any', 'View', 'Create', 'Update', 'Delete'] as $verb) {
                $crudPermissions[] = "{$verb} {$module}";
            }
        }

        $workflowPermissions = [
            'Draft Planning Pr',
            'Review Planning Pr',
            'Approve Avp Planning Pr',
            'Release Vp Planning Pr',
            'Hold Planning Pr',
            'Return Planning Pr',
            'Intake Planning Mr Sr',
            'Manage Clarification Mail',
            'Sign Avp Clarification',
            'Respond Department Clarification',
            'Review Clarification',
            'Process Sap Clarification',
        ];

        $userManagementPermissions = [
            'View Any User',
            'View User',
            'Create User',
            'Update User',
            'Delete User',
            'Restore User',
            'Force Delete User',
            'View Any Role',
            'View Role',
            'Create Role',
            'Update Role',
            'Delete Role',
            'Restore Role',
            'Force Delete Role',
            'View Any Permission',
            'View Permission',
            'Create Permission',
            'Update Permission',
            'Delete Permission',
            'Restore Permission',
            'Force Delete Permission',
        ];

        $allPermissions = array_values(array_unique([
            ...$portalPermissions,
            ...$crudPermissions,
            ...$workflowPermissions,
            ...$userManagementPermissions,
        ]));

        foreach ($allPermissions as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        // 1. Developer — Pengelola tunggal seluruh sistem, akun, role, dan seluruh portal (pertahankan seluruh izin di DB)
        $developer = Role::firstOrCreate(['name' => PortalAccessService::ROLE_DEVELOPER, 'guard_name' => 'web']);
        $developer->syncPermissions(
            Permission::query()->where('guard_name', 'web')->pluck('name')->all()
        );

        // 2. Pastikan seluruh Role Receiving eksisting otomatis memegang Access Portal Receiving (tanpa putus akses)
        $existingReceivingRoles = Role::query()
            ->where('guard_name', 'web')
            ->whereNotIn('name', [
                ...PortalAccessService::NON_RECEIVING_EXCLUSIVE_ROLES,
                PortalAccessService::ROLE_DEVELOPER,
                PortalAccessService::ROLE_VP_PPP,
            ])
            ->get();

        foreach ($existingReceivingRoles as $receivingRole) {
            $receivingRole->givePermissionTo(PortalAccessService::PERM_ACCESS_RECEIVING);
        }

        // 3. VP PP&P — Akses pantau kedua portal + persetujuan akhir & rilis PR Tahap 5
        $vp = Role::firstOrCreate(['name' => PortalAccessService::ROLE_VP_PPP, 'guard_name' => 'web']);
        $vp->syncPermissions([
            PortalAccessService::PERM_ACCESS_RECEIVING,
            PortalAccessService::PERM_ACCESS_PLANNING_NON_SP,
            'View Any Planning Material',
            'View Planning Material',
            'View Any Planning Pr',
            'View Planning Pr',
            'View Any Planning Mr Sr',
            'View Planning Mr Sr',
            'View Any Planning Clarification',
            'View Planning Clarification',
            'Release Vp Planning Pr',
            'Hold Planning Pr',
            'Return Planning Pr',
        ]);

        // 4. AVP Perencanaan Non-SP & Jasa
        $avpNonSp = Role::firstOrCreate(['name' => PortalAccessService::ROLE_AVP_NON_SP, 'guard_name' => 'web']);
        $avpNonSp->syncPermissions([
            PortalAccessService::PERM_ACCESS_PLANNING_NON_SP,
            'View Any Planning Material',
            'View Planning Material',
            'View Any Planning Pr',
            'View Planning Pr',
            'View Any Planning Mr Sr',
            'View Planning Mr Sr',
            'View Any Planning Clarification',
            'View Planning Clarification',
            'Approve Avp Planning Pr',
            'Hold Planning Pr',
            'Return Planning Pr',
            'Sign Avp Clarification',
        ]);

        // 5. Reviewer Non-SP & Jasa (Meitha, Rachmad)
        $reviewerNonSp = Role::firstOrCreate(['name' => PortalAccessService::ROLE_REVIEWER_NON_SP, 'guard_name' => 'web']);
        $reviewerNonSp->syncPermissions([
            PortalAccessService::PERM_ACCESS_PLANNING_NON_SP,
            'View Any Planning Material',
            'View Planning Material',
            'View Any Planning Pr',
            'View Planning Pr',
            'View Any Planning Mr Sr',
            'View Planning Mr Sr',
            'View Any Planning Clarification',
            'View Planning Clarification',
            'Review Planning Pr',
            'Hold Planning Pr',
            'Return Planning Pr',
            'Review Clarification',
        ]);

        // 6. Drafter Non-SP & Jasa (Idris, Hanifa, Fahri, Septian, Lulu — boleh saling bantu antar-Drafter)
        $drafterNonSp = Role::firstOrCreate(['name' => PortalAccessService::ROLE_DRAFTER_NON_SP, 'guard_name' => 'web']);
        $drafterNonSp->syncPermissions([
            PortalAccessService::PERM_ACCESS_PLANNING_NON_SP,
            'View Any Planning Material',
            'View Planning Material',
            'Create Planning Material',
            'Update Planning Material',
            'View Any Planning Pr',
            'View Planning Pr',
            'Create Planning Pr',
            'Update Planning Pr',
            'View Any Planning Mr Sr',
            'View Planning Mr Sr',
            'Create Planning Mr Sr',
            'Update Planning Mr Sr',
            'View Any Planning Clarification',
            'View Planning Clarification',
            'Draft Planning Pr',
            'Hold Planning Pr',
            'Return Planning Pr',
            'Process Sap Clarification',
        ]);

        // 7. PPBJ — Registrasi MR/SR dari ProcureX & distribusi ke Drafter
        $ppbj = Role::firstOrCreate(['name' => PortalAccessService::ROLE_PPBJ, 'guard_name' => 'web']);
        $ppbj->syncPermissions([
            PortalAccessService::PERM_ACCESS_PLANNING_NON_SP,
            'View Any Planning Mr Sr',
            'View Planning Mr Sr',
            'Create Planning Mr Sr',
            'Update Planning Mr Sr',
            'Intake Planning Mr Sr',
            'View Any Planning Pr',
            'View Planning Pr',
        ]);

        // 8. Admin Surat Perencanaan (Dwi, Darmaji)
        $adminSurat = Role::firstOrCreate(['name' => PortalAccessService::ROLE_ADMIN_SURAT, 'guard_name' => 'web']);
        $adminSurat->syncPermissions([
            PortalAccessService::PERM_ACCESS_PLANNING_NON_SP,
            'View Any Planning Clarification',
            'View Planning Clarification',
            'Create Planning Clarification',
            'Update Planning Clarification',
            'Manage Clarification Mail',
            'Respond Department Clarification',
            'View Any Planning Pr',
            'View Planning Pr',
        ]);

        // 9. User Departemen (User Luar PP&P — Tanpa izin masuk portal internal, hanya menjawab klarifikasi bagiannya)
        $deptUser = Role::firstOrCreate(['name' => PortalAccessService::ROLE_USER_DEPARTEMEN, 'guard_name' => 'web']);
        $deptUser->syncPermissions([
            'Respond Department Clarification',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
