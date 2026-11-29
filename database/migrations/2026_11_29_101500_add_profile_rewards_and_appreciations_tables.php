<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'cover_preset')) {
                    $table->string('cover_preset', 40)->nullable()->after('cover_photo_url');
                }

                if (! Schema::hasColumn('users', 'profile_title')) {
                    $table->string('profile_title', 80)->nullable()->after('cover_preset');
                }
            });
        }

        if (! Schema::hasTable('user_appreciations')) {
            Schema::create('user_appreciations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('to_user_id')->constrained('users')->cascadeOnDelete();
                $table->date('appreciation_date');
                $table->string('message', 140)->nullable();
                $table->timestamps();

                $table->unique(['from_user_id', 'to_user_id', 'appreciation_date'], 'user_appreciations_daily_unique');
                $table->index(['to_user_id', 'created_at'], 'user_appreciations_recipient_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_appreciations');

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                $cols = [];
                if (Schema::hasColumn('users', 'profile_title')) {
                    $cols[] = 'profile_title';
                }
                if (Schema::hasColumn('users', 'cover_preset')) {
                    $cols[] = 'cover_preset';
                }
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
