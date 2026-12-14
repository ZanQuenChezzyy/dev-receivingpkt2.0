<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sparepart_warehouses')) {
            Schema::create('sparepart_warehouses', function (Blueprint $table): void {
                $table->id();
                $table->string('group_code', 16)->index(); // GS1, GS2, GS3
                $table->string('group_name', 120);
                $table->string('storage_location', 16)->unique(); // 3B01, 3B02, 3C01, 3H01, 3B04, 3C02
                $table->string('name', 150);
                $table->foreignId('warehouse_destination_id')
                    ->nullable()
                    ->constrained('warehouse_destinations')
                    ->nullOnDelete();
                $table->foreignId('pic_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sparepart_stocks')) {
            Schema::create('sparepart_stocks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('sparepart_warehouse_id')
                    ->constrained('sparepart_warehouses')
                    ->cascadeOnDelete();
                $table->string('material_code_sap', 64)->index();
                $table->string('description', 500)->nullable();
                $table->string('uom', 32)->default('EA');
                $table->decimal('qty_boh', 15, 4)->default(0)->index();
                $table->decimal('qty_issued_total', 15, 4)->default(0);
                $table->string('bin_lokasi', 120)->nullable()->index();
                $table->string('old_stock_no', 120)->nullable()->index();
                $table->string('sap_storage_label', 150)->nullable();
                $table->timestamps();

                $table->unique(['sparepart_warehouse_id', 'material_code_sap'], 'sp_stocks_wh_mat_unique');
            });
        }

        if (! Schema::hasTable('sparepart_stock_cards')) {
            Schema::create('sparepart_stock_cards', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('sparepart_warehouse_id')
                    ->nullable()
                    ->constrained('sparepart_warehouses')
                    ->nullOnDelete();
                $table->foreignId('sparepart_stock_id')
                    ->nullable()
                    ->constrained('sparepart_stocks')
                    ->nullOnDelete();
                $table->timestamp('transaction_date')->nullable()->index();
                $table->string('material_code_sap', 64)->index();
                $table->string('description', 500)->nullable();
                $table->string('reference_no', 120)->nullable()->index();
                $table->string('movement_type', 24)->default('in')->index(); // in, out, adjustment, loan_in, loan_out
                $table->decimal('qty_in', 15, 4)->default(0);
                $table->decimal('qty_out', 15, 4)->default(0);
                $table->decimal('sisa_stok', 15, 4)->default(0);
                $table->boolean('is_negative_stock')->default(false)->index();
                $table->string('source_type', 100)->nullable();
                $table->unsignedBigInteger('source_id')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->string('import_hash', 64)->nullable()->unique();
                $table->timestamps();

                $table->index(['sparepart_warehouse_id', 'transaction_date'], 'sp_cards_wh_date_idx');
                $table->index(['source_type', 'source_id'], 'sp_cards_source_idx');
            });
        }

        if (! Schema::hasTable('sparepart_master_users')) {
            Schema::create('sparepart_master_users', function (Blueprint $table): void {
                $table->id();
                $table->string('npk', 64)->index();
                $table->string('name', 180)->index();
                $table->string('unit_kerja', 180)->nullable()->index();
                $table->string('no_hp', 50)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['npk', 'name'], 'sp_master_users_npk_name_unique');
            });
        }

        if (! Schema::hasTable('sparepart_master_planners')) {
            Schema::create('sparepart_master_planners', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 180)->unique();
                $table->string('unit_kerja', 180)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sparepart_master_plant_areas')) {
            Schema::create('sparepart_master_plant_areas', function (Blueprint $table): void {
                $table->id();
                $table->string('pabrik', 120)->index();
                $table->string('area', 180)->index();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['pabrik', 'area'], 'sp_plant_area_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sparepart_master_plant_areas');
        Schema::dropIfExists('sparepart_master_planners');
        Schema::dropIfExists('sparepart_master_users');
        Schema::dropIfExists('sparepart_stock_cards');
        Schema::dropIfExists('sparepart_stocks');
        Schema::dropIfExists('sparepart_warehouses');
    }
};
