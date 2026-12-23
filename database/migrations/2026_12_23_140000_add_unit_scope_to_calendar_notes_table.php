<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('calendar_notes') && ! Schema::hasColumn('calendar_notes', 'unit_scope')) {
            Schema::table('calendar_notes', function (Blueprint $table): void {
                $table->string('unit_scope', 40)->default('admin')->after('id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('calendar_notes') && Schema::hasColumn('calendar_notes', 'unit_scope')) {
            Schema::table('calendar_notes', function (Blueprint $table): void {
                $table->dropIndex(['unit_scope']);
                $table->dropColumn('unit_scope');
            });
        }
    }
};
