<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $addedHandoverStatus = false;

        if (Schema::hasTable('warehouse_transmittals')) {
            $addedHandoverStatus = ! Schema::hasColumn('warehouse_transmittals', 'handover_status');

            Schema::table('warehouse_transmittals', function (Blueprint $table): void {
                if (! Schema::hasColumn('warehouse_transmittals', 'handover_status')) {
                    $table->string('handover_status', 32)->default('sent')->index();
                }
                if (! Schema::hasColumn('warehouse_transmittals', 'target_sparepart_warehouse_id')) {
                    $table->foreignId('target_sparepart_warehouse_id')
                        ->nullable()
                        ->constrained('sparepart_warehouses')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('warehouse_transmittals', 'dispatched_at')) {
                    $table->timestamp('dispatched_at')->nullable();
                }
                if (! Schema::hasColumn('warehouse_transmittals', 'received_at')) {
                    $table->timestamp('received_at')->nullable();
                }
                if (! Schema::hasColumn('warehouse_transmittals', 'received_by')) {
                    $table->foreignId('received_by')
                        ->nullable()
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('warehouse_transmittals', 'handover_notes')) {
                    $table->text('handover_notes')->nullable();
                }
            });

            // Tandai transmittal historis sebelum cutover sebagai 'legacy' agar tidak membanjiri antrean baru
            if ($addedHandoverStatus) {
                DB::table('warehouse_transmittals')
                    ->whereNull('dispatched_at')
                    ->update(['handover_status' => 'legacy']);
            }
        }

        if (Schema::hasTable('warehouse_transmittal_items')) {
            Schema::table('warehouse_transmittal_items', function (Blueprint $table): void {
                if (! Schema::hasColumn('warehouse_transmittal_items', 'qty_sent')) {
                    $table->decimal('qty_sent', 15, 4)->nullable();
                }
                if (! Schema::hasColumn('warehouse_transmittal_items', 'qty_received')) {
                    $table->decimal('qty_received', 15, 4)->nullable();
                }
                if (! Schema::hasColumn('warehouse_transmittal_items', 'qty_discrepancy')) {
                    $table->decimal('qty_discrepancy', 15, 4)->default(0);
                }
                if (! Schema::hasColumn('warehouse_transmittal_items', 'receive_status')) {
                    $table->string('receive_status', 24)->default('pending')->index();
                }
                if (! Schema::hasColumn('warehouse_transmittal_items', 'assigned_bin_lokasi')) {
                    $table->string('assigned_bin_lokasi', 120)->nullable();
                }
                if (! Schema::hasColumn('warehouse_transmittal_items', 'received_at')) {
                    $table->timestamp('received_at')->nullable();
                }
                if (! Schema::hasColumn('warehouse_transmittal_items', 'received_by')) {
                    $table->foreignId('received_by')
                        ->nullable()
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('warehouse_transmittal_items', 'discrepancy_notes')) {
                    $table->text('discrepancy_notes')->nullable();
                }
            });
        }

        if (! Schema::hasTable('sparepart_receipts')) {
            Schema::create('sparepart_receipts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('sparepart_warehouse_id')
                    ->nullable()
                    ->constrained('sparepart_warehouses')
                    ->nullOnDelete();
                $table->foreignId('warehouse_transmittal_id')
                    ->nullable()
                    ->constrained('warehouse_transmittals')
                    ->nullOnDelete();
                $table->foreignId('warehouse_transmittal_item_id')
                    ->nullable()
                    ->constrained('warehouse_transmittal_items')
                    ->nullOnDelete();
                $table->date('inspection_date')->nullable()->index();
                $table->string('po_number', 64)->nullable()->index();
                $table->string('document_no', 100)->nullable()->index();
                $table->string('material_code_sap', 64)->index();
                $table->string('description', 500)->nullable();
                $table->decimal('qty_sent', 15, 4)->nullable();
                $table->decimal('qty_received', 15, 4)->default(0);
                $table->decimal('qty_discrepancy', 15, 4)->default(0);
                $table->string('uom', 32)->default('EA');
                $table->string('location', 120)->nullable();
                $table->date('document_received_date')->nullable();
                $table->date('final_post_date')->nullable();
                $table->string('status', 24)->default('matched')->index(); // matched, discrepancy, manual
                $table->text('notes')->nullable();
                $table->foreignId('received_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->string('import_hash', 64)->nullable()->unique();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sparepart_receipts');

        if (Schema::hasTable('warehouse_transmittal_items')) {
            Schema::table('warehouse_transmittal_items', function (Blueprint $table): void {
                if (Schema::hasColumn('warehouse_transmittal_items', 'received_by')) {
                    try {
                        $table->dropForeign(['received_by']);
                    } catch (Throwable) {
                    }
                }
                foreach (['qty_sent', 'qty_received', 'qty_discrepancy', 'receive_status', 'assigned_bin_lokasi', 'received_at', 'received_by', 'discrepancy_notes'] as $col) {
                    if (Schema::hasColumn('warehouse_transmittal_items', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('warehouse_transmittals')) {
            Schema::table('warehouse_transmittals', function (Blueprint $table): void {
                foreach (['target_sparepart_warehouse_id', 'received_by'] as $fkCol) {
                    if (Schema::hasColumn('warehouse_transmittals', $fkCol)) {
                        try {
                            $table->dropForeign([$fkCol]);
                        } catch (Throwable) {
                        }
                    }
                }
                foreach (['handover_status', 'target_sparepart_warehouse_id', 'dispatched_at', 'received_at', 'received_by', 'handover_notes'] as $col) {
                    if (Schema::hasColumn('warehouse_transmittals', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
