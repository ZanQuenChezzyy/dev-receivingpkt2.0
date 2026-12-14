<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sparepart_issues')) {
            Schema::create('sparepart_issues', function (Blueprint $table): void {
                $table->id();
                $table->string('mir_number', 64)->unique();
                $table->string('issue_type', 16)->default('rutin')->index(); // rutin, ta
                $table->foreignId('sparepart_warehouse_id')
                    ->nullable()
                    ->constrained('sparepart_warehouses')
                    ->nullOnDelete();
                $table->string('reservation_no', 100)->nullable()->index();
                $table->boolean('inspect_reservasi')->default(false)->index();
                $table->timestamp('inspect_reservasi_at')->nullable();
                $table->foreignId('inspect_reservasi_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->boolean('inspect_ci')->default(false)->index();
                $table->timestamp('inspect_ci_at')->nullable();
                $table->foreignId('inspect_ci_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->string('status', 32)->default('pending_inspection')->index(); // draft, pending_inspection, issued, cancelled
                $table->boolean('has_negative_stock_override')->default(false)->index();
                $table->string('requester_npk', 64)->nullable()->index();
                $table->string('requester_name', 180)->nullable();
                $table->string('unit_kerja', 180)->nullable()->index();
                $table->string('no_hp', 60)->nullable();
                $table->string('equipment_no', 120)->nullable();
                $table->string('pabrik', 120)->nullable();
                $table->string('area', 180)->nullable();
                $table->string('planner_name', 180)->nullable();
                $table->longText('requester_signature')->nullable();
                $table->longText('issuer_signature')->nullable();
                $table->timestamp('requested_at')->nullable()->index();
                $table->timestamp('issued_at')->nullable()->index();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->string('import_hash', 64)->nullable()->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sparepart_issue_items')) {
            Schema::create('sparepart_issue_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('sparepart_issue_id')
                    ->constrained('sparepart_issues')
                    ->cascadeOnDelete();
                $table->foreignId('sparepart_stock_id')
                    ->nullable()
                    ->constrained('sparepart_stocks')
                    ->nullOnDelete();
                $table->string('material_code_sap', 64)->index();
                $table->string('description', 500)->nullable();
                $table->string('uom', 32)->default('EA');
                $table->decimal('qty_requested', 15, 4)->default(0);
                $table->decimal('qty_issued', 15, 4)->default(0);
                $table->decimal('boh_before', 15, 4)->nullable();
                $table->decimal('boh_after', 15, 4)->nullable();
                $table->boolean('is_negative_stock_override')->default(false)->index();
                $table->string('bin_lokasi', 120)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sparepart_issue_items');
        Schema::dropIfExists('sparepart_issues');
    }
};
