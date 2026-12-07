<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'requesting_unit_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->foreignId('requesting_unit_id')
                    ->nullable()
                    ->after('npk')
                    ->constrained('requesting_units')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'requesting_unit_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('requesting_unit_id');
            });
        }
    }
};
