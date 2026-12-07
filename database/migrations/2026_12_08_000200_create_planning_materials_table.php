<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('planning_materials')) {
            Schema::create('planning_materials', function (Blueprint $table): void {
                $table->id();
                $table->string('material_code', 30)->unique();
                $table->string('name');
                $table->string('commodity_group', 40)->index();
                $table->string('material_group', 20)->nullable();
                $table->string('purchasing_group', 20)->nullable();
                $table->string('uom', 20)->default('Kg');
                $table->boolean('is_import')->default(false);
                $table->decimal('boh', 15, 2)->default(0);
                $table->decimal('boo', 15, 2)->default(0);
                $table->decimal('qc_qty', 15, 2)->default(0);
                $table->decimal('monthly_usage', 15, 2)->default(0);
                $table->decimal('min_stock', 15, 2)->default(0);
                $table->decimal('safety_stock', 15, 2)->default(0);
                $table->decimal('rop', 15, 2)->default(0);
                $table->string('last_oe_format', 30)->default('cif_pv');
                $table->decimal('market_or_contract_price_usd', 15, 4)->nullable();
                $table->decimal('bi_exchange_rate', 15, 2)->nullable();
                $table->decimal('cif_cost_percent', 6, 2)->default(0);
                $table->decimal('discount_rate_percent', 6, 2)->default(5.00);
                $table->text('specification_text')->nullable();
                $table->text('pr_text_template')->nullable();
                $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('last_stock_synced_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('planning_materials');
    }
};
