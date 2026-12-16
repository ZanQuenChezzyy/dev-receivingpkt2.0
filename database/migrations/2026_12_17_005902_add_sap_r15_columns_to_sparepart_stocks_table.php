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
        if (! Schema::hasTable('sparepart_stocks')) {
            return;
        }

        Schema::table('sparepart_stocks', function (Blueprint $table): void {
            if (! Schema::hasColumn('sparepart_stocks', 'mrp_type')) {
                $table->string('mrp_type', 16)->nullable()->index()->after('sap_storage_label');
            }
            if (! Schema::hasColumn('sparepart_stocks', 'abc_indicator')) {
                $table->string('abc_indicator', 8)->nullable()->index()->after('mrp_type');
            }
            if (! Schema::hasColumn('sparepart_stocks', 'min_reorder_point')) {
                $table->decimal('min_reorder_point', 15, 4)->nullable()->after('abc_indicator');
            }
            if (! Schema::hasColumn('sparepart_stocks', 'max_stock_level')) {
                $table->decimal('max_stock_level', 15, 4)->nullable()->after('min_reorder_point');
            }
            if (! Schema::hasColumn('sparepart_stocks', 'moving_avg_price')) {
                $table->decimal('moving_avg_price', 20, 2)->nullable()->after('max_stock_level');
            }
            if (! Schema::hasColumn('sparepart_stocks', 'last_issue_date')) {
                $table->date('last_issue_date')->nullable()->index()->after('moving_avg_price');
            }
            if (! Schema::hasColumn('sparepart_stocks', 'last_receipt_date')) {
                $table->date('last_receipt_date')->nullable()->index()->after('last_issue_date');
            }
            if (! Schema::hasColumn('sparepart_stocks', 'po_on_order_stock')) {
                $table->decimal('po_on_order_stock', 15, 4)->nullable()->after('last_receipt_date');
            }
            if (! Schema::hasColumn('sparepart_stocks', 'pr_open_quantity')) {
                $table->decimal('pr_open_quantity', 15, 4)->nullable()->after('po_on_order_stock');
            }
            if (! Schema::hasColumn('sparepart_stocks', 'value_inventory')) {
                $table->decimal('value_inventory', 20, 2)->nullable()->after('pr_open_quantity');
            }
            if (! Schema::hasColumn('sparepart_stocks', 'purchasing_group')) {
                $table->string('purchasing_group', 16)->nullable()->index()->after('value_inventory');
            }
            if (! Schema::hasColumn('sparepart_stocks', 'mrp_controller')) {
                $table->string('mrp_controller', 16)->nullable()->index()->after('purchasing_group');
            }
            if (! Schema::hasColumn('sparepart_stocks', 'material_type')) {
                $table->string('material_type', 16)->nullable()->index()->after('mrp_controller');
            }
            if (! Schema::hasColumn('sparepart_stocks', 'material_group')) {
                $table->string('material_group', 32)->nullable()->index()->after('material_type');
            }
            if (! Schema::hasColumn('sparepart_stocks', 'plant')) {
                $table->string('plant', 120)->nullable()->after('material_group');
            }
            if (! Schema::hasColumn('sparepart_stocks', 'lot_size')) {
                $table->string('lot_size', 16)->nullable()->after('plant');
            }
            if (! Schema::hasColumn('sparepart_stocks', 'valuation_type')) {
                $table->string('valuation_type', 32)->nullable()->index()->after('lot_size');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('sparepart_stocks')) {
            return;
        }

        $columns = [
            'mrp_type',
            'abc_indicator',
            'min_reorder_point',
            'max_stock_level',
            'moving_avg_price',
            'last_issue_date',
            'last_receipt_date',
            'po_on_order_stock',
            'pr_open_quantity',
            'value_inventory',
            'purchasing_group',
            'mrp_controller',
            'material_type',
            'material_group',
            'plant',
            'lot_size',
            'valuation_type',
        ];

        $existing = array_values(array_filter(
            $columns,
            static fn (string $col): bool => Schema::hasColumn('sparepart_stocks', $col),
        ));

        if ($existing !== []) {
            Schema::table('sparepart_stocks', function (Blueprint $table) use ($existing): void {
                $table->dropColumn($existing);
            });
        }
    }
};
