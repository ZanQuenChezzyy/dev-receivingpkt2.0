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
        Schema::table('material_issues', function (Blueprint $table) {
            if (! Schema::hasColumn('material_issues', 'status')) {
                $table->string('status', 20)->default('submitted')->index()->after('jenis_mir');
            }

            if (! Schema::hasColumn('material_issues', 'draft_code')) {
                $table->string('draft_code', 40)->nullable()->unique()->after('mir_number');
            }

            if (! Schema::hasColumn('material_issues', 'draft_payload')) {
                $table->longText('draft_payload')->nullable()->after('diterima_oleh');
            }

            if (! Schema::hasColumn('material_issues', 'draft_saved_at')) {
                $table->timestamp('draft_saved_at')->nullable()->after('draft_payload');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('material_issues', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('material_issues', 'draft_saved_at') ? 'draft_saved_at' : null,
                Schema::hasColumn('material_issues', 'draft_payload') ? 'draft_payload' : null,
                Schema::hasColumn('material_issues', 'draft_code') ? 'draft_code' : null,
                Schema::hasColumn('material_issues', 'status') ? 'status' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
