<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('planning_materials')) {
            Schema::table('planning_materials', function (Blueprint $table): void {
                if (! Schema::hasColumn('planning_materials', 'max_stock')) {
                    $table->decimal('max_stock', 18, 3)->nullable()->after('rop');
                }
                if (! Schema::hasColumn('planning_materials', 'delivery_time_days')) {
                    $table->unsignedInteger('delivery_time_days')->nullable()->after('max_stock');
                }
                if (! Schema::hasColumn('planning_materials', 'total_lead_time_days')) {
                    $table->unsignedInteger('total_lead_time_days')->nullable()->after('delivery_time_days');
                }
                if (! Schema::hasColumn('planning_materials', 'planned_pr_date')) {
                    $table->date('planned_pr_date')->nullable()->after('total_lead_time_days');
                }
                if (! Schema::hasColumn('planning_materials', 'manufacturer')) {
                    $table->string('manufacturer', 255)->nullable()->after('planned_pr_date');
                }
                if (! Schema::hasColumn('planning_materials', 'packaging_label')) {
                    $table->string('packaging_label', 255)->nullable()->after('manufacturer');
                }
                if (! Schema::hasColumn('planning_materials', 'spec_reference')) {
                    $table->string('spec_reference', 120)->nullable()->after('packaging_label');
                }
                if (! Schema::hasColumn('planning_materials', 'spec_json')) {
                    $table->json('spec_json')->nullable()->after('spec_reference');
                }
                if (! Schema::hasColumn('planning_materials', 'requirement_flags')) {
                    $table->json('requirement_flags')->nullable()->after('spec_json');
                }
                if (! Schema::hasColumn('planning_materials', 'own_requirement_text')) {
                    $table->text('own_requirement_text')->nullable()->after('requirement_flags');
                }
            });
        }

        if (! Schema::hasTable('planning_oe_records')) {
            Schema::create('planning_oe_records', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('planning_purchase_requisition_id')->nullable()->index();
                $table->unsignedBigInteger('planning_material_id')->nullable()->index();
                $table->string('kind', 20)->default('non_methanol')->index();
                $table->string('pr_number', 60)->nullable()->index();
                $table->boolean('is_draft')->default(true)->index();
                $table->string('source_label', 60)->nullable();
                $table->string('method', 60)->default('Present Value');
                $table->string('material_code', 40)->nullable()->index();
                $table->string('material_name', 255);
                $table->string('purchasing_group', 30)->nullable();
                $table->decimal('quantity', 18, 3)->default(0);
                $table->string('uom', 20)->default('Kg');
                $table->string('last_po_no', 50)->nullable();
                $table->decimal('last_po_price_idr', 18, 2)->nullable();
                $table->date('last_po_date')->nullable();
                $table->date('estimation_date')->nullable();
                $table->date('eta_date')->nullable();
                $table->decimal('cif_percent', 8, 4)->nullable();
                $table->decimal('margin_percent', 8, 4)->nullable();
                $table->decimal('n_years', 10, 6)->nullable();
                $table->decimal('pv_factor', 12, 7)->nullable();
                $table->decimal('calculated_unit_price_idr', 18, 2)->nullable();
                $table->decimal('suggested_rounded_idr', 18, 2)->nullable();
                $table->decimal('final_unit_price_idr', 18, 2)->default(0);
                $table->decimal('total_oe_idr', 20, 2)->default(0);
                $table->decimal('methanex_price_usd', 14, 2)->nullable();
                $table->string('methanex_period', 60)->nullable();
                $table->decimal('usd_idr_rate', 14, 2)->nullable();
                $table->decimal('margin_usd', 14, 2)->nullable();
                $table->decimal('hedging_usd', 14, 2)->nullable();
                $table->decimal('total_usd', 14, 2)->nullable();
                $table->decimal('oe_per_mt_idr', 18, 2)->nullable();
                $table->decimal('oe_per_kg_idr', 18, 2)->nullable();
                $table->string('po_realization_no', 50)->nullable();
                $table->date('po_realization_date')->nullable();
                $table->decimal('po_net_price_idr', 18, 2)->nullable();
                $table->string('supply_status', 60)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('planning_tax_rates')) {
            Schema::create('planning_tax_rates', function (Blueprint $table): void {
                $table->id();
                $table->date('period_start');
                $table->date('period_end');
                $table->decimal('usd_rate', 14, 2)->default(0);
                $table->decimal('eur_rate', 14, 2)->default(0);
                $table->decimal('jpy_rate', 14, 2)->default(0);
                $table->decimal('sgd_rate', 14, 2)->default(0);
                $table->string('source_note', 255)->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('planning_tkdn_forms')) {
            Schema::create('planning_tkdn_forms', function (Blueprint $table): void {
                $table->id();
                $table->string('form_number', 80)->unique();
                $table->unsignedSmallInteger('sequence_year')->index();
                $table->unsignedInteger('sequence_no');
                $table->date('form_date');
                $table->unsignedBigInteger('planning_purchase_requisition_id')->nullable()->index();
                $table->string('pr_number', 50)->nullable()->index();
                $table->string('procurement_name', 255);
                $table->string('requesting_unit_name', 120)->default('PP&P');
                $table->string('estimated_need_label', 120)->nullable();
                $table->decimal('total_value_idr', 20, 2)->default(0);
                $table->json('items_json')->nullable();
                $table->text('notes')->nullable();
                $table->string('pdf_path', 255)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('planning_tkdn_forms');
        Schema::dropIfExists('planning_tax_rates');
        Schema::dropIfExists('planning_oe_records');
    }
};
