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
        if (! Schema::hasTable('planning_purchase_requisitions')) {
            Schema::create('planning_purchase_requisitions', function (Blueprint $table): void {
                $table->id();
                $table->string('pr_number', 40)->nullable()->index();
                $table->string('title', 255);
                $table->string('source_type', 30)->default('stock_rop')->index();
                $table->string('procurement_channel', 20)->default('PKT')->index();
                $table->string('commodity_group', 50)->default('chemical_methanol')->index();
                $table->string('material_group', 30)->nullable();
                $table->string('purchasing_group', 30)->nullable();
                $table->unsignedTinyInteger('current_stage')->default(2)->index();
                $table->string('status', 50)->default('Draft')->index();
                $table->boolean('is_on_hold')->default(false)->index();
                $table->text('hold_reason')->nullable();
                $table->string('oe_format', 30)->default('cif_pv');
                $table->decimal('total_oe_idr', 20, 2)->default(0);
                $table->boolean('requires_tkdn')->default(false);
                $table->date('target_eta_date')->nullable();
                $table->date('pr_date')->nullable();
                $table->text('specification_text')->nullable();
                $table->text('pr_sap_text')->nullable();
                $table->string('sap_pr_print_path', 255)->nullable();
                $table->unsignedBigInteger('pic_user_id')->nullable()->index();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->unsignedBigInteger('approved_avp_by')->nullable();
                $table->timestamp('approved_avp_at')->nullable();
                $table->unsignedBigInteger('released_vp_by')->nullable();
                $table->timestamp('released_vp_at')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('planning_pr_items')) {
            Schema::create('planning_pr_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('planning_purchase_requisition_id')
                    ->constrained('planning_purchase_requisitions')
                    ->cascadeOnDelete();
                $table->unsignedBigInteger('planning_material_id')->nullable()->index();
                $table->string('material_code', 40)->nullable()->index();
                $table->string('material_name', 255);
                $table->decimal('quantity', 18, 3)->default(0);
                $table->string('uom', 20)->default('Kg');
                $table->decimal('unit_price_idr', 18, 2)->default(0);
                $table->decimal('subtotal_idr', 20, 2)->default(0);
                $table->string('notes', 255)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('planning_pr_pos')) {
            Schema::create('planning_pr_pos', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('planning_purchase_requisition_id')
                    ->constrained('planning_purchase_requisitions')
                    ->cascadeOnDelete();
                $table->unsignedBigInteger('purchase_order_issued_id')->nullable()->index();
                $table->string('po_number', 40)->index();
                $table->date('po_date')->nullable();
                $table->string('vendor_name', 255)->nullable();
                $table->string('material_code', 40)->nullable();
                $table->decimal('quantity', 18, 3)->default(0);
                $table->string('uom', 20)->default('Kg');
                $table->decimal('amount_idr', 20, 2)->default(0);
                $table->date('eta_date')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('planning_pr_documents')) {
            Schema::create('planning_pr_documents', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('planning_purchase_requisition_id')
                    ->constrained('planning_purchase_requisitions')
                    ->cascadeOnDelete();
                $table->string('doc_type', 30)->index();
                $table->string('file_name', 255);
                $table->string('file_path', 255);
                $table->string('disk', 30)->default('local');
                $table->boolean('is_auto_generated')->default(true);
                $table->unsignedBigInteger('generated_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('planning_pr_histories')) {
            Schema::create('planning_pr_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('planning_purchase_requisition_id')
                    ->constrained('planning_purchase_requisitions')
                    ->cascadeOnDelete();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('action', 60);
                $table->unsignedTinyInteger('from_stage')->nullable();
                $table->unsignedTinyInteger('to_stage')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('planning_pr_histories');
        Schema::dropIfExists('planning_pr_documents');
        Schema::dropIfExists('planning_pr_pos');
        Schema::dropIfExists('planning_pr_items');
        Schema::dropIfExists('planning_purchase_requisitions');
    }
};
