<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sparepart_loan_receipts')) {
            Schema::create('sparepart_loan_receipts', function (Blueprint $table): void {
                $table->id();
                $table->string('loan_no', 64)->unique();
                $table->string('source_type', 32)->default('receiving_loan')->index(); // receiving_loan, user_return, third_party_loan
                $table->unsignedBigInteger('delivery_order_receipt_id')->nullable()->index();
                $table->unsignedBigInteger('delivery_order_receipt_detail_id')->nullable()->index();
                $table->unsignedBigInteger('material_issue_id')->nullable()->index();
                $table->foreignId('sparepart_warehouse_id')
                    ->constrained('sparepart_warehouses')
                    ->cascadeOnDelete();
                $table->string('material_code_sap', 64)->index();
                $table->string('description', 500)->nullable();
                $table->decimal('qty_borrowed', 15, 4)->default(0);
                $table->decimal('qty_received_warehouse', 15, 4)->nullable();
                $table->string('uom', 32)->default('EA');
                $table->string('bin_lokasi', 120)->nullable();
                $table->string('borrower_name', 180)->nullable();
                $table->string('borrower_npk', 64)->nullable()->index();
                $table->string('borrower_unit', 180)->nullable();
                $table->string('equipment_no', 120)->nullable();
                $table->date('handover_date')->nullable()->index();
                $table->date('return_due_date')->nullable()->index();
                $table->timestamp('received_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->string('status', 32)->default('menunggu_terima')->index(); // menunggu_terima, diterima_gudang, dikembalikan_user, selesai
                $table->foreignId('receiving_handed_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->foreignId('warehouse_received_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->text('notes')->nullable();
                $table->boolean('post_to_stock')->default(false);
                $table->boolean('stock_posted')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sparepart_loan_receipts');
    }
};
