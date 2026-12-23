<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sp_plan_rol_periods', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120)->unique();
            $table->date('snapshot_date')->nullable()->index();
            $table->unsignedInteger('target_rutin_per_pic')->default(25);
            $table->unsignedInteger('target_ta_p4_per_pic')->default(15);
            $table->boolean('is_active')->default(false)->index();
            $table->unsignedInteger('total_rol_count')->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('sp_plan_rol_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('period_id')->constrained('sp_plan_rol_periods')->cascadeOnDelete();
            $table->string('material_code', 40)->index();
            $table->text('description')->nullable();
            $table->string('mvt_type', 30)->nullable()->index();
            $table->decimal('boh', 14, 4)->default(0);
            $table->string('uom', 20)->nullable();
            $table->decimal('min_stock', 14, 4)->default(0);
            $table->decimal('rop', 14, 4)->default(0);
            $table->decimal('roq', 14, 4)->default(0);
            $table->decimal('max_stock', 14, 4)->default(0);
            $table->string('mrp_type', 15)->nullable()->index();
            $table->string('abc_indicator', 10)->nullable()->index();
            $table->string('purchasing_group', 20)->nullable()->index();
            $table->string('material_group', 30)->nullable();
            $table->unsignedTinyInteger('priority')->nullable()->index();
            $table->boolean('is_critical')->default(false)->index();
            $table->string('eca_status', 80)->nullable();
            $table->decimal('boo1_pr', 14, 4)->default(0);
            $table->decimal('boo2_po', 14, 4)->default(0);
            $table->decimal('qty_mmm', 14, 4)->default(0);
            $table->decimal('qty_order_ror', 14, 4)->default(0);
            $table->decimal('qty_order_combined', 14, 4)->default(0);
            $table->string('draft_pr', 60)->nullable();
            $table->date('pr_date')->nullable();
            $table->string('last_po', 60)->nullable();
            $table->decimal('last_po_price', 18, 2)->nullable();
            $table->string('last_po_vendor', 180)->nullable();
            $table->string('currency', 10)->nullable();
            $table->string('rol_priority_label', 40)->nullable();
            $table->string('created_pr_number', 60)->nullable()->index();
            $table->date('created_pr_at')->nullable();
            $table->string('pic_name', 80)->nullable()->index();
            $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('asset_note', 160)->nullable();
            $table->string('rotor_note', 180)->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index(['period_id', 'material_code'], 'sp_rol_items_period_mat_idx');
            $table->index(['period_id', 'priority', 'is_critical'], 'sp_rol_items_prio_crit_idx');
        });

        Schema::create('sp_plan_mmm_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('period_id')->constrained('sp_plan_rol_periods')->cascadeOnDelete();
            $table->unsignedInteger('row_no')->nullable();
            $table->string('material_code', 40)->index();
            $table->text('description')->nullable();
            $table->string('purchasing_group', 20)->nullable();
            $table->string('material_group', 30)->nullable();
            $table->decimal('requirement_qty', 14, 4)->default(0);
            $table->string('uom', 20)->nullable();
            $table->string('plant_name', 60)->nullable()->index();
            $table->string('wo_number', 60)->nullable()->index();
            $table->string('validity_status', 30)->nullable()->index();
            $table->string('priority', 20)->nullable()->index();
            $table->string('pr_po_number', 80)->nullable();
            $table->string('pic_name', 80)->nullable()->index();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('sp_plan_pic_progresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('period_id')->nullable()->constrained('sp_plan_rol_periods')->nullOnDelete();
            $table->string('period_label', 60)->index();
            $table->date('period_date')->nullable()->index();
            $table->string('pic_name', 60)->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('target_rutin')->default(25);
            $table->unsignedInteger('realisasi_rutin')->default(0);
            $table->unsignedInteger('target_ta_p4')->default(0);
            $table->unsignedInteger('realisasi_ta_p4')->default(0);
            $table->unsignedInteger('total_realisasi')->default(0);
            $table->unsignedInteger('target_akumulasi')->default(25);
            $table->unsignedInteger('kekurangan_akhir')->default(0);
            $table->unsignedInteger('total_rol_snapshot')->default(0);
            $table->unsignedInteger('sisa_rol')->default(0);
            $table->timestamps();

            $table->unique(['period_label', 'pic_name'], 'sp_pic_prog_period_pic_unq');
        });

        Schema::create('sp_plan_rotor_evaluations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('row_no')->nullable();
            $table->string('material_code', 40)->index();
            $table->text('description')->nullable();
            $table->decimal('boh', 14, 4)->default(0);
            $table->string('uom', 20)->nullable();
            $table->decimal('rop', 14, 4)->default(0);
            $table->decimal('max_stock', 14, 4)->default(0);
            $table->string('mrp_type', 15)->nullable();
            $table->string('abc_indicator', 10)->nullable();
            $table->string('purchasing_group', 20)->nullable();
            $table->string('recommendation_note', 180)->nullable()->index();
            $table->text('additional_note')->nullable();
            $table->text('user_confirmation')->nullable();
            $table->string('conclusion', 60)->nullable()->index();
            $table->string('letter_number', 120)->nullable();
            $table->string('source_updated_label', 80)->nullable();
            $table->timestamps();
        });

        Schema::create('sp_plan_scp_funds', function (Blueprint $table): void {
            $table->id();
            $table->string('plant_label', 80)->unique();
            $table->string('fund_number', 40)->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sp_plan_asset_numbers', function (Blueprint $table): void {
            $table->id();
            $table->string('material_code', 40)->index();
            $table->text('description')->nullable();
            $table->string('dof_letter_number', 120)->nullable();
            $table->string('mrp_type', 15)->nullable();
            $table->string('abc_indicator', 10)->nullable();
            $table->string('purchasing_group', 20)->nullable();
            $table->string('asset_number', 60)->nullable()->index();
            $table->string('used_asset_number', 60)->nullable()->index();
            $table->string('created_pr_number', 60)->nullable();
            $table->string('pic_name', 80)->nullable();
            $table->string('status_note', 160)->nullable();
            $table->boolean('is_used')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('sp_plan_investment_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('fiscal_year')->default(2026)->index();
            $table->unsignedInteger('item_no')->nullable()->index();
            $table->string('item_code', 60)->nullable();
            $table->string('investment_type', 120)->nullable()->index();
            $table->string('category_group', 30)->nullable()->index();
            $table->text('item_name');
            $table->string('fund_center', 60)->nullable();
            $table->string('commit_item', 60)->nullable();
            $table->string('fund_code', 60)->nullable();
            $table->string('asset_number', 120)->nullable();
            $table->decimal('qty', 14, 4)->nullable();
            $table->string('uom', 30)->nullable();
            $table->string('ukpa', 120)->nullable()->index();
            $table->string('user_unit', 120)->nullable();
            $table->string('location', 120)->nullable();
            $table->string('ta_category', 80)->nullable();
            $table->string('origin_type', 30)->nullable()->index();
            $table->decimal('eac_amount', 20, 2)->default(0);
            $table->string('duration_type', 30)->nullable();
            $table->string('year_span', 40)->nullable();
            $table->decimal('rkap_amount', 20, 2)->default(0);
            $table->decimal('total_pr_value', 20, 2)->default(0);
            $table->decimal('total_po_value', 20, 2)->default(0);
            $table->string('status_ramon', 60)->nullable()->index();
            $table->string('status_internal', 60)->nullable()->index();
            $table->string('status_external', 60)->nullable();
            $table->string('procurement_channel', 20)->nullable()->index();
            $table->string('procurement_type', 30)->nullable()->index();
            $table->text('pic_names')->nullable();
            $table->string('eta_info', 160)->nullable();
            $table->text('previous_progress')->nullable();
            $table->text('recent_update')->nullable();
            $table->decimal('realization_until_prev_year', 20, 2)->default(0);
            $table->json('realization_monthly')->nullable();
            $table->decimal('total_realization_year', 20, 2)->default(0);
            $table->json('target_rkap_monthly')->nullable();
            $table->json('prognosa_monthly')->nullable();
            $table->decimal('total_prognosa_year', 20, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('sp_plan_investment_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('investment_item_id')->constrained('sp_plan_investment_items')->cascadeOnDelete();
            $table->unsignedInteger('line_index')->default(1);
            $table->string('mr_sr_number', 80)->nullable()->index();
            $table->string('sent_to_ppbj_at', 60)->nullable();
            $table->string('verified_ppbj_at', 60)->nullable();
            $table->string('procurex_number', 80)->nullable();
            $table->string('submitted_procurex_at', 60)->nullable();
            $table->string('sent_to_pi_at', 60)->nullable();
            $table->string('pr_number', 80)->nullable()->index();
            $table->decimal('pr_oe_value', 20, 2)->nullable();
            $table->string('sent_to_daan_pkt_at', 60)->nullable();
            $table->string('po_number', 80)->nullable()->index();
            $table->decimal('po_value_excl_ppn', 20, 2)->nullable();
            $table->string('line_status', 80)->nullable();
            $table->text('line_update')->nullable();
            $table->timestamps();
        });

        Schema::create('sp_plan_ramon_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('period_year')->index();
            $table->unsignedTinyInteger('period_month')->index();
            $table->date('as_of_date')->nullable();
            $table->string('label', 120);
            $table->boolean('is_active')->default(true);

            $table->decimal('pr_lead_time_avg_days', 6, 2)->default(0);
            $table->decimal('pr_sla_target_days', 6, 2)->default(7);
            $table->unsignedInteger('pr_issued_monthly')->default(0);
            $table->unsignedInteger('pr_issued_ytd')->default(0);
            $table->decimal('pr_within_sla_pct', 5, 2)->default(0);

            $table->decimal('material_service_monthly_pct', 5, 2)->default(0);
            $table->decimal('material_service_ytd_pct', 5, 2)->default(0);
            $table->decimal('material_service_target_pct', 5, 2)->default(90);

            $table->decimal('balance_actual_billion', 10, 2)->default(0);
            $table->decimal('balance_target_billion', 10, 2)->default(917);
            $table->decimal('balance_d1_target_billion', 10, 2)->default(800);
            $table->decimal('balance_realization_pct', 5, 2)->default(0);
            $table->decimal('balance_decrease_billion', 10, 2)->default(0);
            $table->decimal('balance_increase_billion', 10, 2)->default(0);

            $table->decimal('non_stock_decrease_billion', 10, 2)->default(0);
            $table->decimal('nd_decrease_billion', 10, 2)->default(0);

            $table->unsignedInteger('shp_evaluated_items')->default(0);
            $table->unsignedInteger('shp_total_items')->default(0);
            $table->unsignedInteger('shp_v1_to_pd_count')->default(0);
            $table->decimal('shp_v1_to_pd_saving_billion', 10, 2)->default(0);
            $table->unsignedInteger('shp_pd_to_v1_count')->default(0);
            $table->decimal('shp_pd_to_v1_value_billion', 10, 2)->default(0);
            $table->unsignedInteger('shp_to_obsolete_count')->default(0);
            $table->decimal('shp_to_obsolete_value_billion', 10, 2)->default(0);

            $table->unsignedInteger('catalog_reviewed_items')->default(0);
            $table->unsignedInteger('catalog_total_items')->default(0);
            $table->unsignedInteger('catalog_final_items')->default(0);
            $table->unsignedInteger('catalog_diff_items')->default(0);
            $table->unsignedInteger('duplication_reviewed_items')->default(0);
            $table->unsignedInteger('duplication_total_items')->default(0);

            $table->json('historical_usage_matrix')->nullable();
            $table->json('aging_reference_matrix')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['period_year', 'period_month'], 'sp_ramon_snap_ym_unq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sp_plan_ramon_snapshots');
        Schema::dropIfExists('sp_plan_investment_lines');
        Schema::dropIfExists('sp_plan_investment_items');
        Schema::dropIfExists('sp_plan_asset_numbers');
        Schema::dropIfExists('sp_plan_scp_funds');
        Schema::dropIfExists('sp_plan_rotor_evaluations');
        Schema::dropIfExists('sp_plan_pic_progresses');
        Schema::dropIfExists('sp_plan_mmm_requests');
        Schema::dropIfExists('sp_plan_rol_items');
        Schema::dropIfExists('sp_plan_rol_periods');
    }
};
