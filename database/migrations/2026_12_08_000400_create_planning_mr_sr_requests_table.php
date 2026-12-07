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
        if (! Schema::hasTable('planning_mr_sr_requests')) {
            Schema::create('planning_mr_sr_requests', function (Blueprint $table): void {
                $table->id();
                $table->string('no_mr_sr', 50)->unique();
                $table->string('title', 255);
                $table->string('request_type', 10)->default('MR')->index();
                $table->boolean('is_routine_service')->default(false)->index();
                $table->boolean('is_pi_centralized')->default(false)->index();
                $table->string('commodity_group', 50)->default('chemical_methanol')->index();
                $table->string('status', 30)->default('IN PROGRESS')->index();
                $table->unsignedBigInteger('requesting_unit_id')->nullable()->index();
                $table->date('received_at_ppbj')->nullable();
                $table->decimal('estimated_value_idr', 20, 2)->default(0);
                $table->unsignedBigInteger('pic_user_id')->nullable()->index();
                $table->unsignedBigInteger('registered_by')->nullable();
                $table->unsignedBigInteger('planning_purchase_requisition_id')->nullable()->index();
                $table->string('folder_attachment_path', 255)->nullable();
                $table->text('rejection_reason')->nullable();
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
        Schema::dropIfExists('planning_mr_sr_requests');
    }
};
