<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'mokondo_coins_spent')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->unsignedBigInteger('mokondo_coins_spent')->default(0)->after('badge_milestone_notified');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'mokondo_coins_spent')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('mokondo_coins_spent');
            });
        }
    }
};
