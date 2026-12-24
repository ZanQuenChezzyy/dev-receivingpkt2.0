<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sp_plan_ramon_snapshots')) {
            Schema::table('sp_plan_ramon_snapshots', function (Blueprint $table): void {
                $columns = [
                    'sla_pr_series',
                    'material_service_series',
                    'npk_raw_materials',
                    'critical_materials',
                    'sack_inventory',
                    'vendor_management',
                    'receiving_sla_series',
                    'procurement_centralization',
                    'bod_instructions',
                ];

                foreach ($columns as $column) {
                    if (! Schema::hasColumn('sp_plan_ramon_snapshots', $column)) {
                        $table->json($column)->nullable();
                    }
                }
            });
        }

        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'executive_dashboard_config')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->json('executive_dashboard_config')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sp_plan_ramon_snapshots')) {
            Schema::table('sp_plan_ramon_snapshots', function (Blueprint $table): void {
                $dropColumns = array_values(array_filter([
                    'sla_pr_series',
                    'material_service_series',
                    'npk_raw_materials',
                    'critical_materials',
                    'sack_inventory',
                    'vendor_management',
                    'receiving_sla_series',
                    'procurement_centralization',
                    'bod_instructions',
                ], static fn (string $col): bool => Schema::hasColumn('sp_plan_ramon_snapshots', $col)));

                if ($dropColumns !== []) {
                    $table->dropColumn($dropColumns);
                }
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'executive_dashboard_config')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('executive_dashboard_config');
            });
        }
    }
};
